<?php
// app/modules/notas_fiscais/list.php — lista de NFS-e com totais e filtros.
require __DIR__ . '/_bootstrap.php';

$cfg = $nfs->config();
$where = [];
$params = [];
$fStatus = in_array($_GET['status'] ?? '', NfseService::STATUS, true) ? $_GET['status'] : '';
$fBusca = trim((string) ($_GET['busca'] ?? ''));
$fMes = preg_match('/^\d{4}-\d{2}$/', (string) ($_GET['mes'] ?? '')) ? $_GET['mes'] : '';
if ($fStatus !== '') {
    $where[] = 'status = ?';
    $params[] = $fStatus;
}
if ($fBusca !== '') {
    $where[] = '(tomador_nome LIKE ? OR tomador_doc LIKE ? OR chave_acesso LIKE ? OR numero_nfse LIKE ?)';
    $b = '%' . $fBusca . '%';
    array_push($params, $b, $b, $b, $b);
}
if ($fMes !== '') {
    $where[] = 'competencia BETWEEN ? AND ?';
    array_push($params, $fMes . '-01', date('Y-m-t', strtotime($fMes . '-01')));
}
$sqlWhere = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$porPagina = 25;
$st = $pdo->prepare("SELECT COUNT(*) FROM nf_notas $sqlWhere");
$st->execute($params);
$total = (int) $st->fetchColumn();
$paginas = max(1, (int) ceil($total / $porPagina));
$pagina = min($paginas, max(1, (int) ($_GET['p'] ?? 1)));
$offset = ($pagina - 1) * $porPagina;
$st = $pdo->prepare("SELECT id, numero_nfse, n_dps, competencia, tomador_nome, tomador_doc, valor, status, ambiente FROM nf_notas $sqlWhere ORDER BY id DESC LIMIT $porPagina OFFSET $offset");
$st->execute($params);
$notas = $st->fetchAll(PDO::FETCH_ASSOC);

$soma = function (string $ini, string $fim) use ($pdo): float {
    $s = $pdo->prepare("SELECT COALESCE(SUM(valor),0) FROM nf_notas WHERE status = 'emitida' AND ambiente = 1 AND competencia BETWEEN ? AND ?");
    $s->execute([$ini, $fim]);
    return (float) $s->fetchColumn();
};
$totais = [
    'mes' => $soma(date('Y-m-01'), date('Y-m-t')),
    'ano' => $soma(date('Y-01-01'), date('Y-12-31')),
    'qtd' => (int) $pdo->query("SELECT COUNT(*) FROM nf_notas WHERE status = 'emitida' AND ambiente = 1")->fetchColumn(),
    'pendentes' => (int) $pdo->query("SELECT COUNT(*) FROM nf_notas WHERE status IN ('pendente','rejeitada')")->fetchColumn(),
];
$temHomolog = (bool) $pdo->query('SELECT 1 FROM nf_notas WHERE ambiente = 2 LIMIT 1')->fetchColumn();
$certOk = $nfs->certificadoLegivel($cfg);
$qs = fn (array $extra) => nf_url('list', array_filter(['status' => $fStatus, 'busca' => $fBusca, 'mes' => $fMes] + $extra, fn ($v) => $v !== '' && $v !== null));
?>
<div class="container-fluid py-4">
  <?php nf_flash_render(); ?>
  <div class="card border-0 shadow-sm rounded-4 p-4 mb-4 text-white" style="background:linear-gradient(135deg,#0d0c31,#0f766e)">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
      <div>
        <h2 class="fw-bold mb-1"><i class="bi bi-receipt-cutoff me-2"></i>Notas fiscais (NFS-e)</h2>
        <p class="mb-0 opacity-75">Emissão pelo Padrão Nacional — Sefin Nacional / ADN.</p>
      </div>
      <div class="d-flex flex-wrap gap-2">
        <a href="<?php echo nf_url('config'); ?>" class="btn btn-outline-light"><i class="bi bi-gear me-1"></i>Configuração fiscal</a>
        <form method="post" action="<?php echo nf_url('nf_importar'); ?>" onsubmit="const b=this.querySelector('button');b.disabled=true;b.innerHTML='Importando…'">
          <?php echo csrf_field(); ?><input type="hidden" name="ambiente" value="1">
          <button class="btn btn-outline-light" title="Busca no portal nacional as notas já emitidas e cadastra os tomadores novos em Pessoas"><i class="bi bi-cloud-download me-1"></i>Importar notas anteriores</button>
        </form>
        <a href="<?php echo nf_url('form'); ?>" class="btn btn-light fw-semibold"><i class="bi bi-plus-circle me-1"></i>Emitir nota</a>
      </div>
    </div>
  </div>

  <?php if ((int) $cfg['ambiente'] === 2): ?>
    <div class="alert alert-warning d-flex flex-wrap justify-content-between align-items-center gap-2">
      <span>Ambiente de <strong>homologação</strong>: as notas emitidas não têm valor fiscal.</span>
      <form method="post" action="<?php echo nf_url('nf_producao'); ?>" onsubmit="return confirm('Passar para PRODUÇÃO? As próximas notas terão valor fiscal.')">
        <?php echo csrf_field(); ?><button class="btn btn-sm btn-dark">Mudar para produção</button>
      </form>
    </div>
  <?php endif; ?>
  <?php if (!$certOk): ?>
    <div class="alert alert-danger">Certificado digital A1 <?php echo empty($cfg['certificado']) ? 'ainda não enviado' : 'precisa ser reenviado'; ?> — <a href="<?php echo nf_url('config'); ?>">configure para poder emitir</a>.</div>
  <?php endif; ?>

  <div class="row g-3 mb-4">
    <?php foreach ([['Emitido no mês', nf_moeda($totais['mes']), 'primary', 'calendar-month'], ['Emitido no ano', nf_moeda($totais['ano']), 'success', 'calendar3'], ['Notas emitidas', $totais['qtd'], 'dark', 'receipt'], ['Pendentes / rejeitadas', $totais['pendentes'], 'warning', 'exclamation-triangle']] as $c): ?>
      <div class="col-12 col-sm-6 col-xl-3"><div class="card border-0 shadow-sm h-100"><div class="card-body">
        <div class="text-muted small"><i class="bi bi-<?php echo $c[3]; ?> me-1"></i><?php echo $c[0]; ?></div>
        <div class="fs-4 fw-bold text-<?php echo $c[2]; ?> mt-2"><?php echo $c[1]; ?></div>
      </div></div></div>
    <?php endforeach; ?>
  </div>

  <form method="get" class="card border-0 shadow-sm mb-3"><div class="card-body row g-2 align-items-end">
    <input type="hidden" name="m" value="notas_fiscais"><input type="hidden" name="a" value="list">
    <div class="col-12 col-md-4"><label class="form-label small mb-1">Busca</label><input name="busca" value="<?php echo nf_e($fBusca); ?>" class="form-control" placeholder="Tomador, CPF/CNPJ, nº ou chave"></div>
    <div class="col-6 col-md-2"><label class="form-label small mb-1">Situação</label><select name="status" class="form-select"><option value="">Todas</option>
      <?php foreach (NfseService::STATUS as $s): ?><option value="<?php echo $s; ?>" <?php echo $fStatus === $s ? 'selected' : ''; ?>><?php echo ucfirst($s); ?></option><?php endforeach; ?></select></div>
    <div class="col-6 col-md-2"><label class="form-label small mb-1">Competência</label><input type="month" name="mes" value="<?php echo nf_e($fMes); ?>" class="form-control"></div>
    <div class="col-12 col-md-auto"><button class="btn btn-primary"><i class="bi bi-funnel me-1"></i>Filtrar</button> <a href="<?php echo nf_url('list'); ?>" class="btn btn-outline-secondary">Limpar</a></div>
  </div></form>

  <div class="card border-0 shadow-sm"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
    <thead class="table-light"><tr><th>Ações</th><th>Nº NFS-e</th><th>DPS</th><th>Competência</th><th>Tomador</th><th class="text-end">Valor</th><th>Situação</th></tr></thead>
    <tbody>
      <?php if (!$notas): ?><tr><td colspan="7" class="text-center text-muted py-4">Nenhuma nota encontrada.</td></tr><?php endif; ?>
      <?php foreach ($notas as $n): ?>
        <tr>
          <td class="text-nowrap">
            <a href="<?php echo nf_url('view', ['id' => $n['id']]); ?>" class="btn btn-sm btn-outline-primary" title="Abrir"><i class="bi bi-eye"></i></a>
            <a href="<?php echo nf_url('form', ['copiar' => $n['id']]); ?>" class="btn btn-sm btn-outline-secondary" title="Copiar (nova emissão)"><i class="bi bi-files"></i></a>
          </td>
          <td class="fw-semibold"><?php echo $n['numero_nfse'] ? nf_e($n['numero_nfse']) : '—'; ?></td>
          <td><?php echo nf_e($n['n_dps']); ?></td>
          <td><?php echo nf_data($n['competencia']); ?></td>
          <td><?php echo nf_e($n['tomador_nome'] ?: 'Não identificado'); ?><div class="small text-muted"><?php echo nf_e($n['tomador_doc']); ?></div></td>
          <td class="text-end"><?php echo nf_moeda($n['valor']); ?></td>
          <td><?php echo nf_badge($n['status']); ?><?php if ((int) $n['ambiente'] === 2): ?> <span class="badge bg-warning-subtle text-warning-emphasis">homolog.</span><?php endif; ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table></div></div>

  <?php if ($paginas > 1): ?>
    <nav class="mt-3"><ul class="pagination pagination-sm">
      <?php for ($i = max(1, $pagina - 4); $i <= min($paginas, $pagina + 4); $i++): ?>
        <li class="page-item <?php echo $i === $pagina ? 'active' : ''; ?>"><a class="page-link" href="<?php echo nf_e($qs(['p' => $i])); ?>"><?php echo $i; ?></a></li>
      <?php endfor; ?>
    </ul><div class="small text-muted"><?php echo $total; ?> nota(s)</div></nav>
  <?php endif; ?>

  <?php if ($temHomolog && current_user_is_superadmin()): ?>
    <form method="post" action="<?php echo nf_url('nf_limpar'); ?>" class="mt-4" onsubmit="return confirm('Apagar TODAS as notas de homologação (teste)? As notas de produção não são afetadas.')">
      <?php echo csrf_field(); ?><button class="btn btn-outline-danger btn-sm"><i class="bi bi-trash me-1"></i>Apagar notas de homologação (teste)</button>
    </form>
  <?php endif; ?>
</div>
