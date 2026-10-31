<?php

namespace App\Services\Fiscal;

use Carbon\CarbonInterface;
use DOMDocument;
use DOMElement;

/** Monta o XML da DPS (Declaração de Prestação de Serviços) no leiaute nacional v1.00. */
class DpsBuilder
{
    public const NS = 'http://www.sped.fazenda.gov.br/nfse';

    private DOMDocument $doc;

    /** Id da DPS: "DPS" + cód. município (7) + tipo de inscrição (1=CPF, 2=CNPJ) + inscrição (14) + série (5) + nº DPS (15). */
    public static function idDps(string $codMun, string $cnpj, string $serie, int $numero): string
    {
        return 'DPS'.$codMun.'2'.str_pad($cnpj, 14, '0', STR_PAD_LEFT).str_pad($serie, 5, '0', STR_PAD_LEFT).str_pad((string) $numero, 15, '0', STR_PAD_LEFT);
    }

    /**
     * @param  object  $cfg  linha de nf_config
     * @param  array  $n  serie, n_dps, competencia (Y-m-d), tomador_*, c_trib_nac, descricao, valor
     */
    public function build(object $cfg, array $n, CarbonInterface $emissao): array
    {
        $this->doc = new DOMDocument('1.0', 'UTF-8');
        $dps = $this->doc->createElementNS(self::NS, 'DPS');
        $dps->setAttribute('versao', config('fiscal.versao'));
        $this->doc->appendChild($dps);

        $id = self::idDps($cfg->cod_municipio, $cfg->cnpj, $n['serie'], (int) $n['n_dps']);
        $inf = $this->el($dps, 'infDPS');
        $inf->setAttribute('Id', $id);
        $this->el($inf, 'tpAmb', (string) $cfg->ambiente);
        // 1 minuto no passado evita rejeição por relógio adiantado em relação ao servidor da Receita
        $this->el($inf, 'dhEmi', $emissao->copy()->subMinute()->format('Y-m-d\TH:i:sP'));
        $this->el($inf, 'verAplic', config('fiscal.ver_aplic'));
        $this->el($inf, 'serie', (string) (int) $n['serie']);
        $this->el($inf, 'nDPS', (string) (int) $n['n_dps']);
        $this->el($inf, 'dCompet', $n['competencia']);
        $this->el($inf, 'tpEmit', '1');
        // finalidade 0 = NFS-e regular: a homologação exige a tag (E1235), mas o esquema de produção ainda não a aceita
        if ((int) $cfg->ambiente === 2) {
            $this->el($inf, 'finNFSe', '0');
        }
        $this->el($inf, 'cLocEmi', $cfg->cod_municipio);

        $prest = $this->el($inf, 'prest');
        $this->el($prest, 'CNPJ', $cfg->cnpj);
        // Na homologação o CNC costuma não ter a inscrição municipal e o Sefin rejeita a tag (E0120); só vai em produção
        if ((int) $cfg->ambiente === 1) {
            $this->opc($prest, 'IM', $cfg->inscricao_municipal);
        }
        $this->opc($prest, 'fone', self::digitos($cfg->fone));
        $this->opc($prest, 'email', $cfg->email);
        $reg = $this->el($prest, 'regTrib');
        $this->el($reg, 'opSimpNac', (string) $cfg->op_simp_nac);
        if ((int) $cfg->op_simp_nac === 3) {
            $this->el($reg, 'regApTribSN', (string) $cfg->reg_ap_trib_sn);
        }
        $this->el($reg, 'regEspTrib', (string) $cfg->reg_esp_trib);

        $doc = self::digitos($n['tomador_doc'] ?? '');
        if (! empty($n['tomador_nome'])) {
            $toma = $this->el($inf, 'toma');
            if (strlen($doc) === 14) {
                $this->el($toma, 'CNPJ', $doc);
            } elseif (strlen($doc) === 11) {
                $this->el($toma, 'CPF', $doc);
            }
            $this->el($toma, 'xNome', $this->texto($n['tomador_nome'], 150));
            if (! empty($n['tomador_logradouro']) && ! empty($n['tomador_numero']) && ! empty($n['tomador_bairro']) && ! empty($n['tomador_cod_municipio']) && strlen((string) $n['tomador_cep']) === 8) {
                $end = $this->el($toma, 'end');
                $nac = $this->el($end, 'endNac');
                $this->el($nac, 'cMun', $n['tomador_cod_municipio']);
                $this->el($nac, 'CEP', $n['tomador_cep']);
                $this->el($end, 'xLgr', $this->texto($n['tomador_logradouro'], 255));
                $this->el($end, 'nro', $this->texto($n['tomador_numero'], 60));
                $this->opc($end, 'xCpl', $n['tomador_complemento'] ?? null);
                $this->el($end, 'xBairro', $this->texto($n['tomador_bairro'], 60));
            }
            $this->opc($toma, 'fone', self::digitos($n['tomador_fone'] ?? ''));
            $this->opc($toma, 'email', $n['tomador_email'] ?? null);
        }

        $serv = $this->el($inf, 'serv');
        $loc = $this->el($serv, 'locPrest');
        $this->el($loc, 'cLocPrestacao', $cfg->cod_municipio);
        $c = $this->el($serv, 'cServ');
        $this->el($c, 'cTribNac', $n['c_trib_nac']);
        $this->el($c, 'xDescServ', $this->texto($n['descricao'], 2000));

        $val = $this->el($inf, 'valores');
        $this->el($this->el($val, 'vServPrest'), 'vServ', number_format((float) $n['valor'], 2, '.', ''));
        $trib = $this->el($val, 'trib');
        $mun = $this->el($trib, 'tribMun');
        $this->el($mun, 'tribISSQN', '1');   // 1 = operação tributável
        $this->el($mun, 'tpRetISSQN', '1');  // 1 = ISSQN não retido
        $tot = $this->el($trib, 'totTrib');
        $soma = (float) $cfg->p_trib_fed + (float) $cfg->p_trib_est + (float) $cfg->p_trib_mun;
        if ((int) $cfg->op_simp_nac === 3 && $soma > 0) {
            // ME/EPP optante: o leiaute pede um único percentual aproximado (pTotTribSN), não o detalhamento por esfera
            $this->el($tot, 'pTotTribSN', number_format($soma, 2, '.', ''));
        } elseif ($soma > 0) {
            $p = $this->el($tot, 'pTotTrib');
            $this->el($p, 'pTotTribFed', number_format((float) $cfg->p_trib_fed, 2, '.', ''));
            $this->el($p, 'pTotTribEst', number_format((float) $cfg->p_trib_est, 2, '.', ''));
            $this->el($p, 'pTotTribMun', number_format((float) $cfg->p_trib_mun, 2, '.', ''));
        } else {
            $this->el($tot, 'indTotTrib', '0');
        }

        return [$this->doc->saveXML($dps), $id];
    }

    /** Pedido de registro de evento de cancelamento (101101). */
    public function cancelamento(object $cfg, string $chave, string $motivoCodigo, string $motivo, CarbonInterface $agora): string
    {
        $this->doc = new DOMDocument('1.0', 'UTF-8');
        $raiz = $this->doc->createElementNS(self::NS, 'pedRegEvento');
        $raiz->setAttribute('versao', config('fiscal.versao'));
        $this->doc->appendChild($raiz);
        $inf = $this->el($raiz, 'infPedReg');
        $inf->setAttribute('Id', 'PRE'.$chave.'101101001');
        $this->el($inf, 'tpAmb', (string) $cfg->ambiente);
        $this->el($inf, 'verAplic', config('fiscal.ver_aplic'));
        $this->el($inf, 'dhEvento', $agora->copy()->subMinute()->format('Y-m-d\TH:i:sP'));
        $this->el($inf, 'CNPJAutor', $cfg->cnpj);
        $this->el($inf, 'chNFSe', $chave);
        $this->el($inf, 'nPedRegEvento', '1');
        $e = $this->el($inf, 'e101101');
        $this->el($e, 'xDesc', 'Cancelamento de NFS-e');
        $this->el($e, 'cMotivo', $motivoCodigo);
        $this->el($e, 'xMotivo', $this->texto($motivo, 255));

        return $this->doc->saveXML($raiz);
    }

    public static function digitos(?string $v): string
    {
        return preg_replace('/\D/', '', (string) $v);
    }

    private function texto(string $v, int $max): string
    {
        return mb_substr(trim(preg_replace('/\s+/u', ' ', $v)), 0, $max);
    }

    private function el(DOMElement $pai, string $nome, ?string $valor = null): DOMElement
    {
        $e = $this->doc->createElementNS(self::NS, $nome);
        if ($valor !== null) {
            $e->appendChild($this->doc->createTextNode($valor));
        }
        $pai->appendChild($e);

        return $e;
    }

    private function opc(DOMElement $pai, string $nome, ?string $valor): void
    {
        if ($valor !== null && trim($valor) !== '') {
            $this->el($pai, $nome, trim($valor));
        }
    }
}
