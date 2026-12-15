<?php
// app/core/services/fiscal/NfseClient.php
// Cliente da API REST do Sefin Nacional / ADN (TLS mútuo com o certificado A1 do prestador), via cURL.

class NfseClient
{
    private array $amb;

    public function __construct(private NfCertificado $cert, int $ambiente)
    {
        $this->amb = NfseService::AMBIENTES[$ambiente] ?? NfseService::AMBIENTES[2];
    }

    public function emitir(string $dpsAssinado): array
    {
        return $this->resultado($this->enviar('POST', $this->amb['sefin'] . '/nfse', ['dpsXmlGZipB64' => self::compactar($dpsAssinado)]));
    }

    public function cancelar(string $chave, string $eventoAssinado): array
    {
        return $this->resultado($this->enviar('POST', $this->amb['sefin'] . '/nfse/' . rawurlencode($chave) . '/eventos', ['pedidoRegistroEventoXmlGZipB64' => self::compactar($eventoAssinado)]));
    }

    public function consultar(string $chave): array
    {
        return $this->resultado($this->enviar('GET', $this->amb['sefin'] . '/nfse/' . rawurlencode($chave)));
    }

    /** Descobre a chave de acesso a partir do Id da DPS (quando o retorno da emissão se perdeu). */
    public function chavePorDps(string $idDps): ?string
    {
        return $this->resultado($this->enviar('GET', $this->amb['sefin'] . '/dps/' . rawurlencode($idDps)))['chave'];
    }

    /** DANFSe oficial (PDF) gerado pelo ADN, ou null se indisponível. */
    public function danfse(string $chave): ?string
    {
        try {
            $r = $this->enviar('GET', $this->amb['adn'] . '/danfse/' . rawurlencode($chave), null, 'application/pdf');
        } catch (Throwable) {
            return null;
        }

        return $r['status'] >= 200 && $r['status'] < 300 && str_starts_with($r['body'], '%PDF') ? $r['body'] : null;
    }

    /** Distribuição de DF-e do ADN: documentos (NFS-e e eventos) do contribuinte a partir de um NSU. */
    public function distribuicao(int $nsu, string $cnpj): array
    {
        $r = $this->enviar('GET', $this->amb['adn'] . '/contribuintes/DFe/' . $nsu . '?' . http_build_query(['cnpjConsulta' => $cnpj, 'lote' => 'true']));
        $j = self::minusculas(json_decode($r['body'], true) ?: []);
        $docs = [];
        foreach ((array) ($j['lotedfe'] ?? []) as $d) {
            $docs[] = [
                'nsu' => (int) ($d['nsu'] ?? 0),
                'chave' => $d['chaveacesso'] ?? null,
                'tipo' => strtoupper((string) ($d['tipodocumento'] ?? '')),
                'xml' => !empty($d['arquivoxml']) ? self::descompactar($d['arquivoxml']) : null,
            ];
        }
        $msgs = [];
        foreach (['erros', 'alertas'] as $k) {
            foreach ((array) ($j[$k] ?? []) as $m) {
                $msgs[] = is_array($m) ? trim(($m['codigo'] ?? '') . ' ' . ($m['descricao'] ?? $m['mensagem'] ?? '')) : (string) $m;
            }
        }
        $ok = $r['status'] >= 200 && $r['status'] < 300;
        // 404 = nenhum documento localizado a partir deste NSU (fim da lista)
        $fim = $r['status'] === 404 || ($j['statusprocessamento'] ?? '') === 'NENHUM_DOCUMENTO_LOCALIZADO';
        $msgs = array_values(array_filter($msgs));
        if (!$msgs && !$ok && !$fim) {
            $msgs = ['HTTP ' . $r['status'] . ' — ' . mb_substr(trim(strip_tags($r['body'])), 0, 300)];
        }

        return ['ok' => $ok || $fim, 'http' => $r['status'], 'docs' => $docs, 'mensagens' => $msgs];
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

    /** Erros de rede passageiros (conexão recusada/derrubada, timeout, resposta vazia) que valem nova tentativa. */
    private const ERROS_TRANSITORIOS = [6, 7, 28, 35, 52, 55, 56];

    /** Arquivos PEM temporários e conexão cURL reaproveitados durante a vida do cliente (ex.: várias páginas da importação). */
    private ?string $arqCert = null;
    private ?string $arqChave = null;
    private $ch = null;

    public function __destruct()
    {
        if ($this->ch) {
            curl_close($this->ch);
        }
        foreach ([$this->arqCert, $this->arqChave] as $a) {
            if ($a) {
                @unlink($a);
            }
        }
    }

    private function prepararArquivos(): void
    {
        if ($this->arqCert) {
            return;
        }
        $this->arqCert = tempnam(sys_get_temp_dir(), 'nfc');
        $this->arqChave = tempnam(sys_get_temp_dir(), 'nfk');
        chmod($this->arqCert, 0600);
        chmod($this->arqChave, 0600);
        file_put_contents($this->arqCert, trim($this->cert->cert . "\n" . $this->cert->cadeia) . "\n");
        file_put_contents($this->arqChave, $this->cert->chave);
    }

    /** @return array{status: int, body: string} */
    private function enviar(string $metodo, string $url, ?array $json = null, string $accept = 'application/json'): array
    {
        $this->prepararArquivos();
        $ultimoErro = '';
        for ($tentativa = 1; $tentativa <= 4; $tentativa++) {
            if (!$this->ch) {
                $this->ch = curl_init();
            }
            $headers = ['Accept: ' . $accept];
            $opts = [
                CURLOPT_URL => $url,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_SSLCERT => $this->arqCert,
                CURLOPT_SSLKEY => $this->arqChave,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                // O Sefin derruba o handshake em TLS 1.3 com certificado de cliente; TLS 1.2 funciona nos dois serviços
                CURLOPT_SSLVERSION => CURL_SSLVERSION_TLSv1_2 | (defined('CURL_SSLVERSION_MAX_TLSv1_2') ? CURL_SSLVERSION_MAX_TLSv1_2 : 0),
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_TIMEOUT => NfseService::TIMEOUT,
                CURLOPT_CONNECTTIMEOUT => 15,
                CURLOPT_CUSTOMREQUEST => $metodo,
                CURLOPT_HTTPGET => $json === null,
            ];
            if ($json !== null) {
                $opts[CURLOPT_POSTFIELDS] = json_encode($json);
                $headers[] = 'Content-Type: application/json';
            }
            $opts[CURLOPT_HTTPHEADER] = $headers;
            curl_setopt_array($this->ch, $opts);
            $body = curl_exec($this->ch);
            $errno = curl_errno($this->ch);
            $status = (int) curl_getinfo($this->ch, CURLINFO_RESPONSE_CODE);

            $transitorio = $body === false && in_array($errno, self::ERROS_TRANSITORIOS, true);
            $limite = $body !== false && in_array($status, [429, 502, 503, 504], true);
            // Emissão (POST) só é repetida se a requisição nem chegou ao servidor (falha de conexão/handshake)
            $podeRepetir = $metodo === 'GET' || in_array($errno, [6, 7, 35], true);
            if (($transitorio || $limite) && $podeRepetir && $tentativa < 4) {
                $ultimoErro = $body === false ? curl_error($this->ch) : 'HTTP ' . $status;
                curl_close($this->ch);
                $this->ch = null; // conexão nova na próxima tentativa
                sleep(2 * $tentativa);
                continue;
            }
            if ($body === false) {
                $erro = curl_error($this->ch);
                curl_close($this->ch);
                $this->ch = null;
                throw new RuntimeException('Falha de comunicação com a Receita: ' . $erro . ($ultimoErro ? " (após {$tentativa} tentativas)" : ''));
            }

            return ['status' => $status, 'body' => (string) $body];
        }

        throw new RuntimeException('Falha de comunicação com a Receita: ' . $ultimoErro);
    }

    private function resultado(array $r): array
    {
        $jOrig = json_decode($r['body'], true) ?: [];
        $xml = null;
        foreach (['nfseXmlGZipB64', 'eventoXmlGZipB64'] as $k) {
            if (!empty($jOrig[$k])) {
                $xml = self::descompactar($jOrig[$k]);
            }
        }
        $msgs = [];
        $j = self::minusculas($jOrig);
        $coletar = function ($v) use (&$msgs, &$coletar) {
            foreach ((array) $v as $m) {
                if (is_array($m) && (isset($m['codigo']) || isset($m['descricao']) || isset($m['mensagem']))) {
                    $msgs[] = trim(($m['codigo'] ?? '') . ' ' . ($m['descricao'] ?? $m['mensagem'] ?? '') . (!empty($m['complemento']) ? ' — ' . $m['complemento'] : ''));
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
        $ok = $r['status'] >= 200 && $r['status'] < 300;
        if (!$ok && !$msgs) {
            $msgs[] = 'HTTP ' . $r['status'] . ' — ' . (trim($r['body']) !== '' ? mb_substr(trim(strip_tags($r['body'])), 0, 600) : 'resposta vazia');
        }

        return ['ok' => $ok, 'http' => $r['status'], 'chave' => $j['chaveacesso'] ?? null, 'xml' => $xml, 'mensagens' => array_values(array_filter($msgs))];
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
