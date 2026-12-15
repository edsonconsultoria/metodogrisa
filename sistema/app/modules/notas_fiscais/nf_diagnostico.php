<?php
// app/modules/notas_fiscais/nf_diagnostico.php — testa a conexão do servidor com o Sefin Nacional e o ADN (texto puro, só admin).
require __DIR__ . '/_bootstrap.php';

header('Content-Type: text/plain; charset=UTF-8');
@set_time_limit(180);

$cv = curl_version();
echo "PHP " . PHP_VERSION . " | cURL {$cv['version']} | SSL {$cv['ssl_version']} | OpenSSL " . OPENSSL_VERSION_TEXT . "\n";
$ipSaida = @file_get_contents('https://api.ipify.org', false, stream_context_create(['http' => ['timeout' => 8]]));
echo "IP de saída do servidor: " . ($ipSaida ?: 'não identificado') . "\n\n";

$cfg = $nfs->config();
$cert = null;
try {
    $cert = $nfs->certificado($cfg);
    echo "Certificado: {$cert->titular} (válido até {$cert->validade})\n";
    $info = openssl_x509_parse($cert->cert) ?: [];
    echo "Emissor: " . ($info['issuer']['CN'] ?? '?') . " | cadeia incluída: " . ($cert->cadeia !== '' ? substr_count($cert->cadeia, 'BEGIN CERTIFICATE') . ' certificado(s)' : 'nenhum') . "\n\n";
} catch (Throwable $e) {
    echo "Certificado: ERRO — {$e->getMessage()}\n\n";
}

$amb = NfseService::AMBIENTES[1];
$alvos = [
    'ADN (distribuição)' => $amb['adn'] . '/contribuintes/DFe/0?' . http_build_query(['cnpjConsulta' => $cfg['cnpj'], 'lote' => 'true']),
    'Sefin (consulta)' => $amb['sefin'] . '/nfse/' . str_repeat('0', 50),
];
$variantes = [
    'sem certificado' => [false, null, null],
    'com certificado (padrão)' => [true, null, null],
    'com certificado, TLS 1.2, HTTP/1.1' => [true, CURL_SSLVERSION_TLSv1_2 | (defined('CURL_SSLVERSION_MAX_TLSv1_2') ? CURL_SSLVERSION_MAX_TLSv1_2 : 0), CURL_HTTP_VERSION_1_1],
    'com certificado, TLS 1.3' => [true, defined('CURL_SSLVERSION_TLSv1_3') ? CURL_SSLVERSION_TLSv1_3 : null, CURL_HTTP_VERSION_1_1],
];

$testar = function (string $url, bool $comCert, ?int $tls, ?int $http, ?string $c = null, ?string $k = null): string {
    $ch = curl_init($url);
    $log = fopen('php://temp', 'w+');
    $opts = [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 30, CURLOPT_CONNECTTIMEOUT => 15,
        CURLOPT_HTTPHEADER => ['Accept: application/json'], CURLOPT_VERBOSE => true, CURLOPT_STDERR => $log,
    ];
    if ($comCert) {
        $opts[CURLOPT_SSLCERT] = $c;
        $opts[CURLOPT_SSLKEY] = $k;
    }
    if ($tls !== null) {
        $opts[CURLOPT_SSLVERSION] = $tls;
    }
    if ($http !== null) {
        $opts[CURLOPT_HTTP_VERSION] = $http;
    }
    curl_setopt_array($ch, $opts);
    $body = curl_exec($ch);
    $res = sprintf("errno=%d %s | HTTP %d | IP %s | %.1fs", curl_errno($ch), curl_error($ch) ?: 'ok', curl_getinfo($ch, CURLINFO_RESPONSE_CODE), curl_getinfo($ch, CURLINFO_PRIMARY_IP), curl_getinfo($ch, CURLINFO_TOTAL_TIME));
    if (is_string($body) && $body !== '') {
        $res .= "\n      resposta: " . mb_substr(preg_replace('/\s+/', ' ', strip_tags($body)), 0, 200);
    }
    rewind($log);
    $linhas = array_filter(explode("\n", (string) stream_get_contents($log)), fn ($l) => preg_match('/TLS|SSL|Connected|reset|error|Recv|HTTP\/|ALPN|certificate/i', $l));
    $res .= "\n      " . implode("\n      ", array_slice(array_map('trim', $linhas), 0, 14));
    curl_close($ch);

    return $res;
};

foreach ($alvos as $nome => $url) {
    echo "=== $nome\n";
    foreach ($variantes as $rot => [$comCert, $tls, $http]) {
        if ($comCert && !$cert) {
            echo "  - $rot: pulado (sem certificado)\n";
            continue;
        }
        $r = $comCert
            ? $cert->comArquivos(fn ($c, $k) => $testar($url, true, $tls, $http, $c, $k))
            : $testar($url, false, $tls, $http);
        echo "  - $rot: $r\n";
    }
    echo "\n";
}
exit;
