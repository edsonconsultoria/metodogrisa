<?php
// app/modules/backup/baixar.php — controller: download único (POST + CSRF) com remoção do arquivo
require_once __DIR__ . '/service.php';

if (!current_user_is_superadmin() || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['flash_error'] = 'Acesso negado.';
    redirect('index.php?m=backup&a=index');
}

$id = preg_replace('/[^a-f0-9]/', '', (string) ($_POST['id'] ?? ''));
try {
    $r = (new BackupService())->streamAndRemove($id);
    if ($r === 'ok') {
        if (function_exists('log_event')) {
            log_event($pdo, 'backup', 'ACESSO', 'Backup baixado: ' . $id);
        }
        exit;
    }
    $_SESSION['flash_error'] = $r === 'removido'
        ? 'O arquivo deste backup não existe mais no servidor.'
        : 'Este backup não está mais disponível para download.';
} catch (Throwable $ex) {
    error_log('[backup] falha no download: ' . $ex->getMessage());
    $_SESSION['flash_error'] = 'Não foi possível baixar o backup.';
}
redirect('index.php?m=backup&a=index');
