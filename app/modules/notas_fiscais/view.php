<?php
// app/modules/notas_fiscais/view.php — detalhes da NFS-e e ações (DANFSe, XML, reconsultar, cancelar).
require __DIR__ . '/_bootstrap.php';

$n = $nfs->nota((int) ($_GET['id'] ?? 0));
if (!$n) {
    echo '<div class="alert alert-warning m-4">Nota não encontrada.</div>';
    return;
}
$titulo = $n['numero_nfse'] ? 'NFS-e nº ' . $n['numero_nfse'] : 'DPS nº ' . $n['n_dps'];
$item = fn (string $rotulo, string $valorHtml, string $col = 'col-md-6') => '<div class="' . $col . '"><div class="small text-uppercase text-muted">' . $rotulo . '</div><div>' . $valorHtml . '</div></div>';
?>
<div class="container-fluid py-4" style="max-width:1200px">
  <?php nf_flash_render(); ?>
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h3 class="fw-bold mb-0"><?php echo nf_e($titulo); ?> <?php echo nf_badge($n['status']); ?>
      <?php if ((int) $n['ambiente'] === 2): ?><span class="badge bg-warning-subtle text-warning-emphasis">homologação</span><?php endif; ?></h3>
    <a href="<?php echo nf_url('list'); ?>" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Todas as notas</a>
  </div>
  <div class="row g-4">
    <div class="col-lg-8"><div class="card border-0 shadow-sm"><div class="card-body">
      <h5 class="fw-bold mb-3">Dados</h5>
      <div class="row g-3">
        <?php
        echo $item('Tomador', nf_e(($n['tomador_nome'] ?: 'Não identificado') . ' ' . $n['tomador_doc']));
        echo $item('Valor', '<strong>' . nf_moeda($n['valor']) . '</strong>');
        echo $item('Competência', nf_data($n['competencia']));
        echo $item('Emissão', nf_data($n['dh_emissao'], 'd/m/Y H:i:s'));
        echo $item('Série / DPS', nf_e($n['serie'] . ' / ' . $n['n_dps']));
        echo $item('Ambiente', (int) $n['ambiente'] === 1 ? 'Produção' : 'Homologação');
        echo $item('Serviço (' . nf_e($n['c_trib_nac']) . ')', nl2br(nf_e($n['descricao'])), 'col-12');
        if ($n['tomador_pessoa_id']) {
            echo $item('Cadastro', '<a href="' . BASE_URL . 'index.php?m=pessoas&a=view&id=' . (int) $n['tomador_pessoa_id'] . '">Abrir pessoa</a>');
        }
        if ($n['chave_acesso']) {
            echo $item('Chave de acesso', '<code class="text-break">' . nf_e($n['chave_acesso']) . '</code>', 'col-12');
        }
        if ($n['retorno']) {
            echo $item('Retorno do Sefin Nacional', '<div class="bg-light rounded p-2 small">' . nf_e($n['retorno']) . '</div>', 'col-12');
        }
        if ($n['status'] === 'cancelada') {
            echo $item('Cancelamento', nf_data($n['cancelada_em'], 'd/m/Y H:i') . ' — ' . nf_e($n['cancel_motivo']), 'col-12');
        }
        ?>
      </div>
    </div></div></div>

    <div class="col-lg-4"><div class="card border-0 shadow-sm"><div class="card-body d-grid gap-2">
      <h5 class="fw-bold mb-1">Ações</h5>
      <?php if (in_array($n['status'], ['emitida', 'cancelada'], true)): ?>
        <a href="<?php echo nf_url('nf_danfse', ['id' => $n['id']]); ?>" target="_blank" class="btn btn-primary"><i class="bi bi-file-earmark-pdf me-1"></i>Abrir DANFSe (PDF)</a>
        <a href="<?php echo nf_url('nf_danfse', ['id' => $n['id'], 'local' => 1]); ?>" target="_blank" class="btn btn-link btn-sm">DANFSe gerado pelo sistema</a>
      <?php endif; ?>
      <a href="<?php echo nf_url('form', ['copiar' => $n['id']]); ?>" class="btn btn-outline-primary"><i class="bi bi-files me-1"></i>Copiar nota (nova emissão)</a>
      <?php if ($n['xml_nfse']): ?><a href="<?php echo nf_url('nf_xml', ['id' => $n['id'], 'tipo' => 'nfse']); ?>" class="btn btn-outline-secondary btn-sm"><i class="bi bi-filetype-xml me-1"></i>Baixar XML da NFS-e</a><?php endif; ?>
      <?php if ($n['xml_dps']): ?><a href="<?php echo nf_url('nf_xml', ['id' => $n['id']]); ?>" class="btn btn-outline-secondary btn-sm"><i class="bi bi-filetype-xml me-1"></i>Baixar XML da DPS (enviado)</a><?php endif; ?>
      <?php if ($n['status'] !== 'cancelada'): ?>
        <form method="post" action="<?php echo nf_url('nf_reconsultar', ['id' => $n['id']]); ?>" class="d-grid">
          <?php echo csrf_field(); ?><button class="btn btn-outline-dark"><i class="bi bi-arrow-repeat me-1"></i>Reconsultar no Sefin Nacional</button>
        </form>
      <?php endif; ?>
      <?php if ($n['status'] === 'emitida'): ?>
        <form method="post" action="<?php echo nf_url('nf_cancelar', ['id' => $n['id']]); ?>" class="border-top pt-3 mt-2 d-grid gap-2" onsubmit="return confirm('Cancelar esta NFS-e? A operação é registrada na Receita e não pode ser desfeita.')">
          <?php echo csrf_field(); ?>
          <div class="fw-semibold text-danger">Cancelar nota</div>
          <select name="codigo" class="form-select"><option value="1">Erro na emissão</option><option value="2">Serviço não prestado</option><option value="9">Outros</option></select>
          <textarea name="motivo" rows="2" minlength="15" maxlength="255" required placeholder="Justificativa (mín. 15 caracteres)" class="form-control"></textarea>
          <button class="btn btn-outline-danger"><i class="bi bi-x-circle me-1"></i>Cancelar NFS-e</button>
        </form>
      <?php endif; ?>
    </div></div></div>
  </div>
</div>
