<?php

namespace App\Services;

use Carbon\Carbon;
use PDO;
use RuntimeException;

/**
 * Backup lógico do banco MySQL em PDO puro (sem exec/mysqldump) + registro em backups.json.
 * Reutilizável: não depende de HTTP, sessão ou views.
 */
class BackupService
{
    public const TZ = 'America/Sao_Paulo';

    public function __construct(private ?string $dir = null)
    {
        $this->dir = $dir ?? storage_path('backups');
    }

    public function diretorio(): string
    {
        if (! is_dir($this->dir)) {
            @mkdir($this->dir, 0750, true);
        }
        // proteção mesmo se a pasta ficar sob o document root
        $ht = $this->dir.'/.htaccess';
        if (! is_file($ht)) {
            @file_put_contents($ht, "Require all denied\n<IfModule !mod_authz_core.c>\n    Order allow,deny\n    Deny from all\n</IfModule>\n");
        }
        if (! is_file($this->dir.'/index.html')) {
            @file_put_contents($this->dir.'/index.html', '');
        }

        return $this->dir;
    }

    // ───────────────────────── Registro JSON ─────────────────────────

    private function arquivoJson(): string
    {
        return $this->diretorio().'/backups.json';
    }

    /** Lê/modifica/grava o JSON sob flock exclusivo, com escrita atômica. $fn recebe a lista e devolve [lista, retorno]. */
    private function transacao(callable $fn): mixed
    {
        $lock = fopen($this->arquivoJson().'.lock', 'c');
        if (! $lock || ! flock($lock, LOCK_EX)) {
            throw new RuntimeException('Não foi possível travar o registro de backups.');
        }
        try {
            $lista = $this->lerSemLock();
            [$nova, $ret] = $fn($lista);
            if ($nova !== null) {
                $tmp = $this->arquivoJson().'.'.bin2hex(random_bytes(4)).'.tmp';
                if (file_put_contents($tmp, json_encode(array_values($nova), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) === false || ! rename($tmp, $this->arquivoJson())) {
                    @unlink($tmp);
                    throw new RuntimeException('Falha ao gravar backups.json.');
                }
            }

            return $ret;
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    private function lerSemLock(): array
    {
        $f = $this->arquivoJson();
        if (! is_file($f)) {
            return [];
        }
        $dados = json_decode((string) file_get_contents($f), true);
        if (! is_array($dados) || (json_last_error() !== JSON_ERROR_NONE)) {
            // corrompido: preserva uma cópia e recomeça sem quebrar
            @rename($f, $f.'.corrompido-'.date('YmdHis'));
            error_log('[backup] backups.json corrompido; recriado.');

            return [];
        }

        return array_values(array_filter($dados, 'is_array'));
    }

    /** Lista de backups, mais recente primeiro. */
    public function listar(): array
    {
        $lista = $this->transacao(fn ($l) => [null, $l]);
        usort($lista, fn ($a, $b) => strcmp($b['criado_em'] ?? '', $a['criado_em'] ?? ''));

        return $lista;
    }

    public function buscar(string $id): ?array
    {
        foreach ($this->listar() as $b) {
            if (($b['id'] ?? null) === $id) {
                return $b;
            }
        }

        return null;
    }

    /** Dias desde o último backup (qualquer status) ou null se nunca houve. */
    public function diasDesdeUltimo(): ?int
    {
        $lista = $this->listar();
        if (! $lista || empty($lista[0]['criado_em'])) {
            return null;
        }
        $ultimo = Carbon::parse($lista[0]['criado_em'])->setTimezone(self::TZ)->startOfDay();

        return max(0, (int) $ultimo->diffInDays(Carbon::now(self::TZ)->startOfDay()));
    }

    public static function tamanhoLegivel(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2, ',', '.').' MB';
        }

        return number_format(max($bytes, 0) / 1024, 1, ',', '.').' KB';
    }

    // ───────────────────────── Geração ─────────────────────────

    /** Gera o backup e registra no JSON. Lança RuntimeException('ocupado') se já houver outro em andamento. */
    public function gerar(string $usuario): array
    {
        @set_time_limit(0);
        @ignore_user_abort(true);

        $conf = \Illuminate\Support\Facades\DB::connection()->getConfig();
        if (($conf['driver'] ?? '') !== 'mysql') {
            throw new RuntimeException('O backup requer o banco MySQL.');
        }

        $lock = fopen($this->diretorio().'/.backup.lock', 'c');
        if (! $lock || ! flock($lock, LOCK_EX | LOCK_NB)) {
            throw new RuntimeException('ocupado');
        }

        $caminho = null;
        try {
            $banco = (string) $conf['database'];
            $nomeSeguro = preg_replace('/[^A-Za-z0-9_]/', '_', $banco);
            $gz = function_exists('gzopen');
            $nome = sprintf('backup_%s_%s_%s.sql%s', $nomeSeguro, Carbon::now(self::TZ)->format('Ymd_His'), bin2hex(random_bytes(8)), $gz ? '.gz' : '');
            $caminho = $this->dir.'/'.$nome;

            $pdo = $this->conexaoSemBuffer($conf);
            $h = $gz ? gzopen($caminho, 'wb6') : fopen($caminho, 'wb');
            if (! $h) {
                throw new RuntimeException('Não foi possível criar o arquivo de backup.');
            }
            $w = $gz ? 'gzwrite' : 'fwrite';

            [$tabelas, $linhas] = $this->escrever($pdo, $h, $w, $banco);
            $gz ? gzclose($h) : fclose($h);
            @chmod($caminho, 0640);

            $item = [
                'id' => bin2hex(random_bytes(8)),
                'arquivo' => $nome,
                'criado_em' => Carbon::now(self::TZ)->toIso8601String(),
                'tamanho' => (int) filesize($caminho),
                'tabelas' => $tabelas,
                'linhas' => $linhas,
                'usuario' => $usuario,
                'status' => 'disponivel',
                'baixado_em' => null,
            ];
            $this->transacao(function ($l) use ($item) {
                $l[] = $item;

                return [$l, null];
            });

            return $item;
        } catch (\Throwable $e) {
            if ($caminho && is_file($caminho)) {
                @unlink($caminho);
            }
            throw $e;
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    private function conexaoSemBuffer(array $c): PDO
    {
        $dsn = ! empty($c['unix_socket'])
            ? 'mysql:unix_socket='.$c['unix_socket'].';dbname='.$c['database']
            : 'mysql:host='.$c['host'].';port='.($c['port'] ?? 3306).';dbname='.$c['database'];
        $pdo = new PDO($dsn.';charset=utf8mb4', $c['username'], $c['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => true,
            PDO::MYSQL_ATTR_USE_BUFFERED_QUERY => false,
        ]);
        $pdo->exec('SET NAMES utf8mb4');

        return $pdo;
    }

    /** @return array{0:int,1:int} [nº de tabelas, total de linhas] */
    private function escrever(PDO $pdo, $h, string $w, string $banco): array
    {
        $versao = (string) $pdo->query('SELECT VERSION()')->fetchColumn();
        $w($h, "-- Backup Método Grisa\n-- Data: ".Carbon::now(self::TZ)->format('Y-m-d H:i:s')." (".self::TZ.")\n-- Banco: $banco\n-- Servidor MySQL: $versao\n\n");
        $w($h, "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\nSET UNIQUE_CHECKS=0;\nSET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n\n");

        $objetos = $pdo->query('SHOW FULL TABLES')->fetchAll(PDO::FETCH_NUM);
        $tabelas = [];
        $views = [];
        foreach ($objetos as [$nome, $tipo]) {
            if (strcasecmp((string) $tipo, 'VIEW') === 0) {
                $views[] = $nome;
            } else {
                $tabelas[] = $nome;
            }
        }

        $totalLinhas = 0;
        foreach ($tabelas as $t) {
            $q = '`'.str_replace('`', '``', $t).'`';
            $create = array_values($pdo->query("SHOW CREATE TABLE $q")->fetch())[1];
            $w($h, "-- Tabela $q\nDROP TABLE IF EXISTS $q;\n$create;\n\n");
            $totalLinhas += $this->dados($pdo, $h, $w, $t, $q);
        }

        // Views, triggers e rotinas: melhor esforço (ignora sem permissão)
        foreach ($views as $v) {
            $q = '`'.str_replace('`', '``', $v).'`';
            try {
                $c = array_values($pdo->query("SHOW CREATE VIEW $q")->fetch());
                $w($h, "DROP VIEW IF EXISTS $q;\n{$c[1]};\n\n");
            } catch (\Throwable) {
            }
        }
        try {
            foreach ($pdo->query('SHOW TRIGGERS')->fetchAll() as $tr) {
                try {
                    $c = $pdo->query('SHOW CREATE TRIGGER `'.str_replace('`', '``', $tr['Trigger']).'`')->fetch();
                    $sql = $c['SQL Original Statement'] ?? null;
                    if ($sql) {
                        $w($h, 'DROP TRIGGER IF EXISTS `'.str_replace('`', '``', $tr['Trigger'])."`;\nDELIMITER ;;\n$sql;;\nDELIMITER ;\n\n");
                    }
                } catch (\Throwable) {
                }
            }
        } catch (\Throwable) {
        }
        foreach (['PROCEDURE' => 'Create Procedure', 'FUNCTION' => 'Create Function'] as $tipo => $col) {
            try {
                $rs = $pdo->query("SHOW $tipo STATUS WHERE Db = ".$pdo->quote($banco))->fetchAll();
                foreach ($rs as $r) {
                    try {
                        $n = '`'.str_replace('`', '``', $r['Name']).'`';
                        $c = $pdo->query("SHOW CREATE $tipo $n")->fetch();
                        if (! empty($c[$col])) {
                            $w($h, "DROP $tipo IF EXISTS $n;\nDELIMITER ;;\n{$c[$col]};;\nDELIMITER ;\n\n");
                        }
                    } catch (\Throwable) {
                    }
                }
            } catch (\Throwable) {
            }
        }

        $w($h, "SET FOREIGN_KEY_CHECKS=1;\nSET UNIQUE_CHECKS=1;\n-- Fim do backup\n");

        return [count($tabelas), $totalLinhas];
    }

    /** Escreve os INSERTs em lotes de 500 linhas lendo com cursor sem buffer. Retorna o nº de linhas. */
    private function dados(PDO $pdo, $h, string $w, string $tabela, string $q): int
    {
        // colunas binárias saem em hexadecimal (evita problemas de charset)
        $binarias = [];
        foreach ($pdo->query("SHOW COLUMNS FROM $q")->fetchAll() as $col) {
            if (preg_match('/^(tiny|medium|long)?blob|^(var)?binary|^bit/i', $col['Type'])) {
                $binarias[$col['Field']] = true;
            }
        }
        $cols = null;
        $lote = [];
        $n = 0;
        $stmt = $pdo->query("SELECT * FROM $q");
        while (($row = $stmt->fetch()) !== false) {
            if ($cols === null) {
                $cols = '(`'.implode('`,`', array_map(fn ($c) => str_replace('`', '``', $c), array_keys($row))).'`)';
            }
            $vals = [];
            foreach ($row as $k => $v) {
                if ($v === null) {
                    $vals[] = 'NULL';
                } elseif (isset($binarias[$k])) {
                    $vals[] = $v === '' ? "''" : '0x'.bin2hex((string) $v);
                } else {
                    $vals[] = $pdo->quote((string) $v);
                }
            }
            $lote[] = '('.implode(',', $vals).')';
            $n++;
            if (count($lote) >= 500) {
                $w($h, "INSERT INTO $q $cols VALUES\n".implode(",\n", $lote).";\n");
                $lote = [];
            }
        }
        $stmt->closeCursor();
        if ($lote) {
            $w($h, "INSERT INTO $q $cols VALUES\n".implode(",\n", $lote).";\n");
        }
        if ($n) {
            $w($h, "\n");
        }

        return $n;
    }

    // ───────────────────────── Arquivo / download / exclusão ─────────────────────────

    /** Resolve o caminho real do arquivo do registro, sempre dentro da pasta de backups. Null se não existir. */
    public function caminhoDe(array $item): ?string
    {
        $base = realpath($this->diretorio());
        $real = realpath($base.'/'.basename((string) ($item['arquivo'] ?? '')));
        if (! $base || ! $real || ! is_file($real) || ! str_starts_with($real, $base.DIRECTORY_SEPARATOR)) {
            return null;
        }

        return $real;
    }

    /** Marca como "removido" se o arquivo sumiu e o status ainda era "disponivel". */
    public function marcarRemovidoSeAusente(string $id): void
    {
        $this->atualizar($id, function ($b) {
            if ($b['status'] === 'disponivel') {
                $b['status'] = 'removido';
            }

            return $b;
        });
    }

    public function marcarBaixado(string $id): void
    {
        $this->atualizar($id, function ($b) {
            $b['status'] = 'baixado';
            $b['baixado_em'] = Carbon::now(self::TZ)->toIso8601String();

            return $b;
        });
    }

    /** Exclui o arquivo de um backup ainda disponível e marca como removido. */
    public function excluir(string $id): bool
    {
        $item = $this->buscar($id);
        if (! $item || $item['status'] !== 'disponivel') {
            return false;
        }
        $c = $this->caminhoDe($item);
        if ($c) {
            @unlink($c);
        }
        $this->atualizar($id, function ($b) {
            $b['status'] = 'removido';

            return $b;
        });

        return true;
    }

    private function atualizar(string $id, callable $fn): void
    {
        $this->transacao(function ($l) use ($id, $fn) {
            foreach ($l as $i => $b) {
                if (($b['id'] ?? null) === $id) {
                    $l[$i] = $fn($b);
                }
            }

            return [$l, null];
        });
    }
}
