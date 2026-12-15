<?php
// app/modules/backup/index.php — view: listagem e ações de backup
require_once __DIR__ . '/service.php';

if (!current_user_is_superadmin()) {
    echo '<div class="alert alert-danger">Somente administradores (SUPERADMIN) podem acessar os backups.</div>';
    return;
}

$service = new BackupService();
$backups = $service->repository()->all();
$days = $service->daysSinceLast();

$flashOk = $_SESSION['flash_success'] ?? '';
$flashErr = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

if ($days === null) {
    $cls = 'danger';
    $txt = 'Nenhum backup realizado';
} else {
    $cls = $days <= 7 ? 'success' : ($days <= 30 ? 'warning' : 'danger');
    $txt = 'Último backup: ' . ($days === 0 ? 'hoje' : 'há ' . $days . ($days === 1 ? ' dia' : ' dias'));
}

function backup_fmt_size($b)
{
    $b = (float) $b;
    if ($b >= 1048576) {
        return number_format($b / 1048576, 2, ',', '.') . ' MB';
    }
    return number_format($b / 1024, 1, ',', '.') . ' KB';
}
$h = function ($v) {
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
};
$statusLabel = ['disponivel' => ['success', 'Disponível'], 'baixado' => ['secondary', 'Baixado'], 'removido' => ['dark', 'Removido']];
?>

<div class="row g-3">
  <div class="col-12">
    <?php if ($flashOk): ?><div class="alert alert-success"><?php echo $h($flashOk); ?></div><?php endif; ?>
    <?php if ($flashErr): ?><div class="alert alert-danger"><?php echo $h($flashErr); ?></div><?php endif; ?>

    <div class="alert alert-<?php echo $cls; ?> d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
      <strong><i class="bi bi-database-check"></i> <?php echo $h($txt); ?></strong>
      <form method="post" action="index.php?m=backup&amp;a=gerar" onsubmit="this.querySelector('button').disabled=true;this.querySelector('button').innerText='Gerando...';">
        <?php echo csrf_field(); ?>
        <button type="submit" class="btn btn-success">Gerar novo backup</button>
      </form>
    </div>

    <div class="card shadow-sm">
      <div class="card-header"><strong>Backups</strong></div>
      <div class="card-body p-0">
        <?php if (!$backups): ?>
          <div class="p-3 text-muted small">Nenhum backup encontrado.</div>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th>Data/hora</th>
                  <th class="text-end">Tamanho</th>
                  <th class="text-end">Tabelas</th>
                  <th class="text-end">Linhas</th>
                  <th>Usuário</th>
                  <th>Status</th>
                  <th class="text-end">Ações</th>
                </tr>
              </thead>
              <tbody>
              <?php foreach ($backups as $b):
                  $st = $b['status'] ?? 'removido';
                  $lbl = $statusLabel[$st] ?? ['dark', $st];
                  try {
                      $dt = (new DateTimeImmutable($b['criado_em']))->setTimezone(new DateTimeZone('America/Sao_Paulo'))->format('d/m/Y H:i');
                  } catch (Exception $e) {
                      $dt = '—';
                  }
                  $dl = '';
                  if (!empty($b['baixado_em'])) {
                      try {
                          $dl = (new DateTimeImmutable($b['baixado_em']))->setTimezone(new DateTimeZone('America/Sao_Paulo'))->format('d/m/Y H:i');
                      } catch (Exception $e) {
                      }
                  }
              ?>
                <tr>
                  <td class="text-nowrap"><?php echo $h($dt); ?></td>
                  <td class="text-end text-nowrap"><?php echo $h(backup_fmt_size($b['tamanho'] ?? 0)); ?></td>
                  <td class="text-end"><?php echo (int) ($b['tabelas'] ?? 0); ?></td>
                  <td class="text-end"><?php echo number_format((int) ($b['linhas'] ?? 0), 0, ',', '.'); ?></td>
                  <td><?php echo $h($b['usuario'] ?? ''); ?></td>
                  <td>
                    <span class="badge text-bg-<?php echo $lbl[0]; ?>"><?php echo $h($lbl[1]); ?></span>
                    <?php if ($dl): ?><div class="small text-muted"><?php echo $h($dl); ?></div><?php endif; ?>
                  </td>
                  <td class="text-end text-nowrap">
                    <?php if ($st === 'disponivel'): ?>
                      <form method="post" action="index.php?m=backup&amp;a=baixar" class="d-inline">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="id" value="<?php echo $h($b['id']); ?>">
                        <button type="submit" class="btn btn-sm btn-primary"
                          onclick="return confirm('Após o download o arquivo será apagado do servidor. Continuar?');">Baixar</button>
                      </form>
                      <form method="post" action="index.php?m=backup&amp;a=delete" class="d-inline">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="id" value="<?php echo $h($b['id']); ?>">
                        <button type="submit" class="btn btn-sm btn-outline-danger"
                          onclick="return confirm('Excluir este backup do servidor? Esta ação não pode ser desfeita.');">Excluir</button>
                      </form>
                    <?php else: ?>
                      <span class="text-muted small">—</span>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
