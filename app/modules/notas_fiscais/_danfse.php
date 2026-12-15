<?php
// app/modules/notas_fiscais/_danfse.php — HTML do DANFSe gerado pelo sistema (renderizado pelo Dompdf). Espera $n e $cfg.
$e = fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$d = fn ($v) => ($v === null || $v === '') ? '-' : $e($v);
$cnpj = fn ($v) => preg_replace('/^(\d{2})(\d{3})(\d{3})(\d{4})(\d{2})$/', '$1.$2.$3/$4-$5', (string) $v);
$cpf = fn ($v) => preg_replace('/^(\d{3})(\d{3})(\d{3})(\d{2})$/', '$1.$2.$3-$4', (string) $v);
$doc = fn ($v) => strlen((string) $v) === 14 ? $cnpj($v) : (strlen((string) $v) === 11 ? $cpf($v) : ($v ?: '-'));
$dinheiro = fn ($v) => 'R$ ' . number_format((float) $v, 2, ',', '.');
$cod = (string) $n['c_trib_nac'];
$codFmt = substr($cod, 0, 2) . '.' . substr($cod, 2, 2) . '.' . substr($cod, 4, 2);
$fone = fn ($v) => strlen((string) $v) >= 10 ? '(' . substr($v, 0, 2) . ') ' . substr($v, 2, -4) . '-' . substr($v, -4) : $d($v);
$cep = fn ($v) => $v ? preg_replace('/^(\d{2})(\d{3})(\d{3})$/', '$1.$2-$3', (string) $v) : '-';
$dh = $n['dh_emissao'] ? date('d/m/Y H:i:s', strtotime($n['dh_emissao'])) : '-';
$simples = [1 => 'Não Optante', 2 => 'Optante - Microempreendedor Individual (MEI)', 3 => 'Optante - Microempresa ou Empresa de Pequeno Porte (ME/EPP)'][(int) $cfg['op_simp_nac']] ?? '-';
$consulta = NfseService::AMBIENTES[(int) $n['ambiente']]['consulta'] ?? '';
$qr = null;
if (!empty($n['chave_acesso']) && $consulta !== '') {
    try {
        require_once dirname(__DIR__, 2) . '/core/services/fiscal/QrCode.php';
        $qr = (new NfQrCode($consulta . '?tpc=1&chave=' . $n['chave_acesso']))->dataUri(5, 2);
    } catch (Throwable) {
        $qr = null;
    }
}
?>
<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><style>
  @page { margin: 24px 28px; } body { font-family: DejaVu Sans, sans-serif; font-size: 8px; color: #000; }
  table { width: 100%; border-collapse: collapse; } td { vertical-align: top; padding: 2px 4px; }
  .b { border: 1px solid #000; } .t { border-top: 1px solid #000; } .l { font-weight: bold; font-size: 7px; display: block; }
  .sec { background: #e8e8e8; font-weight: bold; width: 17%; } .c { text-align: center; }
</style></head><body>
<table class="b"><tr>
  <td style="width:28%"><span style="font-size:20px;font-weight:bold;color:#1f7a3a">NFS-e</span><br>Nota Fiscal de Serviço eletrônica</td>
  <td class="c"><strong style="font-size:11px">DANFSe v2.0</strong><br><strong style="font-size:10px">Documento Auxiliar da NFS-e</strong><?php if ($n['status'] === 'cancelada'): ?><br><strong style="font-size:12px;color:#b00">NFS-e CANCELADA</strong><?php endif; ?></td>
  <td style="width:26%" class="c">Município: <?php echo $e($cfg['municipio'] . ' - ' . $cfg['uf']); ?><br><small>Ambiente Gerador: 2<br>Tipo de Ambiente: <?php echo (int) $n['ambiente']; ?><?php echo (int) $n['ambiente'] === 2 ? ' — HOMOLOGAÇÃO, sem valor fiscal' : ''; ?></small></td>
</tr></table>
<table class="b" style="border-top:0"><tr><td style="width:75%"><span class="l">CHAVE DE ACESSO DA NFS-e</span><?php echo $d($n['chave_acesso']); ?></td>
  <td rowspan="4" class="c"><?php if ($qr): ?><img src="<?php echo $qr; ?>" style="width:90px;height:90px"><br><?php endif; ?><small>A autenticidade desta NFS-e pode ser verificada pela leitura deste código QR ou pela consulta da chave de acesso no portal nacional da NFS-e</small></td></tr>
  <tr><td><table><tr><td style="width:33%"><span class="l">NÚMERO DA NFS-e</span><?php echo $d($n['numero_nfse']); ?></td><td style="width:33%"><span class="l">COMPETÊNCIA DA NFS-e</span><?php echo date('d/m/Y', strtotime($n['competencia'])); ?></td><td><span class="l">DATA E HORA DA EMISSÃO DA NFS-e</span><?php echo $dh; ?></td></tr></table></td></tr>
  <tr><td><table><tr><td style="width:33%"><span class="l">NÚMERO DA DPS</span><?php echo $e($n['n_dps']); ?></td><td style="width:33%"><span class="l">SÉRIE DA DPS</span><?php echo (int) $n['serie']; ?></td><td><span class="l">DATA E HORA DA EMISSÃO DA DPS</span><?php echo $n['created_at'] ? date('d/m/Y H:i:s', strtotime($n['created_at'])) : '-'; ?></td></tr></table></td></tr>
  <tr><td><table><tr><td style="width:33%"><span class="l">EMITENTE DA NFS-e</span>Prestador</td><td style="width:33%"><span class="l">SITUAÇÃO DA NFS-e</span><?php echo $n['status'] === 'cancelada' ? 'NFS-e Cancelada' : 'NFS-e Gerada'; ?></td><td><span class="l">FINALIDADE</span>-</td></tr></table></td></tr></table>
<table class="b" style="border-top:0"><tr><td class="sec">PRESTADOR / FORNECEDOR</td><td><span class="l">CNPJ / CPF / NIF</span><?php echo $e($cnpj($cfg['cnpj'])); ?></td><td><span class="l">Indicador Municipal (Inscrição)</span><?php echo $d($cfg['inscricao_municipal']); ?></td><td><span class="l">Telefone</span><?php echo $e($fone($cfg['fone'])); ?></td></tr>
  <tr class="t"><td colspan="2"><span class="l">Nome / Nome Empresarial</span><?php echo $e($cfg['razao_social']); ?></td><td><span class="l">Município / Sigla UF</span><?php echo $e($cfg['municipio'] . ' / ' . $cfg['uf']); ?></td><td><span class="l">Código IBGE / CEP</span><?php echo $e(substr($cfg['cod_municipio'], 0, 2) . '.' . substr($cfg['cod_municipio'], 2)); ?> / <?php echo $e($cep($cfg['cep'])); ?></td></tr>
  <tr><td colspan="2"><span class="l">Endereço</span><?php echo $e($cfg['logradouro'] . ', ' . $cfg['numero'] . ', ' . $cfg['bairro']); ?></td><td colspan="2"><span class="l">E-mail</span><?php echo $d($cfg['email']); ?></td></tr>
  <tr><td colspan="2"><span class="l">Simples Nacional na Data de Competência</span><?php echo $e($simples); ?></td><td colspan="2"><span class="l">Regime de Apuração Tributária pelo SN</span><?php echo (int) $cfg['op_simp_nac'] === 3 ? 'Regime de apuração dos tributos federais e municipal pelo Simples Nacional' : '-'; ?></td></tr></table>
<table class="b" style="border-top:0"><tr><td class="sec">TOMADOR / ADQUIRENTE</td><td><span class="l">CNPJ / CPF / NIF</span><?php echo $e($doc($n['tomador_doc'])); ?></td><td><span class="l">Indicador Municipal (Inscrição)</span>-</td><td><span class="l">Telefone</span><?php echo $e($fone($n['tomador_fone'])); ?></td></tr>
  <tr class="t"><td colspan="2"><span class="l">Nome / Nome Empresarial</span><?php echo $d($n['tomador_nome']); ?></td><td><span class="l">Município / Sigla UF</span>-</td><td><span class="l">Código IBGE / CEP</span><?php echo $e($cep($n['tomador_cep'])); ?></td></tr>
  <tr><td colspan="2"><span class="l">Endereço</span><?php echo $n['tomador_logradouro'] ? $e($n['tomador_logradouro'] . ', ' . $n['tomador_numero'] . ', ' . $n['tomador_bairro']) : '-'; ?></td><td colspan="2"><span class="l">E-mail</span><?php echo $d($n['tomador_email']); ?></td></tr></table>
<table class="b" style="border-top:0"><tr><td class="c">DESTINATÁRIO DA OPERAÇÃO NÃO IDENTIFICADO NA NFS-e</td></tr><tr class="t"><td class="c">INTERMEDIÁRIO DA OPERAÇÃO NÃO IDENTIFICADO NA NFS-e</td></tr></table>
<table class="b" style="border-top:0"><tr><td class="sec">SERVIÇO PRESTADO</td><td><span class="l">Código de Tributação Nacional/Municipal</span><?php echo $e($codFmt); ?> / -</td><td><span class="l">Código da NBS</span>-</td><td><span class="l">Local da Prestação / Sigla UF / País</span><?php echo $e($cfg['municipio'] . ' / ' . $cfg['uf']); ?> / -</td></tr>
  <tr><td colspan="4"><span class="l">Descrição do Serviço</span><?php echo nl2br($e($n['descricao'])); ?></td></tr></table>
<table class="b" style="border-top:0"><tr><td class="sec">TRIBUTAÇÃO MUNICIPAL (ISSQN)</td><td><span class="l">Tipo de Tributação do ISSQN</span>Operação Tributável</td><td colspan="2"><span class="l">Município / Sigla UF / País de Incidência do ISSQN</span><?php echo $e($cfg['municipio'] . ' / ' . $cfg['uf']); ?> / -</td></tr>
  <tr class="t"><td><span class="l">BC ISSQN</span>-</td><td><span class="l">Alíquota Aplicada</span>-</td><td><span class="l">Retenção do ISSQN</span>Não Retido</td><td><span class="l">ISSQN Apurado</span>-</td></tr></table>
<table class="b" style="border-top:0"><tr><td class="sec">TRIBUTAÇÃO FEDERAL (EXCETO CBS)</td><td><span class="l">IRRF</span>-</td><td><span class="l">Contribuição Previdenciária - Retida</span>-</td><td><span class="l">Contribuições Sociais - Retidas</span>-</td></tr>
  <tr class="t"><td><span class="l">PIS - Débito Apuração Própria</span>-</td><td><span class="l">COFINS - Débito Apuração Própria</span>-</td><td colspan="2"><span class="l">Descrição Contrib. Sociais - Retidas</span>-</td></tr></table>
<table class="b" style="border-top:0"><tr><td class="sec">VALOR TOTAL DA NFS-e</td><td><span class="l">VALOR DA OPERAÇÃO / SERVIÇO</span><?php echo $dinheiro($n['valor']); ?></td><td><span class="l">Desconto Incondicionado</span>-</td><td><span class="l">Desconto Condicionado</span>-</td></tr>
  <tr class="t"><td><span class="l">Total das Retenções (ISSQN / Federais)</span>-</td><td><span class="l">VALOR LÍQUIDO DA NFS-e</span><?php echo $dinheiro($n['valor']); ?></td><td><span class="l">Total do IBS/CBS</span>R$ 0,00</td><td style="background:#e8e8e8"><span class="l">VALOR LÍQUIDO DA NFS-e + IBS/CBS</span><?php echo $dinheiro($n['valor']); ?></td></tr></table>
<table class="b" style="border-top:0"><tr><td class="sec" style="width:100%">INFORMAÇÕES COMPLEMENTARES</td></tr><tr><td style="height:60px"><?php if ((float) $cfg['p_trib_fed'] > 0 || (float) $cfg['p_trib_mun'] > 0): ?>Totais aproximados dos Tributos cfe. Lei n° 12.741/2012: Federais: <?php echo number_format((float) $cfg['p_trib_fed'], 2, ',', ''); ?> %; Estaduais: <?php echo number_format((float) $cfg['p_trib_est'], 2, ',', ''); ?> %; Municipais: <?php echo number_format((float) $cfg['p_trib_mun'], 2, ',', ''); ?> %;<?php endif; ?></td></tr></table>
<div style="height:150px"></div>
<table class="b"><tr><td style="width:22%"><span class="l">DATA CIENTIFICAÇÃO:</span>&nbsp;</td><td style="width:30%"><span class="l">IDENTIFICAÇÃO E ASSINATURA</span>&nbsp;</td><td><span class="l">N° NFS-e / CHAVE NFS-e</span><?php echo $e($n['numero_nfse'] . ' / ' . $n['chave_acesso']); ?></td></tr></table>
</body></html>
