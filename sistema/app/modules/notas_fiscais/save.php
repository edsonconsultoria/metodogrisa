<?php
// app/modules/notas_fiscais/save.php — valida e emite a NFS-e (POST).
require __DIR__ . '/_bootstrap.php';
nf_exigir_post();

$campos = ['competencia', 'tomador_nome', 'tomador_doc', 'tomador_email', 'tomador_fone', 'tomador_cep', 'tomador_logradouro', 'tomador_numero', 'tomador_complemento', 'tomador_bairro', 'tomador_cod_municipio', 'c_trib_nac', 'descricao', 'valor', 'tomador_pessoa_id', 'pedido_id'];
$d = [];
foreach ($campos as $k) {
    $d[$k] = trim((string) ($_POST[$k] ?? ''));
}
$limites = ['tomador_nome' => 150, 'tomador_doc' => 20, 'tomador_email' => 255, 'tomador_fone' => 20, 'tomador_cep' => 12, 'tomador_logradouro' => 255, 'tomador_numero' => 20, 'tomador_complemento' => 80, 'tomador_bairro' => 80, 'descricao' => 2000];

$erros = [];
$dt = DateTime::createFromFormat('Y-m-d', $d['competencia']);
if (!$dt || $dt->format('Y-m-d') !== $d['competencia']) {
    $erros['competencia'] = 'Informe uma competência válida.';
} elseif ($d['competencia'] > date('Y-m-d')) {
    $erros['competencia'] = 'A competência não pode ser futura.';
}
foreach ($limites as $k => $max) {
    if (mb_strlen($d[$k]) > $max) {
        $erros[$k] = "Máximo de $max caracteres.";
    }
}
if ($d['tomador_email'] !== '' && !filter_var($d['tomador_email'], FILTER_VALIDATE_EMAIL)) {
    $erros['tomador_email'] = 'E-mail inválido.';
}
if ($d['tomador_cod_municipio'] !== '' && !preg_match('/^\d{7}$/', $d['tomador_cod_municipio'])) {
    $erros['tomador_cod_municipio'] = 'O código IBGE tem 7 dígitos.';
}
if (!preg_match('/^\d{6}$/', $d['c_trib_nac'])) {
    $erros['c_trib_nac'] = 'O código de tributação tem 6 dígitos.';
}
if ($d['descricao'] === '') {
    $erros['descricao'] = 'Descreva o serviço.';
}

$d['valor'] = round((float) str_replace(',', '.', str_replace('.', '', $d['valor'])), 2);
$d['tomador_doc'] = NfDpsBuilder::digitos($d['tomador_doc']);
$d['tomador_cep'] = NfDpsBuilder::digitos($d['tomador_cep']);
$d['tomador_pessoa_id'] = ctype_digit($d['tomador_pessoa_id']) ? (int) $d['tomador_pessoa_id'] : null;
$d['pedido_id'] = ctype_digit($d['pedido_id']) ? (int) $d['pedido_id'] : null;
if ($d['valor'] <= 0) {
    $erros['valor'] = 'Informe um valor maior que zero.';
}
if ($d['tomador_doc'] !== '' && !NfseService::documentoValido($d['tomador_doc'])) {
    $erros['tomador_doc'] = 'CPF/CNPJ do tomador inválido.';
}
if ($d['tomador_doc'] !== '' && $d['tomador_nome'] === '') {
    $erros['tomador_nome'] = 'Informe o nome do tomador.';
}

$voltar = function (array $erros) {
    $_SESSION['nf_erros'] = $erros;
    $_SESSION['nf_old'] = array_map(fn ($v) => is_string($v) ? $v : (string) $v, array_intersect_key($_POST, array_flip(['competencia', 'tomador_nome', 'tomador_doc', 'tomador_email', 'tomador_fone', 'tomador_cep', 'tomador_logradouro', 'tomador_numero', 'tomador_complemento', 'tomador_bairro', 'tomador_cod_municipio', 'c_trib_nac', 'descricao', 'valor', 'tomador_pessoa_id', 'pedido_id'])));
    nf_redirect('form');
};
if ($erros) {
    $voltar($erros);
}

try {
    $nota = $nfs->emitir($d, $nfUserId);
} catch (Throwable $e) {
    error_log('[NFS-e] ' . $e->getMessage());
    $voltar(['geral' => $e->getMessage()]);
}

log_event($pdo, 'nf_notas', 'INCLUSAO', "NFS-e: DPS {$nota['n_dps']} ({$nota['status']}) — " . nf_moeda($nota['valor']));
if ($nota['status'] === 'emitida') {
    nf_flash('ok', "NFS-e nº {$nota['numero_nfse']} emitida.");
} elseif ($nota['status'] === 'rejeitada') {
    nf_flash('erro', 'A NFS-e foi rejeitada: ' . $nota['retorno']);
} else {
    nf_flash('erro', 'Sem resposta do Sefin Nacional. Use "Reconsultar" para confirmar se a nota foi gerada.');
}
nf_redirect('view', ['id' => $nota['id']]);
