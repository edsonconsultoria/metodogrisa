<?php
// app/modules/notas_fiscais/nf_limpar.php — apaga só as notas de homologação (sem valor fiscal) (POST, superadmin).
require __DIR__ . '/_bootstrap.php';
nf_exigir_post();

if (!current_user_is_superadmin()) {
    nf_flash('erro', 'Apenas o superadministrador apaga as notas de teste.');
    nf_redirect('list');
}
$chaves = $pdo->query('SELECT chave_acesso FROM nf_notas WHERE ambiente = 2')->fetchAll(PDO::FETCH_COLUMN);
$apagadas = $pdo->exec('DELETE FROM nf_notas WHERE ambiente = 2');
foreach ($chaves as $chave) {
    if ($chave && preg_match('/^\d{50}$/', $chave)) {
        @unlink(dirname(__DIR__, 3) . "/storage/fiscal/$chave.pdf");
    }
}
log_event($pdo, 'nf_notas', 'EXCLUSAO', "Apagou {$apagadas} nota(s) de homologação");
nf_flash('ok', "{$apagadas} nota(s) de homologação apagada(s).");
nf_redirect('list');
