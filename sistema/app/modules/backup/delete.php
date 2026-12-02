<?php
// app/modules/backup/delete.php — controller: excluir backup disponível (POST + CSRF)
require_once __DIR__ . '/service.php';

if (!current_user_is_superadmin() || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['flash_error'] = 'Acesso negado.';
    redirect('index.php?m=backup&a=index');
}

$id = preg_replace('/[^a-f0-9]/', '', (string) ($_POST['id'] ?? ''));
try {
    if ((new BackupService())->delete($id)) {
        if (function_exists('log_event')) {
            log_event($pdo, 'backup', 'EXCLUSAO', 'Backup excluído: ' . $id);
        }
        $_SESSION['flash_success'] = 'Backup excluído.';
    } else {
        $_SESSION['flash_error'] = 'Este backup não está disponível para exclusão.';
    }
} catch (Throwable $ex) {
    error_log('[backup] falha ao excluir: ' . $ex->getMessage());
    $_SESSION['flash_error'] = 'Não foi possível excluir o backup.';
}
redirect('index.php?m=backup&a=index');
