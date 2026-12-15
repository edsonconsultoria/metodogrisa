<?php
// app/core/services/BuscaGlobalService.php
// Busca um termo em todas as tabelas do sistema que tenham tela de visualização, agrupando por tabela.

class BuscaGlobalService
{
    /** Tabela => módulo cuja tela "view" exibe o registro. */
    private const MODULO_DA_TABELA = [
        '101_pessoas' => 'pessoas',
        '101_interessados' => 'interessados',
        '101_mailling' => 'mailling',
        '101_mailling_envios' => 'mailling_envios',
        '101_mailling_lista' => 'mailling_lista',
        '104_alunos' => 'alunos',
        '104_coordenadores' => 'coordenadores',
        '104_professores' => 'professores',
        '104_disciplinas' => 'disciplinas',
        '104_faculdades' => 'faculdades',
        '104_horario_padrao' => 'horario_padrao',
        '104_etapas' => 'etapas',
        '104_etapas_turmas' => 'etapas_turmas',
        '104_cronograma' => 'etapas_cronogramas',
        '104_turmas' => 'turmas',
        '104_turmas_disciplinas' => 'turmas_disciplinas',
        '104_turmas_notas' => 'turmas_notas',
        '104_matriculas' => 'matriculas',
        '104_documentos_modelos' => 'documentos_modelos',
        '104_documentos_gerados' => 'documentos_gerados',
        '104_provas' => '104_provas',
        '104_provas_alunos' => '104_provas_alunos',
        '104_provas_questoes' => '104_provas_questoes',
        '104_questoes' => '104_questoes',
        '104_questoes_opcoes' => '104_questoes_opcoes',
        'nf_notas' => 'notas_fiscais',
    ];

    /** Prefixos abertos pela visualização genérica (m=<tabela>&a=view). */
    private const PREFIXOS_GENERICOS = ['000_', '101_', '104_', '105_', '106_', '110_', 'fin_'];

    /** Tabelas fora da busca: técnicas, de auditoria ou com dados sensíveis. */
    private const IGNORADAS = ['log', '000_audit', '000_locking', '000_searches', '000_estados', 'nf_config', 'sessions', 'cache', 'jobs', 'migrations', 'password_reset_tokens'];

    /** Colunas nunca pesquisadas nem exibidas. */
    private const COLUNA_SENSIVEL = '/senha|password|passwd|hash|token|secret|segredo|certificado|api_?key|xml|smtp_pass|remember/i';

    /** Colunas preferidas para o título do resultado, em ordem. */
    private const COLUNAS_TITULO = ['nome', 'titulo', 'razao_social', 'tomador_nome', 'descricao', 'assunto', 'name', 'email', 'enunciado', 'texto'];

    private const LABELS = [
        'nf_notas' => 'Notas fiscais (NFS-e)',
        '104_cronograma' => 'Cronogramas / aulas',
        '101_mailling' => 'Mailing',
        '101_mailling_envios' => 'Envios de mailing',
        '101_mailling_lista' => 'Listas de mailing',
    ];

    public function __construct(private PDO $pdo)
    {
    }

    /**
     * @param string|null $soTabela limita a busca a uma tabela (tela "ver mais")
     * @return array<int, array{tabela: string, rotulo: string, total: int, itens: array}>
     */
    public function buscar(string $termo, int $porTabela = 5, ?string $soTabela = null, int $offset = 0): array
    {
        $termo = trim($termo);
        if (mb_strlen($termo) < 2) {
            return [];
        }
        $like = '%' . addcslashes($termo, '%_\\') . '%';
        $numero = ctype_digit($termo) ? (int) $termo : null;
        $grupos = [];

        $tabelas = $this->tabelasPesquisaveis();
        if ($soTabela !== null) {
            $tabelas = isset($tabelas[$soTabela]) ? [$soTabela => $tabelas[$soTabela]] : [];
        }
        $offset = max(0, $offset);
        foreach ($tabelas as $tabela => $meta) {
            $conds = [];
            $params = [];
            foreach ($meta['colunas'] as $c) {
                $conds[] = "`$c` LIKE ?";
                $params[] = $like;
            }
            if ($numero !== null) {
                $conds[] = "`{$meta['pk']}` = ?";
                $params[] = $numero;
            }
            $where = implode(' OR ', $conds);
            $cols = '`' . $meta['pk'] . '`, `' . implode('`, `', $meta['colunas']) . '`';
            try {
                $st = $this->pdo->prepare("SELECT $cols FROM `$tabela` WHERE $where ORDER BY `{$meta['pk']}` DESC LIMIT " . ($porTabela + 1) . ' OFFSET ' . $offset);
                $st->execute($params);
                $linhas = $st->fetchAll(PDO::FETCH_ASSOC);
            } catch (Throwable $e) {
                error_log("[busca global] $tabela: " . $e->getMessage());
                continue;
            }
            if (!$linhas && $offset === 0) {
                continue;
            }
            $total = $offset + count($linhas);
            if (count($linhas) > $porTabela || $offset > 0) {
                $st = $this->pdo->prepare("SELECT COUNT(*) FROM `$tabela` WHERE $where");
                $st->execute($params);
                $total = (int) $st->fetchColumn();
                $linhas = array_slice($linhas, 0, $porTabela);
            }
            $itens = [];
            foreach ($linhas as $l) {
                $itens[] = $this->item($tabela, $meta, $l, $termo);
            }
            $grupos[] = ['tabela' => $tabela, 'rotulo' => $this->rotulo($tabela), 'total' => $total, 'itens' => $itens];
        }

        // Tabelas com mais resultados primeiro; empate pelo nome
        usort($grupos, fn ($a, $b) => [$b['total'], $a['rotulo']] <=> [$a['total'], $b['rotulo']]);

        return $grupos;
    }

    public function rotulo(string $tabela): string
    {
        return self::LABELS[$tabela] ?? (function_exists('get_table_label') ? get_table_label($tabela) : $tabela);
    }

    /** Link da tela de visualização do registro (null se a tabela não tiver uma). */
    public static function urlView(string $tabela, $id): ?string
    {
        $modulo = self::MODULO_DA_TABELA[$tabela] ?? null;
        if ($modulo === null) {
            foreach (self::PREFIXOS_GENERICOS as $p) {
                if (str_starts_with($tabela, $p)) {
                    $modulo = $tabela;
                    break;
                }
            }
        }

        return $modulo === null ? null : BASE_URL . 'index.php?' . http_build_query(['m' => $modulo, 'a' => 'view', 'id' => $id]);
    }

    /** Tabelas com chave primária simples e colunas de texto, que tenham tela de visualização. */
    private function tabelasPesquisaveis(): array
    {
        $st = $this->pdo->query("SELECT TABLE_NAME, COLUMN_NAME, DATA_TYPE, COLUMN_KEY FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() ORDER BY TABLE_NAME, ORDINAL_POSITION");
        $tabelas = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $c) {
            $t = $c['TABLE_NAME'];
            if (in_array($t, self::IGNORADAS, true) || self::urlView($t, 0) === null) {
                continue;
            }
            $tabelas[$t] ??= ['pk' => [], 'colunas' => []];
            if ($c['COLUMN_KEY'] === 'PRI') {
                $tabelas[$t]['pk'][] = $c['COLUMN_NAME'];
            }
            if (in_array(strtolower($c['DATA_TYPE']), ['char', 'varchar', 'text', 'tinytext', 'mediumtext'], true)
                && !preg_match(self::COLUNA_SENSIVEL, $c['COLUMN_NAME'])) {
                $tabelas[$t]['colunas'][] = $c['COLUMN_NAME'];
            }
        }
        $out = [];
        foreach ($tabelas as $t => $m) {
            if (count($m['pk']) === 1 && $m['colunas'] && preg_match('/^[0-9A-Za-z_]+$/', $t)) {
                $out[$t] = ['pk' => $m['pk'][0], 'colunas' => $m['colunas']];
            }
        }

        return $out;
    }

    private function item(string $tabela, array $meta, array $linha, string $termo): array
    {
        $titulo = null;
        foreach (self::COLUNAS_TITULO as $c) {
            if (!empty($linha[$c])) {
                $titulo = (string) $linha[$c];
                break;
            }
        }
        $achados = [];
        foreach ($meta['colunas'] as $c) {
            $v = (string) ($linha[$c] ?? '');
            if ($v !== '' && mb_stripos($v, $termo) !== false) {
                $achados[$c] = self::trecho(strip_tags($v), $termo);
            }
        }
        if ($titulo === null) {
            $titulo = $achados ? reset($achados) : '#' . $linha[$meta['pk']];
        }

        return [
            'id' => $linha[$meta['pk']],
            'titulo' => mb_strimwidth(trim(strip_tags($titulo)), 0, 120, '…'),
            'achados' => $achados,
            'url' => self::urlView($tabela, $linha[$meta['pk']]),
        ];
    }

    /** Trecho de até ~120 caracteres em volta do termo encontrado. */
    private static function trecho(string $texto, string $termo): string
    {
        $texto = trim(preg_replace('/\s+/u', ' ', $texto));
        $pos = mb_stripos($texto, $termo);
        if ($pos === false || mb_strlen($texto) <= 120) {
            return mb_strimwidth($texto, 0, 120, '…');
        }
        $ini = max(0, $pos - 50);

        return ($ini > 0 ? '…' : '') . mb_substr($texto, $ini, 120) . (mb_strlen($texto) > $ini + 120 ? '…' : '');
    }
}
