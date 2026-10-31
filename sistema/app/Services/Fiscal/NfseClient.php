<?php

namespace App\Services\Fiscal;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/** Cliente da API REST do Sefin Nacional (TLS mútuo com o certificado A1 do prestador). */
class NfseClient
{
    private array $amb;

    public function __construct(private Certificado $cert, int $ambiente)
    {
        $this->amb = config("fiscal.ambientes.$ambiente");
    }

    /** @return array{ok: bool, http: int, chave: ?string, xml: ?string, mensagens: array, raw: string} */
    public function emitir(string $dpsAssinado): array
    {
        return $this->resultado($this->enviar(fn (PendingRequest $h) => $h->post($this->amb['sefin'].'/nfse', ['dpsXmlGZipB64' => self::compactar($dpsAssinado)])));
    }

    public function cancelar(string $chave, string $eventoAssinado): array
    {
        return $this->resultado($this->enviar(fn (PendingRequest $h) => $h->post($this->amb['sefin']."/nfse/$chave/eventos", ['pedidoRegistroEventoXmlGZipB64' => self::compactar($eventoAssinado)])));
    }

    public function consultar(string $chave): array
    {
        return $this->resultado($this->enviar(fn (PendingRequest $h) => $h->get($this->amb['sefin']."/nfse/$chave")));
    }

    /** Descobre a chave de acesso a partir do Id da DPS (quando o retorno da emissão se perdeu). */
    public function chavePorDps(string $idDps): ?string
    {
        $r = $this->resultado($this->enviar(fn (PendingRequest $h) => $h->get($this->amb['sefin']."/dps/$idDps")));

        return $r['chave'];
    }

    /** DANFSe oficial (PDF) gerado pelo ADN, ou null se indisponível. */
    public function danfse(string $chave): ?string
    {
        try {
            $r = $this->enviar(fn (PendingRequest $h) => $h->withHeaders(['Accept' => 'application/pdf'])->get($this->amb['adn']."/danfse/$chave"));
        } catch (\Throwable) {
            return null;
        }
        $corpo = $r->body();

        return $r->successful() && str_starts_with($corpo, '%PDF') ? $corpo : null;
    }

    /**
     * Distribuição de DF-e do ADN: documentos (NFS-e e eventos) do contribuinte a partir de um NSU.
     *
     * @return array{ok: bool, http: int, docs: array, mensagens: array}
     */
    public function distribuicao(int $nsu, string $cnpj): array
    {
        $r = $this->enviar(fn (PendingRequest $h) => $h->get($this->amb['adn']."/contribuintes/DFe/$nsu", ['cnpjConsulta' => $cnpj, 'lote' => 'true']));
        $j = self::minusculas($r->json() ?? []);
        $docs = [];
        foreach ((array) ($j['lotedfe'] ?? []) as $d) {
            $docs[] = ['nsu' => (int) ($d['nsu'] ?? 0), 'chave' => $d['chaveacesso'] ?? null, 'tipo' => strtoupper((string) ($d['tipodocumento'] ?? '')), 'xml' => ! empty($d['arquivoxml']) ? self::descompactar($d['arquivoxml']) : null];
        }
        $msgs = [];
        foreach (['erros', 'alertas'] as $k) {
            foreach ((array) ($j[$k] ?? []) as $m) {
                $msgs[] = is_array($m) ? trim(($m['codigo'] ?? '').' '.($m['descricao'] ?? $m['mensagem'] ?? '')) : (string) $m;
            }
        }
        // 404 = nenhum documento localizado a partir deste NSU (fim da lista)
        $fim = $r->status() === 404 || ($j['statusprocessamento'] ?? '') === 'NENHUM_DOCUMENTO_LOCALIZADO';

        return ['ok' => $r->successful() || $fim, 'http' => $r->status(), 'docs' => $docs, 'mensagens' => array_values(array_filter($msgs)) ?: ($r->successful() || $fim ? [] : ['HTTP '.$r->status().' — '.mb_substr(trim(strip_tags($r->body())), 0, 300)])];
    }

    public static function compactar(string $xml): string
    {
        return base64_encode(gzencode($xml, 9));
    }

    public static function descompactar(string $b64): ?string
    {
        $bin = base64_decode($b64, true);
        $xml = $bin === false ? false : @gzdecode($bin);

        return $xml === false ? null : $xml;
    }

    private function enviar(callable $req): Response
    {
        return $this->cert->comArquivos(fn (string $c, string $k) => $req(
            Http::withOptions(['cert' => $c, 'ssl_key' => $k, 'verify' => true])->acceptJson()->asJson()->timeout((int) config('fiscal.timeout'))
        ));
    }

    private function resultado(Response $r): array
    {
        $j = $r->json() ?? [];
        $jOrig = $j;
        $xml = null;
        foreach (['nfseXmlGZipB64', 'eventoXmlGZipB64'] as $k) {
            if (! empty($jOrig[$k])) {
                $xml = self::descompactar($jOrig[$k]);
            }
        }
        $msgs = [];
        $j = self::minusculas($j);
        $coletar = function ($v) use (&$msgs, &$coletar) {
            foreach ((array) $v as $m) {
                if (is_array($m) && (isset($m['codigo']) || isset($m['descricao']) || isset($m['mensagem']))) {
                    $msgs[] = trim(($m['codigo'] ?? '').' '.($m['descricao'] ?? $m['mensagem'] ?? '').(! empty($m['complemento']) ? ' — '.$m['complemento'] : ''));
                } elseif (is_array($m)) {
                    $coletar($m);
                } elseif (is_string($m)) {
                    $msgs[] = $m;
                }
            }
        };
        foreach (['erro', 'erros', 'mensagens', 'alertas', 'message', 'errors', 'detail', 'title'] as $k) {
            $coletar($j[$k] ?? []);
        }
        if (! $r->successful() && ! $msgs) {
            $msgs[] = 'HTTP '.$r->status().' — '.(trim($r->body()) !== '' ? mb_substr(trim(strip_tags($r->body())), 0, 600) : 'resposta vazia');
        }

        return ['ok' => $r->successful(), 'http' => $r->status(), 'chave' => $j['chaveacesso'] ?? null, 'xml' => $xml, 'mensagens' => array_values(array_filter($msgs)), 'raw' => mb_substr($r->body(), 0, 4000)];
    }

    private static function minusculas(array $a): array
    {
        $o = [];
        foreach ($a as $k => $v) {
            $o[is_string($k) ? strtolower($k) : $k] = is_array($v) ? self::minusculas($v) : $v;
        }

        return $o;
    }
}
