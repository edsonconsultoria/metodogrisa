<?php
// app/modules/pessoas/send_password.php

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../core/services/PessoaSenhaEadService.php';

header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
header('X-Content-Type-Options: nosniff');

$renderError = static function (int $statusCode, string $mensagem): void {
    http_response_code($statusCode);
    header('Content-Type: text/html; charset=UTF-8');
    $textoSeguro = htmlspecialchars($mensagem, ENT_QUOTES, 'UTF-8');
    echo '<!DOCTYPE html>'
        . '<html lang="pt-br"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>Mandar senha do EAD</title>'
        . '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">'
        . '</head><body class="bg-light d-flex align-items-center justify-content-center p-3" style="min-height:100vh;">'
        . '<div class="card shadow-sm border-0" style="max-width:480px;width:100%;">'
        . '<div class="card-body p-4 text-center">'
        . '<h5 class="card-title text-danger mb-3">Não foi possível enviar a senha</h5>'
        . '<p class="card-text text-muted mb-4">' . $textoSeguro . '</p>'
        . '<button type="button" class="btn btn-outline-secondary btn-sm" onclick="window.close();">Fechar</button>'
        . '</div></div></body></html>';
    exit;
};

if (!current_user_is_at_least_admin()) {
    $renderError(403, 'Acesso negado.');
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    $renderError(405, 'Use a ação Mandar senha do EAD na listagem de pessoas.');
}

csrf_verify();

$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($id === false) {
    $renderError(400, 'Cadastro inválido.');
}

try {
    $service = new PessoaSenhaEadService($pdo);
    $resultado = $service->redefinirEPrepararWhatsApp((int) $id, current_user_is_superadmin());
} catch (PessoaSenhaEadException $e) {
    $renderError($e->getHttpStatus(), $e->getMessage());
} catch (Throwable $e) {
    error_log('Erro ao redefinir senha do EAD (Pessoa ID ' . $id . '): ' . $e->getMessage());
    $renderError(500, 'Não foi possível redefinir a senha do EAD.');
}

try {
    log_event($pdo, 'pessoas', 'ALTERACAO', 'Senha do EAD redefinida para WhatsApp. Pessoa ID ' . $resultado['id']);
} catch (Throwable $e) {
    error_log('Falha ao registrar log de redefinição de senha do EAD.');
}

header('Location: ' . $resultado['whatsapp_url'], true, 303);
exit;
