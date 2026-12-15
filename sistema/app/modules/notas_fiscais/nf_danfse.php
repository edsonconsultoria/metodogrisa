<?php
// app/modules/notas_fiscais/nf_danfse.php — DANFSe em PDF: oficial do ADN ou, na falta (ou com ?local=1), gerado pelo sistema.
require __DIR__ . '/_bootstrap.php';

use Dompdf\Dompdf;
use Dompdf\Options;

$n = $nfs->nota((int) ($_GET['id'] ?? 0));
if (!$n) {
    http_response_code(404);
    exit('Nota não encontrada.');
}
$pdf = !empty($_GET['local']) ? null : $nfs->danfseOficial($n);
if (!$pdf) {
    require_once dirname(__DIR__, 3) . '/vendor/autoload.php';
    $cfg = $nfs->config();
    ob_start();
    require __DIR__ . '/_danfse.php';
    $html = ob_get_clean();
    $op = new Options();
    $op->set('isRemoteEnabled', false);
    $op->set('defaultFont', 'DejaVu Sans');
    $dompdf = new Dompdf($op);
    $dompdf->loadHtml($html, 'UTF-8');
    $dompdf->setPaper('A4');
    $dompdf->render();
    $pdf = $dompdf->output();
}
$nome = 'NFSe-' . ($n['numero_nfse'] ?: 'DPS' . $n['n_dps']) . '.pdf';
header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="' . $nome . '"');
echo $pdf;
exit;
