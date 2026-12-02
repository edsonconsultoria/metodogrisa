<?php
// app/modules/backup/gerar.php — controller: gerar novo backup (POST + CSRF via index.php)
require_once __DIR__ . '/service.php';

if (!current_user_is_superadmin() || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['flash_error'] = 'Acesso negado.';
    redirect('index.php?m=backup&a=index');
}

try {
    $service = new BackupService();
    $e = $service->generate(
        ['host' => DB_HOST, 'name' => DB_NAME, 'user' => DB_USER, 'pass' => DB_PASS],
        (current_user()['nome'] ?? 'desconhecido')
    );
    if (function_exists('log_event')) {
        log_event($pdo, 'backup', 'INCLUSAO', 'Backup gerado: ' . $e['arquivo']);
    }
    $_SESSION['flash_success'] = 'Backup gerado com sucesso (' . $e['tabelas'] . ' tabelas, ' . $e['linhas'] . ' linhas).';
} catch (BackupBusyException $ex) {
    $_SESSION['flash_error'] = $ex->getMessage();
} catch (Throwable $ex) {
    error_log('[backup] falha ao gerar: ' . $ex->getMessage());
    $_SESSION['flash_error'] = 'Não foi possível gerar o backup. Tente novamente ou consulte o log do servidor.';
}
redirect('index.php?m=backup&a=index');
