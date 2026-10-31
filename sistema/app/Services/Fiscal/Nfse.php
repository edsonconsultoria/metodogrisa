<?php

namespace App\Services\Fiscal;

use DOMDocument;
use DOMXPath;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Orquestra a emissão, consulta e cancelamento de NFS-e (grava tudo em nf_notas). */
class Nfse
{
    public static function config(): object
    {
        return DB::table('nf_config')->orderBy('id')->first() ?? throw new RuntimeException('Configuração fiscal não instalada.');
    }

    public static function certificado(object $cfg): Certificado
    {
        if (! $cfg->certificado) {
            throw new RuntimeException('Envie o certificado digital A1 (.pfx) na Configuração fiscal antes de emitir.');
        }

        return Certificado::ler(base64_decode(Crypt::decryptString($cfg->certificado)), Crypt::decryptString($cfg->certificado_senha));
    }

    /** Valida CPF (11) ou CNPJ (14). */
    public static function documentoValido(string $d): bool
    {
        if (strlen($d) === 11 && ! preg_match('/^(\d)\1+$/', $d)) {
            for ($t = 9; $t < 11; $t++) {
                for ($s = 0, $c = 0; $c < $t; $c++) {
                    $s += $d[$c] * (($t + 1) - $c);
                }
                if ($d[$c] != ((10 * $s) % 11) % 10) {
                    return false;
                }
            }

            return true;
        }
        if (strlen($d) === 14 && ! preg_match('/^(\d)\1+$/', $d)) {
            foreach ([[5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2], [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2]] as $i => $pesos) {
                $s = 0;
                foreach ($pesos as $k => $p) {
                    $s += $d[$k] * $p;
                }
                $r = $s % 11;
                if ($d[12 + $i] != ($r < 2 ? 0 : 11 - $r)) {
                    return false;
                }
            }

            return true;
        }

        return false;
    }

    /** Cria a DPS, assina, envia ao Sefin Nacional e registra o resultado. Retorna a nota gravada. */
    public static function emitir(array $d, ?int $userId): object
    {
        $cfg = self::config();
        $cert = self::certificado($cfg);
        $agora = now('America/Sao_Paulo');

        $id = DB::transaction(function () use ($cfg, $d, $userId, $agora) {
            $c = DB::table('nf_config')->where('id', $cfg->id)->lockForUpdate()->first();
            // A API só aceita séries 1–49999 (70000 é do Emissor Web do portal, erro E0010): corrige a configuração sozinho
            if ((int) $c->serie < 1 || (int) $c->serie > 49999) {
                $maior = (int) DB::table('nf_notas')->where('ambiente', $c->ambiente)->where('serie', '00001')->max('n_dps');
                DB::table('nf_config')->where('id', $c->id)->update(['serie' => '00001', 'proximo_numero' => $maior + 1]);
                $c->serie = '00001';
                $c->proximo_numero = $maior + 1;
            }
            $n = (int) $c->proximo_numero;
            $d += ['serie' => $c->serie, 'n_dps' => $n, 'ambiente' => $c->ambiente];
            [$xml, $idDps] = (new DpsBuilder)->build($c, $d, $agora);
            DB::table('nf_config')->where('id', $c->id)->update(['proximo_numero' => $n + 1]);

            return DB::table('nf_notas')->insertGetId(array_merge(
                array_intersect_key($d, array_flip(['serie', 'n_dps', 'ambiente', 'competencia', 'tomador_pessoa_id', 'pedido_id', 'tomador_doc', 'tomador_nome', 'tomador_email', 'tomador_fone', 'tomador_cep', 'tomador_logradouro', 'tomador_numero', 'tomador_complemento', 'tomador_bairro', 'tomador_cod_municipio', 'c_trib_nac', 'descricao', 'valor'])),
                ['id_dps' => $idDps, 'status' => 'pendente', 'xml_dps' => $xml, 'user_id' => $userId, 'created_at' => now(), 'updated_at' => now()]
            ));
        });

        $nota = DB::table('nf_notas')->find($id);
        $assinado = XmlSigner::assinar($nota->xml_dps, 'infDPS', $cert);
        DB::table('nf_notas')->where('id', $id)->update(['xml_dps' => $assinado]);

        try {
            $r = (new NfseClient($cert, (int) $nota->ambiente))->emitir($assinado);
        } catch (\Throwable $e) {
            // sem resposta: a nota pode ter sido gerada; "Reconsultar" recupera pelo Id da DPS
            DB::table('nf_notas')->where('id', $id)->update(['retorno' => 'Sem resposta do Sefin Nacional: '.$e->getMessage(), 'updated_at' => now()]);

            return DB::table('nf_notas')->find($id);
        }

        return self::registrar($id, $r);
    }

    /** Reconsulta nota pendente (pelo Id da DPS) ou atualiza uma já emitida (pela chave). */
    public static function reconsultar(int $id): object
    {
        $nota = DB::table('nf_notas')->find($id) ?? throw new RuntimeException('Nota não encontrada.');
        $cfg = self::config();
        $cli = new NfseClient(self::certificado($cfg), (int) $nota->ambiente);
        $chave = $nota->chave_acesso ?: $cli->chavePorDps($nota->id_dps);
        if (! $chave) {
            DB::table('nf_notas')->where('id', $id)->update(['retorno' => 'A DPS não consta no Sefin Nacional (não foi processada).', 'status' => $nota->status === 'pendente' ? 'rejeitada' : $nota->status, 'updated_at' => now()]);

            return DB::table('nf_notas')->find($id);
        }
        $r = $cli->consultar($chave);
        $r['chave'] ??= $chave;

        return self::registrar($id, $r);
    }

    public static function cancelar(int $id, string $codigo, string $motivo): object
    {
        $nota = DB::table('nf_notas')->find($id);
        if (! $nota || $nota->status !== 'emitida') {
            throw new RuntimeException('Somente notas emitidas podem ser canceladas.');
        }
        $cfg = self::config();
        $cert = self::certificado($cfg);
        $cfg->ambiente = $nota->ambiente;
        $xml = XmlSigner::assinar((new DpsBuilder)->cancelamento($cfg, $nota->chave_acesso, $codigo, $motivo, now('America/Sao_Paulo')), 'infPedReg', $cert);
        $r = (new NfseClient($cert, (int) $nota->ambiente))->cancelar($nota->chave_acesso, $xml);
        if (! $r['ok']) {
            throw new RuntimeException('O Sefin Nacional recusou o cancelamento: '.implode(' | ', $r['mensagens']));
        }
        DB::table('nf_notas')->where('id', $id)->update(['status' => 'cancelada', 'cancel_motivo' => $motivo, 'cancelada_em' => now(), 'retorno' => implode(' | ', $r['mensagens']) ?: 'Cancelamento registrado.', 'updated_at' => now()]);

        return DB::table('nf_notas')->find($id);
    }

    /** DANFSe oficial do ADN (guardado em storage) ou null. */
    public static function danfseOficial(object $nota): ?string
    {
        if (! $nota->chave_acesso) {
            return null;
        }
        $arq = storage_path("app/private/fiscal/{$nota->chave_acesso}.pdf");
        if (is_file($arq)) {
            return file_get_contents($arq);
        }
        try {
            $pdf = (new NfseClient(self::certificado(self::config()), (int) $nota->ambiente))->danfse($nota->chave_acesso);
        } catch (\Throwable) {
            return null;
        }
        if ($pdf) {
            @mkdir(dirname($arq), 0750, true);
            file_put_contents($arq, $pdf);
        }

        return $pdf;
    }

    private static function registrar(int $id, array $r): object
    {
        $upd = ['retorno' => implode(' | ', $r['mensagens']) ?: null, 'updated_at' => now()];
        if ($r['ok'] && ($r['chave'] || $r['xml'])) {
            $dados = self::lerNfse((string) $r['xml']);
            $upd += [
                'status' => 'emitida', 'chave_acesso' => $r['chave'] ?: $dados['chave'], 'xml_nfse' => $r['xml'],
                'numero_nfse' => $dados['numero'], 'dh_emissao' => $dados['dh'] ?? now(),
            ];
        } elseif (! $r['ok']) {
            $upd += ['status' => DB::table('nf_notas')->where('id', $id)->value('status') === 'emitida' ? 'emitida' : 'rejeitada'];
            $upd['retorno'] = $upd['retorno'] ?: 'HTTP '.$r['http'];
        }
        DB::table('nf_notas')->where('id', $id)->update($upd);

        return DB::table('nf_notas')->find($id);
    }

    /** Extrai número, chave e data/hora de processamento do XML da NFS-e retornado. */
    public static function lerNfse(string $xml): array
    {
        $out = ['numero' => null, 'chave' => null, 'dh' => null];
        if ($xml === '') {
            return $out;
        }
        $doc = new DOMDocument;
        if (! @$doc->loadXML($xml)) {
            return $out;
        }
        $x = new DOMXPath($doc);
        $v = fn (string $tag) => trim((string) $x->evaluate("string(//*[local-name()='$tag'])"));
        $out['numero'] = $v('nNFSe') !== '' ? (int) $v('nNFSe') : null;
        $id = (string) $x->evaluate("string(//*[local-name()='infNFSe']/@Id)");
        $out['chave'] = preg_match('/(\d{50})$/', $id, $m) ? $m[1] : null;
        $out['dh'] = $v('dhProc') !== '' ? date('Y-m-d H:i:s', strtotime($v('dhProc'))) : null;

        return $out;
    }
}
