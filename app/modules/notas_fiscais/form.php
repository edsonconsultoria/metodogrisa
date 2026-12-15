<?php
// app/modules/notas_fiscais/form.php — emissão de NFS-e (novo, copiar nota, a partir de pessoa ou pedido).
require __DIR__ . '/_bootstrap.php';

$cfg = $nfs->config();
$v = ['competencia' => date('Y-m-d'), 'c_trib_nac' => $cfg['c_trib_nac'], 'descricao' => $cfg['descricao_padrao'], 'valor' => ''];

if (!empty($_GET['copiar']) && ($o = $nfs->nota((int) $_GET['copiar']))) {
    // copia tomador, serviço e valor; competência volta a ser hoje
    foreach (['tomador_pessoa_id', 'pedido_id', 'tomador_doc', 'tomador_nome', 'tomador_email', 'tomador_fone', 'tomador_cep', 'tomador_logradouro', 'tomador_numero', 'tomador_complemento', 'tomador_bairro', 'tomador_cod_municipio', 'c_trib_nac', 'descricao'] as $k) {
        $v[$k] = $o[$k];
    }
    $v['valor'] = number_format((float) $o['valor'], 2, ',', '');
} elseif (!empty($_GET['pessoa'])) {
    $st = $pdo->prepare('SELECT * FROM `101_pessoas` WHERE id = ?');
    $st->execute([(int) $_GET['pessoa']]);
    if ($p = $st->fetch(PDO::FETCH_ASSOC)) {
        $v = NfseService::tomadorDePessoa($p) + $v;
    }
} elseif (!empty($_GET['pedido']) && tableExists('site_pedidos')) {
    $st = $pdo->prepare('SELECT * FROM site_pedidos WHERE id = ?');
    $st->execute([(int) $_GET['pedido']]);
    if ($p = $st->fetch(PDO::FETCH_ASSOC)) {
        $v = ['pedido_id' => $p['id'], 'tomador_nome' => $p['nome'] ?? '', 'tomador_email' => $p['email'] ?? '', 'tomador_fone' => $p['telefone'] ?? '',
            'tomador_cep' => preg_replace('/\D/', '', (string) ($p['cep'] ?? '')), 'tomador_logradouro' => $p['endereco'] ?? ''] + $v;
        $v['valor'] = number_format((float) ($p['total'] ?? 0), 2, ',', '');
    }
}

// Reapresenta o que foi digitado quando a validação falhou
$erros = $_SESSION['nf_erros'] ?? [];
if (!empty($_SESSION['nf_old'])) {
    $v = $_SESSION['nf_old'] + $v;
}
unset($_SESSION['nf_erros'], $_SESSION['nf_old']);
$in = fn (string $k) => nf_e($v[$k] ?? '');
$err = fn (string $k) => isset($erros[$k]) ? '<div class="invalid-feedback d-block">' . nf_e($erros[$k]) . '</div>' : '';
$producao = (int) $cfg['ambiente'] === 1;
?>
<div class="container-fluid py-4" style="max-width:1100px">
  <?php nf_flash_render(); ?>
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="fw-bold mb-0"><i class="bi bi-receipt me-2"></i>Emitir NFS-e</h3>
    <a href="<?php echo nf_url('list'); ?>" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Notas fiscais</a>
  </div>
  <?php if (!$producao): ?><div class="alert alert-warning">Ambiente de <strong>homologação</strong> — a nota não terá valor fiscal.</div><?php endif; ?>
  <?php if (isset($erros['geral'])): ?><div class="alert alert-danger"><?php echo nf_e($erros['geral']); ?></div><?php endif; ?>

  <form method="post" action="<?php echo nf_url('save'); ?>" id="nfForm">
    <?php echo csrf_field(); ?>
    <input type="hidden" name="tomador_pessoa_id" value="<?php echo $in('tomador_pessoa_id'); ?>">
    <input type="hidden" name="pedido_id" value="<?php echo $in('pedido_id'); ?>">

    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
      <h5 class="fw-bold mb-3">Tomador (cliente)</h5>
      <div class="position-relative mb-3">
        <input id="nfBusca" class="form-control" placeholder="Buscar no cadastro de pessoas (nome, e-mail ou CPF)…" autocomplete="off">
        <div id="nfResultados" class="list-group position-absolute w-100 shadow" style="z-index:20"></div>
      </div>
      <div class="row g-3">
        <div class="col-md-8"><label class="form-label">Nome / razão social</label><input name="tomador_nome" value="<?php echo $in('tomador_nome'); ?>" class="form-control"><?php echo $err('tomador_nome'); ?></div>
        <div class="col-md-4"><label class="form-label">CPF / CNPJ</label><input name="tomador_doc" value="<?php echo $in('tomador_doc'); ?>" class="form-control" inputmode="numeric"><?php echo $err('tomador_doc'); ?></div>
        <div class="col-md-6"><label class="form-label">E-mail</label><input type="email" name="tomador_email" value="<?php echo $in('tomador_email'); ?>" class="form-control"><?php echo $err('tomador_email'); ?></div>
        <div class="col-md-6"><label class="form-label">Telefone</label><input name="tomador_fone" value="<?php echo $in('tomador_fone'); ?>" class="form-control"></div>
      </div>
      <details class="mt-3" <?php echo !empty($v['tomador_logradouro']) ? 'open' : ''; ?>>
        <summary class="text-primary" style="cursor:pointer">Endereço do tomador (opcional)</summary>
        <p class="small text-muted mt-1">Só é enviado se logradouro, número, bairro, CEP e código IBGE do município estiverem preenchidos.</p>
        <div class="row g-3">
          <div class="col-md-6"><label class="form-label">Logradouro</label><input name="tomador_logradouro" value="<?php echo $in('tomador_logradouro'); ?>" class="form-control"></div>
          <div class="col-md-2"><label class="form-label">Número</label><input name="tomador_numero" value="<?php echo $in('tomador_numero'); ?>" class="form-control"></div>
          <div class="col-md-4"><label class="form-label">Complemento</label><input name="tomador_complemento" value="<?php echo $in('tomador_complemento'); ?>" class="form-control"></div>
          <div class="col-md-4"><label class="form-label">Bairro</label><input name="tomador_bairro" value="<?php echo $in('tomador_bairro'); ?>" class="form-control"></div>
          <div class="col-md-4"><label class="form-label">CEP</label><input name="tomador_cep" value="<?php echo $in('tomador_cep'); ?>" class="form-control"></div>
          <div class="col-md-4"><label class="form-label">Cód. IBGE do município</label><input name="tomador_cod_municipio" value="<?php echo $in('tomador_cod_municipio'); ?>" class="form-control" placeholder="4205407"><?php echo $err('tomador_cod_municipio'); ?></div>
        </div>
      </details>
    </div></div>

    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
      <h5 class="fw-bold mb-3">Serviço</h5>
      <div class="row g-3">
        <div class="col-md-4"><label class="form-label">Competência</label><input type="date" name="competencia" value="<?php echo $in('competencia'); ?>" max="<?php echo date('Y-m-d'); ?>" required class="form-control"><?php echo $err('competencia'); ?></div>
        <div class="col-md-4"><label class="form-label">Código de tributação nacional</label><input name="c_trib_nac" value="<?php echo $in('c_trib_nac'); ?>" required maxlength="6" class="form-control"><div class="form-text">6 dígitos, ex.: 041501 = Psicanálise</div><?php echo $err('c_trib_nac'); ?></div>
        <div class="col-md-4"><label class="form-label">Valor do serviço (R$)</label><input name="valor" value="<?php echo $in('valor'); ?>" required inputmode="decimal" placeholder="200,00" class="form-control"><?php echo $err('valor'); ?></div>
        <div class="col-12"><label class="form-label">Descrição do serviço</label><textarea name="descricao" rows="3" required maxlength="2000" class="form-control"><?php echo $in('descricao'); ?></textarea><?php echo $err('descricao'); ?></div>
      </div>
      <p class="small text-muted mt-3 mb-0">ISSQN: operação tributável, não retido · <?php echo (int) $cfg['op_simp_nac'] === 3 ? 'Simples Nacional (ME/EPP)' : 'regime conforme a configuração'; ?> · Série <?php echo nf_e($cfg['serie']); ?>, próxima DPS nº <?php echo nf_e($cfg['proximo_numero']); ?>.</p>
    </div></div>

    <button class="btn btn-primary btn-lg" onclick="return confirm('Emitir a NFS-e agora? <?php echo $producao ? 'Em PRODUÇÃO a nota tem valor fiscal.' : '(homologação)'; ?>')"><i class="bi bi-send me-1"></i>Emitir NFS-e</button>
    <a href="<?php echo nf_url('list'); ?>" class="btn btn-link">Voltar</a>
  </form>
</div>

<script>
(function () {
  const busca = document.getElementById('nfBusca');
  const res = document.getElementById('nfResultados');
  const url = <?php echo json_encode(nf_url('nf_pessoas')); ?>;
  let t;
  busca.addEventListener('input', function () {
    clearTimeout(t);
    const q = busca.value.trim();
    if (q.length < 3) { res.innerHTML = ''; return; }
    t = setTimeout(async function () {
      const lista = await (await fetch(url + '&q=' + encodeURIComponent(q), { headers: { 'Accept': 'application/json' } })).json();
      res.innerHTML = '';
      lista.forEach(function (p) {
        const b = document.createElement('button');
        b.type = 'button';
        b.className = 'list-group-item list-group-item-action';
        b.textContent = p.rotulo;
        b.addEventListener('click', function () {
          Object.entries(p).forEach(function ([k, v]) {
            const e = document.querySelector('#nfForm [name="' + k + '"]');
            if (e) e.value = v ?? '';
          });
          res.innerHTML = '';
          busca.value = '';
        });
        res.appendChild(b);
      });
    }, 300);
  });
})();
</script>
