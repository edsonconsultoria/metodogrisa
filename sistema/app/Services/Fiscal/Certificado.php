<?php

namespace App\Services\Fiscal;

use RuntimeException;

/** Certificado digital A1 (.pfx): leitura, validação e arquivos PEM temporários para o TLS mútuo. */
class Certificado
{
    public function __construct(public readonly string $cert, public readonly string $chave, public readonly string $cadeia, public readonly ?string $validade, public readonly string $titular) {}

    public static function ler(string $pfx, string $senha): self
    {
        $dados = [];
        while (openssl_error_string() !== false) {
        }
        if (! openssl_pkcs12_read($pfx, $dados, $senha)) {
            $erro = (string) openssl_error_string();
            throw new RuntimeException(str_contains($erro, 'unsupported') || str_contains($erro, 'RC2')
                ? 'Este .pfx usa criptografia antiga (RC2/3DES) não suportada pelo OpenSSL do servidor. Reexporte o certificado com AES-256.'
                : 'Não foi possível abrir o certificado: senha incorreta ou arquivo inválido.');
        }
        $info = openssl_x509_parse($dados['cert']) ?: [];
        $fim = isset($info['validTo_time_t']) ? date('Y-m-d', $info['validTo_time_t']) : null;
        if (isset($info['validTo_time_t']) && $info['validTo_time_t'] < time()) {
            throw new RuntimeException('Certificado vencido em '.date('d/m/Y', $info['validTo_time_t']).'.');
        }

        return new self($dados['cert'], $dados['pkey'], implode("\n", (array) ($dados['extracerts'] ?? [])), $fim, (string) ($info['subject']['CN'] ?? 'Certificado'));
    }

    /** Corpo do certificado em Base64 (sem o cabeçalho PEM), como vai no KeyInfo da assinatura. */
    public function x509(): string
    {
        return preg_replace('/\s+|-----(BEGIN|END) CERTIFICATE-----/', '', $this->cert);
    }

    /**
     * Grava cert+cadeia e chave em arquivos temporários (0600) para o cURL, executa o callback e apaga tudo.
     *
     * @template T
     *
     * @param  callable(string, string): T  $fn
     * @return T
     */
    public function comArquivos(callable $fn): mixed
    {
        $c = tempnam(sys_get_temp_dir(), 'nfc');
        $k = tempnam(sys_get_temp_dir(), 'nfk');
        try {
            chmod($c, 0600);
            chmod($k, 0600);
            file_put_contents($c, trim($this->cert."\n".$this->cadeia)."\n");
            file_put_contents($k, $this->chave);

            return $fn($c, $k);
        } finally {
            @unlink($c);
            @unlink($k);
        }
    }
}
