<?php
// app/modules/notas_fiscais/nf_importar.php — importa do portal nacional (ADN) as notas já emitidas (POST).
require __DIR__ . '/_bootstrap.php';
nf_exigir_post();

@set_time_limit(300);
$amb = ($_POST['ambiente'] ?? '1') === '2' ? 2 : 1;
$doInicio = !empty($_POST['do_inicio']);
try {
    $r = $nfs->importar($amb, $nfUserId, $doInicio);
    $resumo = "{$r['notas']} nota(s) nova(s), {$r['atualizadas']} atualizada(s), {$r['canceladas']} cancelamento(s) e {$r['pessoas']} pessoa(s) cadastrada(s)";
    log_event($pdo, 'nf_notas', 'INCLUSAO', "Importou NFS-e do portal nacional: $resumo" . ($r['erro'] ? ' (interrompida)' : ''));
    if ($r['erro']) {
        nf_flash('erro', "Importação parcial: $resumo. A conexão com a Receita caiu ({$r['erro']}). Clique em \"Importar notas anteriores\" de novo para continuar de onde parou.");
    } else {
        nf_flash('ok', "Importação concluída: $resumo.");
    }
} catch (Throwable $e) {
    error_log('[NFS-e importar] ' . $e->getMessage());
    nf_flash('erro', $e->getMessage());
}
nf_redirect('list');
