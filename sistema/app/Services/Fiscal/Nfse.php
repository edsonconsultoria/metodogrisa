<?php

namespace App\Services\Fiscal;

use DOMDocument;
use DOMXPath;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Orquestra a emissão, consulta e cancelamento de NFS-e (grava tudo em nf_notas). */
class Nfse
{
    public static function config(): object
    {
        return DB::table('nf_config')->orderBy('id')->first() ?? throw new RuntimeException('Configuração fiscal não instalada.');
    }

    public static function certificado(object $cfg): Certificado
    {
        if (! $cfg->certificado) {
            throw new RuntimeException('Envie o certificado digital A1 (.pfx) na Configuração fiscal antes de emitir.');
        }

        return Certificado::ler(base64_decode(Crypt::decryptString($cfg->certificado)), Crypt::decryptString($cfg->certificado_senha));
    }

    /** Valida CPF (11) ou CNPJ (14). */
    public static function documentoValido(string $d): bool
    {
        if (strlen($d) === 11 && ! preg_match('/^(\d)\1+$/', $d)) {
            for ($t = 9; $t < 11; $t++) {
                for ($s = 0, $c = 0; $c < $t; $c++) {
                    $s += $d[$c] * (($t + 1) - $c);
                }
                if ($d[$c] != ((10 * $s) % 11) % 10) {
                    return false;
                }
            }

            return true;
        }
        if (strlen($d) === 14 && ! preg_match('/^(\d)\1+$/', $d)) {
            foreach ([[5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2], [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2]] as $i => $pesos) {
                $s = 0;
                foreach ($pesos as $k => $p) {
                    $s += $d[$k] * $p;
                }
                $r = $s % 11;
                if ($d[12 + $i] != ($r < 2 ? 0 : 11 - $r)) {
                    return false;
                }
            }

            return true;
        }

        return false;
    }

    /** Cria a DPS, assina, envia ao Sefin Nacional e registra o resultado. Retorna a nota gravada. */
    public static function emitir(array $d, ?int $userId): object
    {
        $cfg = self::config();
        $cert = self::certificado($cfg);
        $agora = now('America/Sao_Paulo');

        $id = DB::transaction(function () use ($cfg, $d, $userId, $agora) {
            $c = DB::table('nf_config')->where('id', $cfg->id)->lockForUpdate()->first();
            // A API só aceita séries 1–49999 (70000 é do Emissor Web do portal, erro E0010): corrige a configuração sozinho
            if ((int) $c->serie < 1 || (int) $c->serie > 49999) {
                $maior = (int) DB::table('nf_notas')->where('ambiente', $c->ambiente)->where('serie', '00001')->max('n_dps');
                DB::table('nf_config')->where('id', $c->id)->update(['serie' => '00001', 'proximo_numero' => $maior + 1]);
                $c->serie = '00001';
                $c->proximo_numero = $maior + 1;
            }
            $n = (int) $c->proximo_numero;
            $d += ['serie' => $c->serie, 'n_dps' => $n, 'ambiente' => $c->ambiente];
            [$xml, $idDps] = (new DpsBuilder)->build($c, $d, $agora);
            DB::table('nf_config')->where('id', $c->id)->update(['proximo_numero' => $n + 1]);

            return DB::table('nf_notas')->insertGetId(array_merge(
                array_intersect_key($d, array_flip(['serie', 'n_dps', 'ambiente', 'competencia', 'tomador_pessoa_id', 'pedido_id', 'tomador_doc', 'tomador_nome', 'tomador_email', 'tomador_fone', 'tomador_cep', 'tomador_logradouro', 'tomador_numero', 'tomador_complemento', 'tomador_bairro', 'tomador_cod_municipio', 'c_trib_nac', 'descricao', 'valor'])),
                ['id_dps' => $idDps, 'status' => 'pendente', 'xml_dps' => $xml, 'user_id' => $userId, 'created_at' => now(), 'updated_at' => now()]
            ));
        });

        $nota = DB::table('nf_notas')->find($id);
        $assinado = XmlSigner::assinar($nota->xml_dps, 'infDPS', $cert);
        DB::table('nf_notas')->where('id', $id)->update(['xml_dps' => $assinado]);

        try {
            $r = (new NfseClient($cert, (int) $nota->ambiente))->emitir($assinado);
        } catch (\Throwable $e) {
            // sem resposta: a nota pode ter sido gerada; "Reconsultar" recupera pelo Id da DPS
            DB::table('nf_notas')->where('id', $id)->update(['retorno' => 'Sem resposta do Sefin Nacional: '.$e->getMessage(), 'updated_at' => now()]);

            return DB::table('nf_notas')->find($id);
        }

        return self::registrar($id, $r);
    }

    /** Reconsulta nota pendente (pelo Id da DPS) ou atualiza uma já emitida (pela chave). */
    public static function reconsultar(int $id): object
    {
        $nota = DB::table('nf_notas')->find($id) ?? throw new RuntimeException('Nota não encontrada.');
        $cfg = self::config();
        $cli = new NfseClient(self::certificado($cfg), (int) $nota->ambiente);
        $chave = $nota->chave_acesso ?: $cli->chavePorDps($nota->id_dps);
        if (! $chave) {
            DB::table('nf_notas')->where('id', $id)->update(['retorno' => 'A DPS não consta no Sefin Nacional (não foi processada).', 'status' => $nota->status === 'pendente' ? 'rejeitada' : $nota->status, 'updated_at' => now()]);

            return DB::table('nf_notas')->find($id);
        }
        $r = $cli->consultar($chave);
        $r['chave'] ??= $chave;

        return self::registrar($id, $r);
    }

    public static function cancelar(int $id, string $codigo, string $motivo): object
    {
        $nota = DB::table('nf_notas')->find($id);
        if (! $nota || $nota->status !== 'emitida') {
            throw new RuntimeException('Somente notas emitidas podem ser canceladas.');
        }
        $cfg = self::config();
        $cert = self::certificado($cfg);
        $cfg->ambiente = $nota->ambiente;
        $xml = XmlSigner::assinar((new DpsBuilder)->cancelamento($cfg, $nota->chave_acesso, $codigo, $motivo, now('America/Sao_Paulo')), 'infPedReg', $cert);
        $r = (new NfseClient($cert, (int) $nota->ambiente))->cancelar($nota->chave_acesso, $xml);
        if (! $r['ok']) {
            throw new RuntimeException('O Sefin Nacional recusou o cancelamento: '.implode(' | ', $r['mensagens']));
        }
        DB::table('nf_notas')->where('id', $id)->update(['status' => 'cancelada', 'cancel_motivo' => $motivo, 'cancelada_em' => now(), 'retorno' => implode(' | ', $r['mensagens']) ?: 'Cancelamento registrado.', 'updated_at' => now()]);

        return DB::table('nf_notas')->find($id);
    }

    /** DANFSe oficial do ADN (guardado em storage) ou null. */
    public static function danfseOficial(object $nota): ?string
    {
        if (! $nota->chave_acesso) {
            return null;
        }
        $arq = storage_path("app/private/fiscal/{$nota->chave_acesso}.pdf");
        if (is_file($arq)) {
            return file_get_contents($arq);
        }
        try {
            $pdf = (new NfseClient(self::certificado(self::config()), (int) $nota->ambiente))->danfse($nota->chave_acesso);
        } catch (\Throwable) {
            return null;
        }
        if ($pdf) {
            @mkdir(dirname($arq), 0750, true);
            file_put_contents($arq, $pdf);
        }

        return $pdf;
    }

    private static function registrar(int $id, array $r): object
    {
        $upd = ['retorno' => implode(' | ', $r['mensagens']) ?: null, 'updated_at' => now()];
        if ($r['ok'] && ($r['chave'] || $r['xml'])) {
            $dados = self::lerNfse((string) $r['xml']);
            $upd += [
                'status' => 'emitida', 'chave_acesso' => $r['chave'] ?: $dados['chave'], 'xml_nfse' => $r['xml'],
                'numero_nfse' => $dados['numero'], 'dh_emissao' => $dados['dh'] ?? now(),
            ];
        } elseif (! $r['ok']) {
            $upd += ['status' => DB::table('nf_notas')->where('id', $id)->value('status') === 'emitida' ? 'emitida' : 'rejeitada'];
            $upd['retorno'] = $upd['retorno'] ?: 'HTTP '.$r['http'];
        }
        DB::table('nf_notas')->where('id', $id)->update($upd);

        return DB::table('nf_notas')->find($id);
    }

    /** Extrai número, chave e data/hora de processamento do XML da NFS-e retornado. */
    public static function lerNfse(string $xml): array
    {
        $out = ['numero' => null, 'chave' => null, 'dh' => null];
        if ($xml === '') {
            return $out;
        }
        $doc = new DOMDocument;
        if (! @$doc->loadXML($xml)) {
            return $out;
        }
        $x = new DOMXPath($doc);
        $v = fn (string $tag) => trim((string) $x->evaluate("string(//*[local-name()='$tag'])"));
        $out['numero'] = $v('nNFSe') !== '' ? (int) $v('nNFSe') : null;
        $id = (string) $x->evaluate("string(//*[local-name()='infNFSe']/@Id)");
        $out['chave'] = preg_match('/(\d{50})$/', $id, $m) ? $m[1] : null;
        $out['dh'] = $v('dhProc') !== '' ? date('Y-m-d H:i:s', strtotime($v('dhProc'))) : null;

        return $out;
    }

    /**
     * Importa do ADN as NFS-e já emitidas pelo prestador (e marca as canceladas), cadastrando em "101_pessoas" os tomadores ainda não cadastrados.
     *
     * @return array{notas: int, atualizadas: int, canceladas: int, pessoas: int}
     */
    public static function importar(int $ambiente, ?int $userId): array
    {
        $cfg = self::config();
        $cli = new NfseClient(self::certificado($cfg), $ambiente);
        $res = ['notas' => 0, 'atualizadas' => 0, 'canceladas' => 0, 'pessoas' => 0];
        $nsu = 0;
        for ($pag = 0; $pag < 500; $pag++) {
            $r = $cli->distribuicao($nsu, $cfg->cnpj);
            if (! $r['ok']) {
                throw new RuntimeException('O ADN recusou a consulta: '.implode(' | ', $r['mensagens']));
            }
            if (! $r['docs']) {
                break;
            }
            foreach ($r['docs'] as $d) {
                $nsu = max($nsu, $d['nsu']);
                if (! $d['xml']) {
                    continue;
                }
                if (str_contains($d['tipo'], 'EVENTO')) {
                    $res['canceladas'] += self::importarEvento($d['xml'], $d['chave']);
                } elseif (str_contains($d['tipo'], 'NFSE')) {
                    self::importarNota($d['xml'], $d['chave'], $ambiente, $cfg, $userId, $res);
                }
            }
        }

        return $res;
    }

    /** Cancelamento (evento 101101) de uma nota já importada. */
    private static function importarEvento(string $xml, ?string $chave): int
    {
        $doc = new DOMDocument;
        if (! @$doc->loadXML($xml)) {
            return 0;
        }
        $x = new DOMXPath($doc);
        $v = fn (string $tag) => trim((string) $x->evaluate("string(//*[local-name()='$tag'])"));
        $chave = $v('chNFSe') ?: $chave;
        if (! $chave || ! str_contains($xml, 'e101101')) {
            return 0;
        }

        return DB::table('nf_notas')->where('chave_acesso', $chave)->where('status', '!=', 'cancelada')->update([
            'status' => 'cancelada', 'cancel_motivo' => mb_substr($v('xMotivo') ?: 'Cancelada no portal nacional', 0, 255), 'cancelada_em' => now(), 'updated_at' => now(),
        ]);
    }

    private static function importarNota(string $xml, ?string $chaveDoc, int $ambiente, object $cfg, ?int $userId, array &$res): void
    {
        $doc = new DOMDocument;
        if (! @$doc->loadXML($xml)) {
            return;
        }
        $x = new DOMXPath($doc);
        $v = fn (string $tag, string $ctx = '') => trim((string) $x->evaluate("string(//*[local-name()='$tag'])"));
        $dados = self::lerNfse($xml);
        $chave = $dados['chave'] ?: $chaveDoc;
        // só notas em que a empresa é a prestadora
        $prest = preg_replace('/\D/', '', (string) $x->evaluate("string(//*[local-name()='emit']/*[local-name()='CNPJ'])"));
        if (! $chave || ($prest !== '' && $prest !== $cfg->cnpj)) {
            return;
        }
        $toma = fn (string $tag) => trim((string) $x->evaluate("string(//*[local-name()='toma']//*[local-name()='$tag'])"));
        $doc_t = preg_replace('/\D/', '', $toma('CNPJ') ?: $toma('CPF'));
        $nome = $toma('xNome');
        $comp = $v('dCompet');
        $nota = [
            'ambiente' => (int) ($v('tpAmb') ?: $ambiente), 'serie' => str_pad($v('serie') ?: '1', 5, '0', STR_PAD_LEFT), 'n_dps' => (int) $v('nDPS'), 'id_dps' => (string) $x->evaluate("string(//*[local-name()='infDPS']/@Id)") ?: null,
            'status' => 'emitida', 'competencia' => $comp !== '' ? substr($comp, 0, 10) : substr((string) ($dados['dh'] ?? date('Y-m-d')), 0, 10),
            'tomador_doc' => $doc_t ?: null, 'tomador_nome' => $nome ? mb_substr($nome, 0, 255) : null, 'tomador_email' => $toma('email') ?: null, 'tomador_fone' => substr(preg_replace('/\D/', '', $toma('fone')), 0, 20) ?: null,
            'tomador_cep' => substr(preg_replace('/\D/', '', $toma('CEP')), 0, 8) ?: null, 'tomador_logradouro' => $toma('xLgr') ?: null, 'tomador_numero' => mb_substr($toma('nro'), 0, 20) ?: null,
            'tomador_complemento' => mb_substr($toma('xCpl'), 0, 80) ?: null, 'tomador_bairro' => mb_substr($toma('xBairro'), 0, 80) ?: null, 'tomador_cod_municipio' => preg_match('/^\d{7}$/', $toma('cMun')) ? $toma('cMun') : null,
            'c_trib_nac' => $v('cTribNac') ?: $cfg->c_trib_nac, 'descricao' => $v('xDescServ') ?: 'Serviço', 'valor' => (float) $v('vServ'),
            'chave_acesso' => $chave, 'numero_nfse' => $dados['numero'], 'dh_emissao' => $dados['dh'], 'xml_nfse' => $xml, 'retorno' => 'Importada do portal nacional (ADN).', 'updated_at' => now(),
        ];
        // vincula (ou cadastra) o tomador em "101_pessoas"
        if ($doc_t !== '' && $nome) {
            $nota['tomador_pessoa_id'] = self::pessoaDoTomador($doc_t, $nota, $res);
        }
        $existente = DB::table('nf_notas')->where('chave_acesso', $chave)->first()
            ?? DB::table('nf_notas')->where(['ambiente' => $nota['ambiente'], 'serie' => $nota['serie'], 'n_dps' => $nota['n_dps']])->first();
        if ($existente) {
            // nota emitida pelo sistema: só completa o que faltar, preservando o que já está gravado
            $upd = ['status' => $existente->status === 'cancelada' ? 'cancelada' : 'emitida', 'chave_acesso' => $chave, 'numero_nfse' => $nota['numero_nfse'], 'dh_emissao' => $nota['dh_emissao'], 'xml_nfse' => $xml, 'updated_at' => now()];
            if (! $existente->tomador_pessoa_id && ! empty($nota['tomador_pessoa_id'])) {
                $upd['tomador_pessoa_id'] = $nota['tomador_pessoa_id'];
            }
            DB::table('nf_notas')->where('id', $existente->id)->update($upd);
            $res['atualizadas']++;

            return;
        }
        DB::table('nf_notas')->insert($nota + ['user_id' => $userId, 'created_at' => now()]);
        $res['notas']++;
    }

    /** Id da pessoa com este CPF/CNPJ; se não existir, cadastra com os dados da nota. */
    private static function pessoaDoTomador(string $doc, array $nota, array &$res): int
    {
        $id = DB::table('101_pessoas')->whereRaw("REPLACE(REPLACE(REPLACE(REPLACE(TRIM(cpf_cnpj),'.',''),'-',''),'/',''),' ','') = ?", [$doc])->value('id');
        if ($id) {
            return (int) $id;
        }
        $c = fn (?string $s, int $n = 50) => $s === null || $s === '' ? null : mb_substr($s, 0, $n);
        $juridica = strlen($doc) === 14;
        $res['pessoas']++;

        return (int) DB::table('101_pessoas')->insertGetId([
            'nome' => mb_substr($nota['tomador_nome'], 0, 50), 'razao_social' => $juridica ? $c($nota['tomador_nome']) : null, 'cpf_cnpj' => $doc,
            'endereco' => $c($nota['tomador_logradouro']), 'numero' => $c($nota['tomador_numero']), 'complemento' => $c($nota['tomador_complemento']), 'bairro' => $c($nota['tomador_bairro']),
            'cep' => $c($nota['tomador_cep']), 'fone_1' => $c($nota['tomador_fone']), 'email' => $c($nota['tomador_email']), 'cliente' => 'S', 'eh_usuario' => 0,
            'obs' => 'Cadastrado na importação de NFS-e', 'inclusao' => now(), 'alteracao' => now(),
        ]);
    }
}
