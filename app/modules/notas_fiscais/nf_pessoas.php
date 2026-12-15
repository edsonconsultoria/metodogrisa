<?php
// app/modules/notas_fiscais/nf_pessoas.php — busca de pessoas para preencher o tomador (JSON).
require __DIR__ . '/_bootstrap.php';

header('Content-Type: application/json; charset=UTF-8');
$q = trim((string) ($_GET['q'] ?? ''));
if (mb_strlen($q) < 3) {
    echo '[]';
    exit;
}
$dig = preg_replace('/\D/', '', $q);
$sql = 'SELECT * FROM `101_pessoas` WHERE nome LIKE ? OR email LIKE ?';
$params = ["%$q%", "%$q%"];
if ($dig !== '') {
    $sql .= ' OR cpf_cnpj LIKE ?';
    $params[] = "%$dig%";
}
$st = $pdo->prepare($sql . ' ORDER BY nome LIMIT 10');
$st->execute($params);
$out = [];
foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $p) {
    $out[] = NfseService::tomadorDePessoa($p) + ['rotulo' => $p['nome'] . (!empty($p['cpf_cnpj']) ? ' · ' . $p['cpf_cnpj'] : '')];
}
echo json_encode($out, JSON_UNESCAPED_UNICODE);
exit;
