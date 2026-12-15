<?php
// app/core/services/fiscal/NfseService.php
// Orquestra a emissão, consulta, cancelamento e importação de NFS-e (Padrão Nacional) gravando em nf_notas.

require_once __DIR__ . '/Certificado.php';
require_once __DIR__ . '/XmlSigner.php';
require_once __DIR__ . '/DpsBuilder.php';
require_once __DIR__ . '/NfseClient.php';

class NfseService
{
    public const VERSAO = '1.01';
    public const VER_APLIC = 'MetodoGrisa-1.0';
    public const ALGORITMO = 'sha256';
    public const TIMEOUT = 40;
    public const AMBIENTES = [
        1 => [
            'nome' => 'Produção',
            'sefin' => 'https://sefin.nfse.gov.br/SefinNacional',
            'adn' => 'https://adn.nfse.gov.br',
            'consulta' => 'https://www.nfse.gov.br/ConsultaPublica',
        ],
        2 => [
            'nome' => 'Homologação (produção restrita)',
            'sefin' => 'https://sefin.producaorestrita.nfse.gov.br/SefinNacional',
            'adn' => 'https://adn.producaorestrita.nfse.gov.br',
            'consulta' => 'https://www.producaorestrita.nfse.gov.br/ConsultaPublica',
        ],
    ];
    public const STATUS = ['emitida', 'pendente', 'rejeitada', 'cancelada'];

    public function __construct(private PDO $pdo)
    {
    }

    // ------------------------------------------------------------------ instalação

    /** Cria as tabelas do módulo se ainda não existirem (aditivo, não altera as existentes). */
    public function instalar(): void
    {
        $this->pdo->exec("CREATE TABLE IF NOT EXISTS `nf_config` (
            `id` bigint unsigned NOT NULL AUTO_INCREMENT,
            `cnpj` varchar(14) NOT NULL,
            `razao_social` varchar(255) NOT NULL,
            `inscricao_municipal` varchar(20) DEFAULT NULL,
            `cod_municipio` varchar(7) NOT NULL DEFAULT '4205407',
            `municipio` varchar(80) NOT NULL DEFAULT 'Florianópolis',
            `uf` varchar(2) NOT NULL DEFAULT 'SC',
            `cep` varchar(8) DEFAULT NULL,
            `logradouro` varchar(255) DEFAULT NULL,
            `numero` varchar(20) DEFAULT NULL,
            `complemento` varchar(80) DEFAULT NULL,
            `bairro` varchar(80) DEFAULT NULL,
            `fone` varchar(20) DEFAULT NULL,
            `email` varchar(255) DEFAULT NULL,
            `op_simp_nac` tinyint unsigned NOT NULL DEFAULT 3,
            `reg_ap_trib_sn` tinyint unsigned NOT NULL DEFAULT 1,
            `reg_esp_trib` tinyint unsigned NOT NULL DEFAULT 0,
            `serie` varchar(5) NOT NULL DEFAULT '00001',
            `proximo_numero` bigint unsigned NOT NULL DEFAULT 1,
            `ambiente` tinyint unsigned NOT NULL DEFAULT 2,
            `c_trib_nac` varchar(6) NOT NULL DEFAULT '041501',
            `descricao_padrao` varchar(255) NOT NULL DEFAULT 'Consulta',
            `p_trib_fed` decimal(5,2) NOT NULL DEFAULT 0.00,
            `p_trib_est` decimal(5,2) NOT NULL DEFAULT 0.00,
            `p_trib_mun` decimal(5,2) NOT NULL DEFAULT 0.00,
            `certificado` longtext DEFAULT NULL,
            `certificado_senha` text DEFAULT NULL,
            `certificado_validade` date DEFAULT NULL,
            `certificado_titular` varchar(255) DEFAULT NULL,
            `created_at` timestamp NULL DEFAULT NULL,
            `updated_at` timestamp NULL DEFAULT NULL,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $this->pdo->exec("CREATE TABLE IF NOT EXISTS `nf_notas` (
            `id` bigint unsigned NOT NULL AUTO_INCREMENT,
            `ambiente` tinyint unsigned NOT NULL,
            `serie` varchar(5) NOT NULL,
            `n_dps` bigint unsigned NOT NULL,
            `id_dps` varchar(45) DEFAULT NULL,
            `status` varchar(12) NOT NULL DEFAULT 'pendente',
            `competencia` date NOT NULL,
            `tomador_pessoa_id` int unsigned DEFAULT NULL,
            `pedido_id` bigint unsigned DEFAULT NULL,
            `tomador_doc` varchar(14) DEFAULT NULL,
            `tomador_nome` varchar(255) DEFAULT NULL,
            `tomador_email` varchar(255) DEFAULT NULL,
            `tomador_fone` varchar(20) DEFAULT NULL,
            `tomador_cep` varchar(8) DEFAULT NULL,
            `tomador_logradouro` varchar(255) DEFAULT NULL,
            `tomador_numero` varchar(20) DEFAULT NULL,
            `tomador_complemento` varchar(80) DEFAULT NULL,
            `tomador_bairro` varchar(80) DEFAULT NULL,
            `tomador_cod_municipio` varchar(7) DEFAULT NULL,
            `c_trib_nac` varchar(6) NOT NULL,
            `descricao` text NOT NULL,
            `valor` decimal(12,2) NOT NULL,
            `chave_acesso` varchar(50) DEFAULT NULL,
            `numero_nfse` bigint unsigned DEFAULT NULL,
            `dh_emissao` datetime DEFAULT NULL,
            `xml_dps` longtext DEFAULT NULL,
            `xml_nfse` longtext DEFAULT NULL,
            `retorno` text DEFAULT NULL,
            `cancel_motivo` varchar(255) DEFAULT NULL,
            `cancelada_em` datetime DEFAULT NULL,
            `user_id` int unsigned DEFAULT NULL,
            `created_at` timestamp NULL DEFAULT NULL,
            `updated_at` timestamp NULL DEFAULT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `nf_notas_chave_acesso_unique` (`chave_acesso`),
            UNIQUE KEY `nf_notas_ambiente_serie_n_dps_unique` (`ambiente`,`serie`,`n_dps`),
            KEY `nf_notas_status_index` (`status`),
            KEY `nf_notas_tomador_pessoa_id_index` (`tomador_pessoa_id`),
            KEY `nf_notas_pedido_id_index` (`pedido_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // Último NSU lido do ADN: a importação continua de onde parou
        if (!columnExists('nf_config', 'ultimo_nsu')) {
            $this->pdo->exec('ALTER TABLE nf_config ADD COLUMN ultimo_nsu bigint unsigned NOT NULL DEFAULT 0');
        }

        if (!(int) $this->pdo->query('SELECT COUNT(*) FROM nf_config')->fetchColumn()) {
            // Dados do prestador conforme a NFS-e nº 49 (02/10/2026).
            $this->pdo->prepare("INSERT INTO nf_config (cnpj, razao_social, inscricao_municipal, cep, logradouro, numero, bairro, fone, email, p_trib_fed, p_trib_mun, created_at, updated_at)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,NOW(),NOW())")->execute([
                '44450776000189',
                'INSTITUTO CESAR ANTONIO GRISA DE PARAPSICOLOGIA EM TREINAMENTO E DESENVOLVIMENTO PROFISSIONAL LTDA',
                '5985390', '88015400', 'RUA VITOR KONDER', '125', 'CENTRO', '4899601200', 'METODOGRISA@GMAIL.COM', 13.45, 2.78,
            ]);
        }
    }

    // ------------------------------------------------------------------ configuração e certificado

    public function config(): array
    {
        $cfg = $this->pdo->query('SELECT * FROM nf_config ORDER BY id LIMIT 1')->fetch(PDO::FETCH_ASSOC);
        if (!$cfg) {
            throw new RuntimeException('Configuração fiscal não instalada.');
        }

        return $cfg;
    }

    public function salvarConfig(array $d): void
    {
        $cols = ['cnpj', 'razao_social', 'inscricao_municipal', 'cod_municipio', 'municipio', 'uf', 'cep', 'logradouro', 'numero', 'complemento', 'bairro', 'fone', 'email', 'op_simp_nac', 'reg_ap_trib_sn', 'reg_esp_trib', 'serie', 'proximo_numero', 'ambiente', 'c_trib_nac', 'descricao_padrao', 'p_trib_fed', 'p_trib_est', 'p_trib_mun'];
        $set = implode(', ', array_map(fn ($c) => "`$c` = ?", $cols));
        $vals = array_map(fn ($c) => $d[$c] ?? null, $cols);
        $vals[] = (int) $this->config()['id'];
        $this->pdo->prepare("UPDATE nf_config SET $set, updated_at = NOW() WHERE id = ?")->execute($vals);
    }

    public function salvarCertificado(string $pfx, string $senha): NfCertificado
    {
        $c = NfCertificado::ler($pfx, $senha);
        $this->pdo->prepare('UPDATE nf_config SET certificado = ?, certificado_senha = ?, certificado_validade = ?, certificado_titular = ?, updated_at = NOW() WHERE id = ?')
            ->execute([self::cifrar(base64_encode($pfx)), self::cifrar($senha), $c->validade, mb_substr($c->titular, 0, 255), (int) $this->config()['id']]);

        return $c;
    }

    /** O certificado gravado pode ser lido com a chave atual? (false = precisa reenviar). */
    public function certificadoLegivel(array $cfg): bool
    {
        if (empty($cfg['certificado'])) {
            return false;
        }
        try {
            self::decifrar($cfg['certificado']);

            return true;
        } catch (Throwable) {
            return false;
        }
    }

    public function certificado(array $cfg): NfCertificado
    {
        if (empty($cfg['certificado'])) {
            throw new RuntimeException('Envie o certificado digital A1 (.pfx) na Configuração fiscal antes de emitir.');
        }
        try {
            $pfx = base64_decode(self::decifrar($cfg['certificado']));
            $senha = self::decifrar($cfg['certificado_senha']);
        } catch (Throwable) {
            throw new RuntimeException('Não foi possível ler o certificado gravado (ele foi enviado pelo sistema antigo). Reenvie o arquivo .pfx na Configuração fiscal.');
        }

        return NfCertificado::ler($pfx, $senha);
    }

    /** Chave AES-256 guardada fora da área pública (storage/ é bloqueada pelo .htaccess). */
    private static function chave(): string
    {
        $dir = dirname(__DIR__, 4) . '/storage';
        $arq = $dir . '/fiscal.key';
        if (!is_file($arq)) {
            if (!is_dir($dir)) {
                @mkdir($dir, 0750, true);
            }
            if (@file_put_contents($arq, base64_encode(random_bytes(32)), LOCK_EX) === false) {
                throw new RuntimeException('Não foi possível criar a chave de criptografia em storage/.');
            }
            @chmod($arq, 0600);
        }
        $k = base64_decode(trim((string) file_get_contents($arq)), true);
        if ($k === false || strlen($k) !== 32) {
            throw new RuntimeException('Chave de criptografia fiscal inválida.');
        }

        return $k;
    }

    private static function cifrar(string $texto): string
    {
        $iv = random_bytes(12);
        $tag = '';
        $c = openssl_encrypt($texto, 'aes-256-gcm', self::chave(), OPENSSL_RAW_DATA, $iv, $tag);

        return 'v1:' . base64_encode($iv . $tag . $c);
    }

    private static function decifrar(?string $valor): string
    {
        if (!$valor || !str_starts_with($valor, 'v1:')) {
            throw new RuntimeException('Formato de criptografia desconhecido.');
        }
        $bin = base64_decode(substr($valor, 3), true);
        $txt = $bin === false ? false : openssl_decrypt(substr($bin, 28), 'aes-256-gcm', self::chave(), OPENSSL_RAW_DATA, substr($bin, 0, 12), substr($bin, 12, 16));
        if ($txt === false) {
            throw new RuntimeException('Falha ao decifrar.');
        }

        return $txt;
    }

    // ------------------------------------------------------------------ utilidades

    /** Valida CPF (11) ou CNPJ (14). */
    public static function documentoValido(string $d): bool
    {
        if (strlen($d) === 11 && !preg_match('/^(\d)\1+$/', $d)) {
            for ($t = 9; $t < 11; $t++) {
                for ($s = 0, $c = 0; $c < $t; $c++) {
                    $s += $d[$c] * (($t + 1) - $c);
                }
                if ((int) $d[$c] !== ((10 * $s) % 11) % 10) {
                    return false;
                }
            }

            return true;
        }
        if (strlen($d) === 14 && !preg_match('/^(\d)\1+$/', $d)) {
            foreach ([[5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2], [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2]] as $i => $pesos) {
                $s = 0;
                foreach ($pesos as $k => $p) {
                    $s += $d[$k] * $p;
                }
                $r = $s % 11;
                if ((int) $d[12 + $i] !== ($r < 2 ? 0 : 11 - $r)) {
                    return false;
                }
            }

            return true;
        }

        return false;
    }

    public function nota(int $id): ?array
    {
        $st = $this->pdo->prepare('SELECT * FROM nf_notas WHERE id = ?');
        $st->execute([$id]);

        return $st->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    private function atualizar(int $id, array $dados): void
    {
        $dados['updated_at'] = date('Y-m-d H:i:s');
        $set = implode(', ', array_map(fn ($c) => "`$c` = ?", array_keys($dados)));
        $vals = array_values($dados);
        $vals[] = $id;
        $this->pdo->prepare("UPDATE nf_notas SET $set WHERE id = ?")->execute($vals);
    }

    private function inserir(string $tabela, array $dados): int
    {
        $cols = implode(', ', array_map(fn ($c) => "`$c`", array_keys($dados)));
        $ph = implode(', ', array_fill(0, count($dados), '?'));
        $this->pdo->prepare("INSERT INTO `$tabela` ($cols) VALUES ($ph)")->execute(array_values($dados));

        return (int) $this->pdo->lastInsertId();
    }

    private static function agora(): DateTimeImmutable
    {
        return new DateTimeImmutable('now', new DateTimeZone('America/Sao_Paulo'));
    }

    // ------------------------------------------------------------------ emissão, consulta e cancelamento

    /** Cria a DPS, assina, envia ao Sefin Nacional e registra o resultado. Retorna a nota gravada. */
    public function emitir(array $d, ?int $userId): array
    {
        $cfg = $this->config();
        $cert = $this->certificado($cfg);
        $agora = self::agora();

        $this->pdo->beginTransaction();
        try {
            $st = $this->pdo->prepare('SELECT * FROM nf_config WHERE id = ? FOR UPDATE');
            $st->execute([(int) $cfg['id']]);
            $c = $st->fetch(PDO::FETCH_ASSOC);
            // A API só aceita séries 1–49999 (70000 é do Emissor Web do portal, erro E0010): corrige sozinho
            if ((int) $c['serie'] < 1 || (int) $c['serie'] > 49999) {
                $st = $this->pdo->prepare("SELECT COALESCE(MAX(n_dps),0) FROM nf_notas WHERE ambiente = ? AND serie = '00001'");
                $st->execute([(int) $c['ambiente']]);
                $c['serie'] = '00001';
                $c['proximo_numero'] = (int) $st->fetchColumn() + 1;
            }
            $n = (int) $c['proximo_numero'];
            $d += ['serie' => $c['serie'], 'n_dps' => $n, 'ambiente' => (int) $c['ambiente']];
            [$xml, $idDps] = (new NfDpsBuilder())->build($c, $d, $agora);
            $this->pdo->prepare('UPDATE nf_config SET serie = ?, proximo_numero = ? WHERE id = ?')->execute([$c['serie'], $n + 1, (int) $c['id']]);

            $campos = ['serie', 'n_dps', 'ambiente', 'competencia', 'tomador_pessoa_id', 'pedido_id', 'tomador_doc', 'tomador_nome', 'tomador_email', 'tomador_fone', 'tomador_cep', 'tomador_logradouro', 'tomador_numero', 'tomador_complemento', 'tomador_bairro', 'tomador_cod_municipio', 'c_trib_nac', 'descricao', 'valor'];
            $linha = [];
            foreach ($campos as $k) {
                $v = $d[$k] ?? null;
                $linha[$k] = ($v === '' ? null : $v);
            }
            $id = $this->inserir('nf_notas', $linha + [
                'id_dps' => $idDps, 'status' => 'pendente', 'xml_dps' => $xml, 'user_id' => $userId,
                'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s'),
            ]);
            $this->pdo->commit();
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }

        $nota = $this->nota($id);
        $assinado = NfXmlSigner::assinar($nota['xml_dps'], 'infDPS', $cert);
        $this->atualizar($id, ['xml_dps' => $assinado]);

        try {
            $r = (new NfseClient($cert, (int) $nota['ambiente']))->emitir($assinado);
        } catch (Throwable $e) {
            // sem resposta: a nota pode ter sido gerada; "Reconsultar" recupera pelo Id da DPS
            $this->atualizar($id, ['retorno' => 'Sem resposta do Sefin Nacional: ' . $e->getMessage()]);

            return $this->nota($id);
        }

        return $this->registrar($id, $r);
    }

    /** Reconsulta nota pendente (pelo Id da DPS) ou atualiza uma já emitida (pela chave). */
    public function reconsultar(int $id): array
    {
        $nota = $this->nota($id) ?? throw new RuntimeException('Nota não encontrada.');
        $cli = new NfseClient($this->certificado($this->config()), (int) $nota['ambiente']);
        $chave = $nota['chave_acesso'] ?: ($nota['id_dps'] ? $cli->chavePorDps($nota['id_dps']) : null);
        if (!$chave) {
            $this->atualizar($id, [
                'retorno' => 'A DPS não consta no Sefin Nacional (não foi processada).',
                'status' => $nota['status'] === 'pendente' ? 'rejeitada' : $nota['status'],
            ]);

            return $this->nota($id);
        }
        $r = $cli->consultar($chave);
        $r['chave'] ??= $chave;

        return $this->registrar($id, $r);
    }

    public function cancelar(int $id, string $codigo, string $motivo): array
    {
        $nota = $this->nota($id);
        if (!$nota || $nota['status'] !== 'emitida') {
            throw new RuntimeException('Somente notas emitidas podem ser canceladas.');
        }
        $cfg = $this->config();
        $cert = $this->certificado($cfg);
        $cfg['ambiente'] = $nota['ambiente'];
        $xml = NfXmlSigner::assinar((new NfDpsBuilder())->cancelamento($cfg, $nota['chave_acesso'], $codigo, $motivo, self::agora()), 'infPedReg', $cert);
        $r = (new NfseClient($cert, (int) $nota['ambiente']))->cancelar($nota['chave_acesso'], $xml);
        if (!$r['ok']) {
            throw new RuntimeException('O Sefin Nacional recusou o cancelamento: ' . implode(' | ', $r['mensagens']));
        }
        $this->atualizar($id, [
            'status' => 'cancelada', 'cancel_motivo' => mb_substr($motivo, 0, 255), 'cancelada_em' => date('Y-m-d H:i:s'),
            'retorno' => implode(' | ', $r['mensagens']) ?: 'Cancelamento registrado.',
        ]);

        return $this->nota($id);
    }

    /** DANFSe oficial do ADN (guardado em storage) ou null. */
    public function danfseOficial(array $nota): ?string
    {
        if (empty($nota['chave_acesso']) || !preg_match('/^\d{50}$/', $nota['chave_acesso'])) {
            return null;
        }
        $arq = dirname(__DIR__, 4) . "/storage/fiscal/{$nota['chave_acesso']}.pdf";
        if (is_file($arq)) {
            return file_get_contents($arq);
        }
        try {
            $pdf = (new NfseClient($this->certificado($this->config()), (int) $nota['ambiente']))->danfse($nota['chave_acesso']);
        } catch (Throwable) {
            return null;
        }
        if ($pdf) {
            @mkdir(dirname($arq), 0750, true);
            @file_put_contents($arq, $pdf);
        }

        return $pdf;
    }

    private function registrar(int $id, array $r): array
    {
        $upd = ['retorno' => implode(' | ', $r['mensagens']) ?: null];
        if ($r['ok'] && ($r['chave'] || $r['xml'])) {
            $dados = self::lerNfse((string) $r['xml']);
            $upd += [
                'status' => 'emitida', 'chave_acesso' => $r['chave'] ?: $dados['chave'], 'xml_nfse' => $r['xml'],
                'numero_nfse' => $dados['numero'], 'dh_emissao' => $dados['dh'] ?? date('Y-m-d H:i:s'),
            ];
        } elseif (!$r['ok']) {
            $atual = $this->nota($id);
            $upd['status'] = ($atual['status'] ?? '') === 'emitida' ? 'emitida' : 'rejeitada';
            $upd['retorno'] = $upd['retorno'] ?: 'HTTP ' . $r['http'];
        }
        $this->atualizar($id, $upd);

        return $this->nota($id);
    }

    /** Extrai número, chave e data/hora de processamento do XML da NFS-e. */
    public static function lerNfse(string $xml): array
    {
        $out = ['numero' => null, 'chave' => null, 'dh' => null];
        if ($xml === '') {
            return $out;
        }
        $doc = new DOMDocument();
        if (!@$doc->loadXML($xml)) {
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

    // ------------------------------------------------------------------ importação do portal nacional

    /**
     * Importa do ADN as NFS-e já emitidas (e marca as canceladas), cadastrando em 101_pessoas os tomadores novos.
     * Continua do último NSU gravado; se a conexão cair no meio, o que já veio fica salvo e "erro" explica o motivo.
     */
    public function importar(int $ambiente, ?int $userId, bool $doInicio = false): array
    {
        $cfg = $this->config();
        $cli = new NfseClient($this->certificado($cfg), $ambiente);
        $res = ['notas' => 0, 'atualizadas' => 0, 'canceladas' => 0, 'pessoas' => 0, 'paginas' => 0, 'erro' => null];
        $nsu = $doInicio ? 0 : (int) ($cfg['ultimo_nsu'] ?? 0);
        $salvarNsu = $this->pdo->prepare('UPDATE nf_config SET ultimo_nsu = ? WHERE id = ?');
        for ($pag = 0; $pag < 500; $pag++) {
            try {
                $r = $cli->distribuicao($nsu, $cfg['cnpj']);
                if (!$r['ok']) {
                    throw new RuntimeException('O ADN recusou a consulta: ' . implode(' | ', $r['mensagens']));
                }
            } catch (Throwable $e) {
                if ($res['paginas'] === 0) {
                    throw $e;
                }
                $res['erro'] = $e->getMessage();
                break;
            }
            if (!$r['docs']) {
                break;
            }
            $antes = $nsu;
            foreach ($r['docs'] as $d) {
                $nsu = max($nsu, $d['nsu']);
                if (!$d['xml']) {
                    continue;
                }
                if (str_contains($d['tipo'], 'EVENTO')) {
                    $res['canceladas'] += $this->importarEvento($d['xml'], $d['chave']);
                } elseif (str_contains($d['tipo'], 'NFSE')) {
                    $this->importarNota($d['xml'], $d['chave'], $ambiente, $cfg, $userId, $res);
                }
            }
            $res['paginas']++;
            $salvarNsu->execute([$nsu, (int) $cfg['id']]);
            if ($nsu === $antes) {
                break;
            }
            usleep(400000); // pausa curta entre páginas para não ser barrado pela Receita
        }

        return $res;
    }

    private function importarEvento(string $xml, ?string $chave): int
    {
        $doc = new DOMDocument();
        if (!@$doc->loadXML($xml)) {
            return 0;
        }
        $x = new DOMXPath($doc);
        $v = fn (string $tag) => trim((string) $x->evaluate("string(//*[local-name()='$tag'])"));
        $chave = $v('chNFSe') ?: $chave;
        if (!$chave || !str_contains($xml, 'e101101')) {
            return 0;
        }
        $st = $this->pdo->prepare("UPDATE nf_notas SET status = 'cancelada', cancel_motivo = ?, cancelada_em = NOW(), updated_at = NOW() WHERE chave_acesso = ? AND status <> 'cancelada'");
        $st->execute([mb_substr($v('xMotivo') ?: 'Cancelada no portal nacional', 0, 255), $chave]);

        return $st->rowCount();
    }

    private function importarNota(string $xml, ?string $chaveDoc, int $ambiente, array $cfg, ?int $userId, array &$res): void
    {
        $doc = new DOMDocument();
        if (!@$doc->loadXML($xml)) {
            return;
        }
        $x = new DOMXPath($doc);
        $v = fn (string $tag) => trim((string) $x->evaluate("string(//*[local-name()='$tag'])"));
        $dados = self::lerNfse($xml);
        $chave = $dados['chave'] ?: $chaveDoc;
        // só notas em que a empresa é a prestadora
        $prest = preg_replace('/\D/', '', (string) $x->evaluate("string(//*[local-name()='emit']/*[local-name()='CNPJ'])"));
        if (!$chave || ($prest !== '' && $prest !== $cfg['cnpj'])) {
            return;
        }
        $toma = fn (string $tag) => trim((string) $x->evaluate("string(//*[local-name()='toma']//*[local-name()='$tag'])"));
        $docT = preg_replace('/\D/', '', $toma('CNPJ') ?: $toma('CPF'));
        $nome = $toma('xNome');
        $comp = $v('dCompet');
        $nil = fn ($s) => ($s === '' || $s === null) ? null : $s;
        $nota = [
            'ambiente' => (int) ($v('tpAmb') ?: $ambiente),
            'serie' => str_pad($v('serie') ?: '1', 5, '0', STR_PAD_LEFT),
            'n_dps' => (int) $v('nDPS'),
            'id_dps' => $nil((string) $x->evaluate("string(//*[local-name()='infDPS']/@Id)")),
            'status' => 'emitida',
            'competencia' => $comp !== '' ? substr($comp, 0, 10) : substr((string) ($dados['dh'] ?? date('Y-m-d')), 0, 10),
            'tomador_doc' => $nil($docT),
            'tomador_nome' => $nome ? mb_substr($nome, 0, 255) : null,
            'tomador_email' => $nil($toma('email')),
            'tomador_fone' => $nil(substr(preg_replace('/\D/', '', $toma('fone')), 0, 20)),
            'tomador_cep' => $nil(substr(preg_replace('/\D/', '', $toma('CEP')), 0, 8)),
            'tomador_logradouro' => $nil($toma('xLgr')),
            'tomador_numero' => $nil(mb_substr($toma('nro'), 0, 20)),
            'tomador_complemento' => $nil(mb_substr($toma('xCpl'), 0, 80)),
            'tomador_bairro' => $nil(mb_substr($toma('xBairro'), 0, 80)),
            'tomador_cod_municipio' => preg_match('/^\d{7}$/', $toma('cMun')) ? $toma('cMun') : null,
            'c_trib_nac' => $v('cTribNac') ?: $cfg['c_trib_nac'],
            'descricao' => $v('xDescServ') ?: 'Serviço',
            'valor' => (float) $v('vServ'),
            'chave_acesso' => $chave,
            'numero_nfse' => $dados['numero'],
            'dh_emissao' => $dados['dh'],
            'xml_nfse' => $xml,
            'retorno' => 'Importada do portal nacional (ADN).',
            'updated_at' => date('Y-m-d H:i:s'),
        ];
        if ($docT !== '' && $nome) {
            $nota['tomador_pessoa_id'] = $this->pessoaDoTomador($docT, $nota, $res);
        }
        $st = $this->pdo->prepare('SELECT * FROM nf_notas WHERE chave_acesso = ? LIMIT 1');
        $st->execute([$chave]);
        $existente = $st->fetch(PDO::FETCH_ASSOC);
        if (!$existente) {
            $st = $this->pdo->prepare('SELECT * FROM nf_notas WHERE ambiente = ? AND serie = ? AND n_dps = ? LIMIT 1');
            $st->execute([$nota['ambiente'], $nota['serie'], $nota['n_dps']]);
            $existente = $st->fetch(PDO::FETCH_ASSOC);
        }
        if ($existente) {
            // nota já gravada: só completa o que faltar, preservando o que existe
            $upd = [
                'status' => $existente['status'] === 'cancelada' ? 'cancelada' : 'emitida', 'chave_acesso' => $chave,
                'numero_nfse' => $nota['numero_nfse'], 'dh_emissao' => $nota['dh_emissao'], 'xml_nfse' => $xml,
            ];
            if (!$existente['tomador_pessoa_id'] && !empty($nota['tomador_pessoa_id'])) {
                $upd['tomador_pessoa_id'] = $nota['tomador_pessoa_id'];
            }
            $this->atualizar((int) $existente['id'], $upd);
            $res['atualizadas']++;

            return;
        }
        $this->inserir('nf_notas', $nota + ['user_id' => $userId, 'created_at' => date('Y-m-d H:i:s')]);
        $res['notas']++;
    }

    /** Id da pessoa com este CPF/CNPJ; se não existir, cadastra com os dados da nota. */
    private function pessoaDoTomador(string $doc, array $nota, array &$res): int
    {
        $st = $this->pdo->prepare("SELECT id FROM `101_pessoas` WHERE REPLACE(REPLACE(REPLACE(REPLACE(TRIM(cpf_cnpj),'.',''),'-',''),'/',''),' ','') = ? LIMIT 1");
        $st->execute([$doc]);
        if ($id = $st->fetchColumn()) {
            return (int) $id;
        }
        $c = fn (?string $s, int $n = 50) => $s === null || $s === '' ? null : mb_substr($s, 0, $n);
        $juridica = strlen($doc) === 14;
        $dados = [
            'nome' => mb_substr($nota['tomador_nome'], 0, 50), 'razao_social' => $juridica ? $c($nota['tomador_nome']) : null, 'cpf_cnpj' => $doc,
            'endereco' => $c($nota['tomador_logradouro']), 'numero' => $c($nota['tomador_numero']), 'complemento' => $c($nota['tomador_complemento']),
            'bairro' => $c($nota['tomador_bairro']), 'cep' => $c($nota['tomador_cep']), 'fone_1' => $c($nota['tomador_fone']), 'email' => $c($nota['tomador_email']),
            'cliente' => 'S', 'eh_usuario' => 0, 'obs' => 'Cadastrado na importação de NFS-e',
            'inclusao' => date('Y-m-d H:i:s'), 'alteracao' => date('Y-m-d H:i:s'),
        ];
        $dados = array_filter($dados, fn ($k) => columnExists('101_pessoas', $k), ARRAY_FILTER_USE_KEY);
        $res['pessoas']++;

        return $this->inserir('101_pessoas', $dados);
    }

    /** Dados do tomador a partir de uma linha de 101_pessoas. */
    public static function tomadorDePessoa(array $p): array
    {
        return [
            'tomador_pessoa_id' => $p['id'], 'tomador_doc' => preg_replace('/\D/', '', (string) ($p['cpf_cnpj'] ?? '')),
            'tomador_nome' => ($p['razao_social'] ?? '') ?: ($p['nome'] ?? ''), 'tomador_email' => $p['email'] ?? '',
            'tomador_fone' => preg_replace('/\D/', '', (string) ($p['fone_1'] ?? '')), 'tomador_cep' => preg_replace('/\D/', '', (string) ($p['cep'] ?? '')),
            'tomador_logradouro' => $p['endereco'] ?? '', 'tomador_numero' => $p['numero'] ?? '', 'tomador_complemento' => $p['complemento'] ?? '', 'tomador_bairro' => $p['bairro'] ?? '',
        ];
    }
}
