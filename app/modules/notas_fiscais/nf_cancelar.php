<?php
// app/modules/notas_fiscais/nf_cancelar.php — cancela a NFS-e (evento 101101) no Sefin Nacional (POST).
require __DIR__ . '/_bootstrap.php';
nf_exigir_post();

$id = (int) ($_GET['id'] ?? 0);
$codigo = (string) ($_POST['codigo'] ?? '');
$motivo = trim((string) ($_POST['motivo'] ?? ''));
if (!in_array($codigo, ['1', '2', '9'], true) || mb_strlen($motivo) < 15 || mb_strlen($motivo) > 255) {
    nf_flash('erro', 'Escolha o motivo e escreva uma justificativa entre 15 e 255 caracteres.');
    nf_redirect('view', ['id' => $id]);
}
try {
    $nota = $nfs->cancelar($id, $codigo, $motivo);
    log_event($pdo, 'nf_notas', 'EXCLUSAO', "NFS-e nº {$nota['numero_nfse']} cancelada: {$motivo}");
    nf_flash('ok', 'NFS-e cancelada.');
} catch (Throwable $e) {
    nf_flash('erro', $e->getMessage());
}
nf_redirect('view', ['id' => $id]);
