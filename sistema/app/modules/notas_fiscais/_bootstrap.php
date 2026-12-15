<?php
// app/modules/notas_fiscais/_bootstrap.php
// Base comum do módulo de notas fiscais (NFS-e Padrão Nacional): permissão, serviço e utilidades de tela.

require_once __DIR__ . '/../../core/services/fiscal/NfseService.php';

if (!current_user_is_at_least_admin()) {
    http_response_code(403);
    exit('Apenas administradores acessam o módulo fiscal.');
}

$nfs = new NfseService($pdo);
if (empty($_SESSION['nf_instalado_v2'])) {
    $nfs->instalar();
    $_SESSION['nf_instalado_v2'] = true;
}

$nfUserId = (int) ($_SESSION['user']['id'] ?? 0) ?: null;

if (!function_exists('nf_url')) {
    function nf_url(string $acao, array $params = []): string
    {
        return BASE_URL . 'index.php?' . http_build_query(['m' => 'notas_fiscais', 'a' => $acao] + $params);
    }

    function nf_e($v): string
    {
        return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
    }

    function nf_moeda($v): string
    {
        return 'R$ ' . number_format((float) $v, 2, ',', '.');
    }

    function nf_data(?string $v, string $fmt = 'd/m/Y'): string
    {
        return $v ? date($fmt, strtotime($v)) : '—';
    }

    function nf_flash(string $tipo, string $msg): void
    {
        $_SESSION['nf_flash'] = ['tipo' => $tipo, 'msg' => $msg];
    }

    function nf_flash_render(): void
    {
        if (empty($_SESSION['nf_flash'])) {
            return;
        }
        $f = $_SESSION['nf_flash'];
        unset($_SESSION['nf_flash']);
        $cls = $f['tipo'] === 'ok' ? 'success' : 'danger';
        echo '<div class="alert alert-' . $cls . ' alert-dismissible fade show">' . nf_e($f['msg']) . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
    }

    function nf_redirect(string $acao, array $params = []): never
    {
        header('Location: ' . nf_url($acao, $params));
        exit;
    }

    function nf_badge(string $status): string
    {
        $cor = ['emitida' => 'success', 'cancelada' => 'secondary', 'rejeitada' => 'danger', 'pendente' => 'warning text-dark'][$status] ?? 'light text-dark';

        return '<span class="badge bg-' . $cor . '">' . nf_e(ucfirst($status)) . '</span>';
    }

    function nf_exigir_post(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Método não permitido.');
        }
    }
}
