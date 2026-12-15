<?php
// app/modules/busca/list.php — resultados da busca global: 5 por tabela, ou todos de uma tabela ("ver mais", paginado).
require_once __DIR__ . '/../../core/services/BuscaGlobalService.php';

if (!current_user_is_at_least_admin()) {
    echo '<div class="alert alert-danger m-4">Acesso negado.</div>';
    return;
}

$q = trim((string) ($_GET['q'] ?? ''));
$t = preg_match('/^[0-9A-Za-z_]+$/', (string) ($_GET['t'] ?? '')) ? (string) $_GET['t'] : null;
$porPagina = $t ? 50 : 5;
$pagina = max(1, (int) ($_GET['p'] ?? 1));
$busca = new BuscaGlobalService($pdo);
$grupos = mb_strlen($q) >= 2 ? $busca->buscar($q, $porPagina, $t, $t ? ($pagina - 1) * $porPagina : 0) : [];
$totalGeral = array_sum(array_column($grupos, 'total'));

$e = fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
// Destaca o termo no texto já escapado
$realce = function (string $texto) use ($q, $e): string {
    $html = $e($texto);
    return $q === '' ? $html : preg_replace('/' . preg_quote($e($q), '/') . '/iu', '<mark class="px-0">$0</mark>', $html);
};
$rotuloColuna = fn (string $c) => mb_convert_case(str_replace('_', ' ', $c), MB_CASE_TITLE, 'UTF-8');
$url = fn (array $p = []) => BASE_URL . 'index.php?' . http_build_query(['m' => 'busca', 'a' => 'list', 'q' => $q] + $p);
?>
<div class="container-fluid py-4" style="max-width:1200px">
  <form method="get" class="d-flex gap-2 mb-4">
    <input type="hidden" name="m" value="busca"><input type="hidden" name="a" value="list">
    <?php if ($t): ?><input type="hidden" name="t" value="<?php echo $e($t); ?>"><?php endif; ?>
    <div class="input-group input-group-lg">
      <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
      <input name="q" value="<?php echo $e($q); ?>" class="form-control" placeholder="Buscar em todo o sistema…" autofocus minlength="2">
      <button class="btn btn-primary px-4">Buscar</button>
    </div>
  </form>

  <?php if ($t): ?>
    <div class="mb-3">
      <a href="<?php echo $e($url()); ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Voltar para todas as tabelas</a>
    </div>
  <?php endif; ?>

  <?php if (mb_strlen($q) < 2): ?>
    <div class="text-muted">Digite ao menos 2 caracteres para buscar em pessoas, alunos, turmas, notas fiscais e demais cadastros.</div>
  <?php elseif (!$grupos || $totalGeral === 0): ?>
    <div class="alert alert-light border">Nada encontrado para <strong><?php echo $e($q); ?></strong><?php echo $t ? ' em ' . $e($busca->rotulo($t)) : ''; ?>.</div>
  <?php else: ?>
    <?php if (!$t): ?>
      <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
        <span class="text-muted me-1"><?php echo $totalGeral; ?> resultado(s) para <strong><?php echo $e($q); ?></strong> em <?php echo count($grupos); ?> tabela(s):</span>
        <?php foreach ($grupos as $g): ?>
          <a href="#t-<?php echo $e($g['tabela']); ?>" class="badge rounded-pill text-bg-light border text-decoration-none"><?php echo $e($g['rotulo']); ?> <span class="text-primary"><?php echo $g['total']; ?></span></a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <?php foreach ($grupos as $g): ?>
      <div class="card border-0 shadow-sm mb-4" id="t-<?php echo $e($g['tabela']); ?>">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
          <h5 class="mb-0 fw-bold"><?php echo $e($g['rotulo']); ?><?php echo $t ? ' — <span class="fw-normal text-muted">' . $g['total'] . ' resultado(s) para “' . $e($q) . '”</span>' : ''; ?></h5>
          <?php if (!$t): ?><span class="badge bg-primary"><?php echo $g['total']; ?></span><?php endif; ?>
        </div>
        <div class="list-group list-group-flush">
          <?php foreach ($g['itens'] as $it): ?>
            <a href="<?php echo $e($it['url']); ?>" class="list-group-item list-group-item-action">
              <div class="d-flex justify-content-between">
                <span class="fw-semibold"><?php echo $realce($it['titulo']); ?></span>
                <span class="text-muted small">#<?php echo $e($it['id']); ?></span>
              </div>
              <?php foreach (array_slice($it['achados'], 0, 3, true) as $col => $trecho): ?>
                <?php if ($trecho !== $it['titulo']): ?>
                  <div class="small text-muted"><span class="text-secondary"><?php echo $e($rotuloColuna($col)); ?>:</span> <?php echo $realce($trecho); ?></div>
                <?php endif; ?>
              <?php endforeach; ?>
            </a>
          <?php endforeach; ?>
        </div>
        <?php if (!$t && $g['total'] > count($g['itens'])): ?>
          <div class="card-footer bg-white text-end">
            <a href="<?php echo $e($url(['t' => $g['tabela']])); ?>" class="fw-semibold text-decoration-none">Ver mais (<?php echo $g['total'] - count($g['itens']); ?>) <i class="bi bi-arrow-right"></i></a>
          </div>
        <?php endif; ?>
      </div>

      <?php if ($t && $g['total'] > $porPagina): $paginas = (int) ceil($g['total'] / $porPagina); ?>
        <nav><ul class="pagination pagination-sm flex-wrap">
          <?php for ($i = 1; $i <= $paginas; $i++): ?>
            <li class="page-item <?php echo $i === $pagina ? 'active' : ''; ?>"><a class="page-link" href="<?php echo $e($url(['t' => $t, 'p' => $i])); ?>"><?php echo $i; ?></a></li>
          <?php endfor; ?>
        </ul></nav>
      <?php endif; ?>
    <?php endforeach; ?>
  <?php endif; ?>
</div>
