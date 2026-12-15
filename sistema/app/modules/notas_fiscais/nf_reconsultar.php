<?php
// app/modules/notas_fiscais/nf_reconsultar.php — reconsulta a nota no Sefin Nacional (POST).
require __DIR__ . '/_bootstrap.php';
nf_exigir_post();

$id = (int) ($_GET['id'] ?? 0);
try {
    $nota = $nfs->reconsultar($id);
    log_event($pdo, 'nf_notas', 'ALTERACAO', "NFS-e DPS {$nota['n_dps']} reconsultada: {$nota['status']}");
    $nota['status'] === 'emitida'
        ? nf_flash('ok', 'Nota confirmada no Sefin Nacional.')
        : nf_flash('erro', $nota['retorno'] ?: 'Situação: ' . $nota['status']);
} catch (Throwable $e) {
    nf_flash('erro', $e->getMessage());
}
nf_redirect('view', ['id' => $id]);
