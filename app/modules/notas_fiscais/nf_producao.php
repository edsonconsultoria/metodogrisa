<?php
// app/modules/notas_fiscais/nf_producao.php — passa a emitir em produção (série 00001, numeração seguindo as notas de produção) (POST).
require __DIR__ . '/_bootstrap.php';
nf_exigir_post();

$cfg = $nfs->config();
$maior = (int) $pdo->query("SELECT COALESCE(MAX(n_dps),0) FROM nf_notas WHERE ambiente = 1 AND serie = '00001'")->fetchColumn();
$pdo->prepare("UPDATE nf_config SET ambiente = 1, serie = '00001', proximo_numero = ?, updated_at = NOW() WHERE id = ?")->execute([$maior + 1, (int) $cfg['id']]);
log_event($pdo, 'nf_config', 'ALTERACAO', 'Mudou o ambiente fiscal para PRODUÇÃO');
nf_flash('ok', 'Ambiente alterado para PRODUÇÃO: as próximas notas terão valor fiscal.');
nf_redirect('list');
