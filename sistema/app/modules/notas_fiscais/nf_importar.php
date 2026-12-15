<?php
// app/modules/notas_fiscais/nf_importar.php — importa do portal nacional (ADN) as notas já emitidas (POST).
require __DIR__ . '/_bootstrap.php';
nf_exigir_post();

@set_time_limit(300);
$amb = ($_POST['ambiente'] ?? '1') === '2' ? 2 : 1;
try {
    $r = $nfs->importar($amb, $nfUserId);
    log_event($pdo, 'nf_notas', 'INCLUSAO', "Importou NFS-e do portal nacional: {$r['notas']} nova(s), {$r['atualizadas']} atualizada(s), {$r['canceladas']} cancelada(s), {$r['pessoas']} pessoa(s) cadastrada(s)");
    nf_flash('ok', "Importação concluída: {$r['notas']} nota(s) nova(s), {$r['atualizadas']} atualizada(s), {$r['canceladas']} cancelamento(s) e {$r['pessoas']} pessoa(s) cadastrada(s).");
} catch (Throwable $e) {
    error_log('[NFS-e importar] ' . $e->getMessage());
    nf_flash('erro', $e->getMessage());
}
nf_redirect('list');
