<?php
// app/modules/notas_fiscais/nf_config_save.php — valida e grava a configuração fiscal (POST).
require __DIR__ . '/_bootstrap.php';
nf_exigir_post();

$campos = ['cnpj', 'razao_social', 'inscricao_municipal', 'cod_municipio', 'municipio', 'uf', 'cep', 'logradouro', 'numero', 'complemento', 'bairro', 'fone', 'email', 'op_simp_nac', 'reg_ap_trib_sn', 'reg_esp_trib', 'serie', 'proximo_numero', 'ambiente', 'c_trib_nac', 'descricao_padrao', 'p_trib_fed', 'p_trib_est', 'p_trib_mun'];
$d = [];
foreach ($campos as $k) {
    $d[$k] = trim((string) ($_POST[$k] ?? ''));
}
$erros = [];
$d['cnpj'] = NfDpsBuilder::digitos($d['cnpj']);
if (strlen($d['cnpj']) !== 14 || !NfseService::documentoValido($d['cnpj'])) {
    $erros['cnpj'] = 'CNPJ inválido.';
}
foreach (['razao_social' => 255, 'inscricao_municipal' => 20, 'municipio' => 80, 'logradouro' => 255, 'numero' => 20, 'complemento' => 80, 'bairro' => 80, 'email' => 255, 'descricao_padrao' => 255] as $k => $max) {
    if (mb_strlen($d[$k]) > $max) {
        $erros[$k] = "Máximo de $max caracteres.";
    }
}
foreach (['razao_social', 'municipio', 'descricao_padrao'] as $k) {
    if ($d[$k] === '') {
        $erros[$k] = 'Campo obrigatório.';
    }
}
if (!preg_match('/^\d{7}$/', $d['cod_municipio'])) {
    $erros['cod_municipio'] = 'O código IBGE tem 7 dígitos.';
}
if (!preg_match('/^[A-Za-z]{2}$/', $d['uf'])) {
    $erros['uf'] = 'Informe a sigla da UF.';
}
if ($d['email'] !== '' && !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
    $erros['email'] = 'E-mail inválido.';
}
if (!preg_match('/^\d{1,5}$/', $d['serie']) || (int) $d['serie'] < 1 || (int) $d['serie'] > 49999) {
    $erros['serie'] = 'A série deve estar entre 1 e 49999 (faixa da API).';
}
if (!ctype_digit($d['proximo_numero']) || (int) $d['proximo_numero'] < 1) {
    $erros['proximo_numero'] = 'Informe um número a partir de 1.';
}
if (!preg_match('/^\d{6}$/', $d['c_trib_nac'])) {
    $erros['c_trib_nac'] = 'O código de tributação tem 6 dígitos.';
}
$validos = ['op_simp_nac' => ['1', '2', '3'], 'reg_ap_trib_sn' => ['1', '2', '3'], 'reg_esp_trib' => ['0', '1', '2', '3', '4', '5', '6'], 'ambiente' => ['1', '2']];
foreach ($validos as $k => $ok) {
    if (!in_array($d[$k], $ok, true)) {
        $erros[$k] = 'Opção inválida.';
    }
}
foreach (['p_trib_fed', 'p_trib_est', 'p_trib_mun'] as $k) {
    $num = str_replace(',', '.', $d[$k]);
    if ($num === '') {
        $num = '0';
    }
    if (!is_numeric($num) || (float) $num < 0 || (float) $num > 100) {
        $erros[$k] = 'Percentual entre 0 e 100.';
    }
    $d[$k] = (float) $num;
}
if ($erros) {
    $_SESSION['nf_erros'] = $erros;
    $_SESSION['nf_old'] = array_intersect_key(array_map('strval', array_filter($_POST, 'is_string')), array_flip($campos));
    nf_flash('erro', 'Corrija os campos destacados.');
    nf_redirect('config');
}
$d['uf'] = strtoupper($d['uf']);
$d['cep'] = NfDpsBuilder::digitos($d['cep']);
$d['fone'] = NfDpsBuilder::digitos($d['fone']);
$d['serie'] = str_pad($d['serie'], 5, '0', STR_PAD_LEFT);
foreach (['inscricao_municipal', 'cep', 'logradouro', 'numero', 'complemento', 'bairro', 'fone', 'email'] as $k) {
    $d[$k] = $d[$k] === '' ? null : $d[$k];
}
$nfs->salvarConfig($d);
log_event($pdo, 'nf_config', 'ALTERACAO', 'Atualizou a configuração fiscal');
nf_flash('ok', 'Configuração fiscal salva.');
nf_redirect('config');
