<?php
// app/modules/notas_fiscais/nf_xml.php — download do XML da DPS enviada ou da NFS-e autorizada.
require __DIR__ . '/_bootstrap.php';

$nota = $nfs->nota((int) ($_GET['id'] ?? 0));
$tipo = ($_GET['tipo'] ?? '') === 'nfse' ? 'xml_nfse' : 'xml_dps';
if (!$nota || empty($nota[$tipo])) {
    http_response_code(404);
    exit('XML não encontrado.');
}
$nome = $tipo === 'xml_nfse' ? 'NFSe-' . $nota['chave_acesso'] : ($nota['id_dps'] ?: 'DPS-' . $nota['n_dps']);
header('Content-Type: application/xml; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . preg_replace('/[^A-Za-z0-9_-]/', '', $nome) . '.xml"');
echo $nota[$tipo];
exit;
