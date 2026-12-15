<?php
// app/modules/notas_fiscais/nf_certificado.php — recebe, valida e grava (criptografado) o certificado A1 (POST).
require __DIR__ . '/_bootstrap.php';
nf_exigir_post();

$arq = $_FILES['pfx'] ?? null;
$senha = (string) ($_POST['senha'] ?? '');
if (!$arq || ($arq['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($arq['tmp_name'])) {
    nf_flash('erro', 'Selecione o arquivo .pfx/.p12 do certificado.');
    nf_redirect('config');
}
if ($arq['size'] > 512 * 1024) {
    nf_flash('erro', 'Arquivo muito grande para um certificado A1 (máx. 512 KB).');
    nf_redirect('config');
}
if ($senha === '') {
    nf_flash('erro', 'Informe a senha do certificado.');
    nf_redirect('config');
}
try {
    $c = $nfs->salvarCertificado((string) file_get_contents($arq['tmp_name']), $senha);
} catch (Throwable $e) {
    nf_flash('erro', $e->getMessage());
    nf_redirect('config');
}
log_event($pdo, 'nf_config', 'ALTERACAO', 'Enviou o certificado digital: ' . $c->titular);
nf_flash('ok', 'Certificado de ' . $c->titular . ' validado e salvo (válido até ' . date('d/m/Y', strtotime((string) $c->validade)) . ').');
nf_redirect('config');
