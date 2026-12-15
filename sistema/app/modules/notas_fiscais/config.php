<?php
// app/modules/notas_fiscais/config.php — configuração fiscal (prestador, tributação, numeração e certificado A1).
require __DIR__ . '/_bootstrap.php';

$cfg = $nfs->config();
$erros = $_SESSION['nf_erros'] ?? [];
$c = !empty($_SESSION['nf_old']) ? $_SESSION['nf_old'] + $cfg : $cfg;
unset($_SESSION['nf_erros'], $_SESSION['nf_old']);
$in = fn (string $k) => nf_e($c[$k] ?? '');
$err = fn (string $k) => isset($erros[$k]) ? '<div class="invalid-feedback d-block">' . nf_e($erros[$k]) . '</div>' : '';
$sel = function (string $nome, array $opcoes) use ($c): string {
    $h = '<select name="' . $nome . '" class="form-select">';
    foreach ($opcoes as $k => $t) {
        $h .= '<option value="' . $k . '"' . ((string) ($c[$nome] ?? '') === (string) $k ? ' selected' : '') . '>' . nf_e($t) . '</option>';
    }
    return $h . '</select>';
};
$campo = fn (string $nome, string $rotulo, string $col = 'col-md-3', string $extra = '') => '<div class="' . $col . '"><label class="form-label">' . $rotulo . '</label><input name="' . $nome . '" value="' . $in($nome) . '" class="form-control" ' . $extra . '>' . $err($nome) . '</div>';
$certOk = $nfs->certificadoLegivel($cfg);
?>
<div class="container-fluid py-4" style="max-width:1100px">
  <?php nf_flash_render(); ?>
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="fw-bold mb-0"><i class="bi bi-gear me-2"></i>Configuração fiscal</h3>
    <a href="<?php echo nf_url('list'); ?>" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Notas fiscais</a>
  </div>

  <div class="card border-0 shadow-sm mb-4"><div class="card-body">
    <h5 class="fw-bold">Certificado digital A1 (e-CNPJ)</h5>
    <?php if ($certOk): ?>
      <p class="text-success mb-2"><i class="bi bi-check-circle me-1"></i><?php echo nf_e($cfg['certificado_titular']); ?> — válido até <?php echo nf_data($cfg['certificado_validade']); ?></p>
    <?php elseif (!empty($cfg['certificado'])): ?>
      <p class="text-danger mb-2">O certificado gravado veio do sistema antigo e não pode ser lido aqui. Reenvie o arquivo .pfx/.p12 com a senha.</p>
    <?php else: ?>
      <p class="text-danger mb-2">Nenhum certificado enviado. A emissão exige o e-CNPJ do prestador (arquivo .pfx/.p12).</p>
    <?php endif; ?>
    <form method="post" action="<?php echo nf_url('nf_certificado'); ?>" enctype="multipart/form-data" class="row g-2 align-items-end">
      <?php echo csrf_field(); ?>
      <div class="col-md-5"><label class="form-label">Arquivo .pfx</label><input type="file" name="pfx" accept=".pfx,.p12" required class="form-control"></div>
      <div class="col-md-4"><label class="form-label">Senha</label><input type="password" name="senha" required autocomplete="off" class="form-control"></div>
      <div class="col-md-3"><button class="btn btn-dark w-100"><i class="bi bi-upload me-1"></i>Enviar certificado</button></div>
    </form>
    <a href="<?php echo nf_url('nf_diagnostico'); ?>" target="_blank" class="btn btn-sm btn-outline-secondary mt-3"><i class="bi bi-activity me-1"></i>Testar conexão com a Receita</a>
    <p class="small text-muted mt-2 mb-0">O arquivo e a senha ficam criptografados no banco (AES-256) e só são usados para assinar e autenticar na API nacional.</p>
  </div></div>

  <form method="post" action="<?php echo nf_url('nf_config_save'); ?>">
    <?php echo csrf_field(); ?>
    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
      <h5 class="fw-bold mb-3">Prestador</h5>
      <div class="row g-3">
        <?php
        echo $campo('cnpj', 'CNPJ');
        echo $campo('razao_social', 'Razão social', 'col-md-9', 'required maxlength="255"');
        echo $campo('inscricao_municipal', 'Inscrição municipal');
        echo $campo('fone', 'Telefone');
        echo $campo('email', 'E-mail', 'col-md-6', 'type="email"');
        echo $campo('logradouro', 'Logradouro', 'col-md-6');
        echo $campo('numero', 'Número');
        echo $campo('complemento', 'Complemento');
        echo $campo('bairro', 'Bairro');
        echo $campo('cep', 'CEP');
        echo $campo('municipio', 'Município', 'col-md-3', 'required');
        echo $campo('uf', 'UF', 'col-md-3', 'maxlength="2" required');
        echo $campo('cod_municipio', 'Cód. IBGE do município', 'col-md-3', 'required');
        ?>
      </div>
    </div></div>

    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
      <h5 class="fw-bold mb-3">Tributação e numeração</h5>
      <div class="row g-3">
        <div class="col-md-3"><label class="form-label">Simples Nacional</label><?php echo $sel('op_simp_nac', [1 => 'Não optante', 2 => 'Optante — MEI', 3 => 'Optante — ME/EPP']); ?></div>
        <div class="col-md-3"><label class="form-label">Apuração dos tributos (SN)</label><?php echo $sel('reg_ap_trib_sn', [1 => 'Federais e municipal pelo SN', 2 => 'Federais pelo SN, ISSQN fora', 3 => 'Federais e municipal fora do SN']); ?></div>
        <div class="col-md-3"><label class="form-label">Regime especial</label><?php echo $sel('reg_esp_trib', [0 => 'Nenhum', 1 => 'Ato cooperado', 2 => 'Estimativa', 3 => 'Sociedade de profissionais', 4 => 'Cooperativa', 5 => 'MEI (ME/EPP)', 6 => 'ME/EPP sociedade']); ?></div>
        <div class="col-md-3"><label class="form-label">Ambiente</label><?php echo $sel('ambiente', [2 => 'Homologação (sem valor fiscal)', 1 => 'Produção']); ?></div>
        <?php
        echo $campo('serie', 'Série da DPS');
        echo $campo('proximo_numero', 'Próximo nº da DPS', 'col-md-3', 'inputmode="numeric"');
        echo $campo('c_trib_nac', 'Cód. tributação nacional padrão', 'col-md-3', 'maxlength="6"');
        echo $campo('descricao_padrao', 'Descrição padrão', 'col-md-3', 'maxlength="255"');
        echo $campo('p_trib_fed', 'Tributos aprox. federais (%)', 'col-md-4');
        echo $campo('p_trib_est', 'Tributos aprox. estaduais (%)', 'col-md-4');
        echo $campo('p_trib_mun', 'Tributos aprox. municipais (%)', 'col-md-4');
        ?>
      </div>
      <p class="small text-muted mt-3 mb-0">Série: para emissão por sistema próprio (API) o Sefin Nacional só aceita séries de <strong>1 a 49999</strong>; a série 70000 é do Emissor Web do portal (erro E0010). A numeração é separada da do portal. Teste sempre em <strong>homologação</strong> antes de usar produção.</p>
    </div></div>
    <button class="btn btn-primary btn-lg"><i class="bi bi-save me-1"></i>Salvar configuração</button>
  </form>
</div>
