<?php
// app/modules/backup/service.php
// BackupService: gera dump SQL via PDO puro (sem mysqldump/exec), isolado e reutilizável.

require_once __DIR__ . '/repository.php';

class BackupService
{
    const BATCH_ROWS = 500;

    private $dir;
    private $repo;

    public function __construct($dir = null)
    {
        $this->dir = $dir ?: dirname(__DIR__, 2) . '/storage/backups';
        if (!is_dir($this->dir)) {
            @mkdir($this->dir, 0750, true);
        }
        $this->protectDir();
        $this->repo = new BackupRepository($this->dir);
    }

    public function repository()
    {
        return $this->repo;
    }

    /** .htaccess + index.html na pasta de armazenamento. */
    private function protectDir()
    {
        $ht = $this->dir . '/.htaccess';
        if (!is_file($ht)) {
            @file_put_contents($ht, "Require all denied\n<IfModule !mod_authz_core.c>\n    Order allow,deny\n    Deny from all\n</IfModule>\n");
        }
        if (!is_file($this->dir . '/index.html')) {
            @file_put_contents($this->dir . '/index.html', '');
        }
    }

    /**
     * Gera um backup completo. Retorna o registro gravado em backups.json.
     * @param array $dbConfig host,name,user,pass
     */
    public function generate(array $dbConfig, $userName)
    {
        @set_time_limit(0);
        ignore_user_abort(true);

        $lock = fopen($this->dir . '/backup.lock', 'c');
        if ($lock === false || !flock($lock, LOCK_EX | LOCK_NB)) {
            if ($lock) {
                fclose($lock);
            }
            throw new BackupBusyException('Já existe um backup em andamento. Aguarde alguns instantes.');
        }

        $path = null;
        try {
            $pdo = new PDO(
                'mysql:host=' . $dbConfig['host'] . ';dbname=' . $dbConfig['name'] . ';charset=utf8mb4',
                $dbConfig['user'],
                $dbConfig['pass'],
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => true,
                    (defined('Pdo\\Mysql::ATTR_USE_BUFFERED_QUERY') ? constant('Pdo\\Mysql::ATTR_USE_BUFFERED_QUERY') : constant('PDO::MYSQL_ATTR_USE_BUFFERED_QUERY')) => false,
                ]
            );

            $gz = function_exists('gzopen');
            $now = new DateTimeImmutable('now', new DateTimeZone('America/Sao_Paulo'));
            $rand = bin2hex(random_bytes(8));
            $dbSafe = preg_replace('/[^A-Za-z0-9_]/', '', $dbConfig['name']);
            $name = 'backup_' . $dbSafe . '_' . $now->format('Ymd_His') . '_' . $rand . ($gz ? '.sql.gz' : '.sql');
            $path = $this->dir . '/' . $name;

            $h = $gz ? gzopen($path, 'wb6') : fopen($path, 'wb');
            if (!$h) {
                throw new RuntimeException('Não foi possível criar o arquivo de backup.');
            }
            $write = $gz
                ? function ($s) use ($h) { gzwrite($h, $s); }
                : function ($s) use ($h) { fwrite($h, $s); };

            $version = (string) $pdo->query('SELECT VERSION()')->fetchColumn();
            $write("-- Backup do banco `{$dbConfig['name']}`\n-- Gerado em: " . $now->format('c') . "\n-- Versão do servidor: {$version}\n-- Gerado por: BackupService (PDO)\n\n");
            $write("SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\nSET UNIQUE_CHECKS=0;\nSET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n\n");

            $tables = [];
            $views = [];
            foreach ($pdo->query('SHOW FULL TABLES')->fetchAll(PDO::FETCH_NUM) as $r) {
                if (strtoupper($r[1]) === 'VIEW') {
                    $views[] = $r[0];
                } else {
                    $tables[] = $r[0];
                }
            }

            $totalRows = 0;
            foreach ($tables as $t) {
                $totalRows += $this->dumpTable($pdo, $t, $write);
            }
            foreach ($this->sortViews($pdo, $views) as $v) {
                $this->dumpView($pdo, $v, $write);
            }
            $this->dumpTriggers($pdo, $write);
            $this->dumpRoutines($pdo, $write);

            $write("SET FOREIGN_KEY_CHECKS=1;\nSET UNIQUE_CHECKS=1;\n-- Fim do backup\n");
            $gz ? gzclose($h) : fclose($h);
            @chmod($path, 0640);

            $entry = [
                'id' => bin2hex(random_bytes(8)),
                'arquivo' => $name,
                'criado_em' => $now->format('c'),
                'tamanho' => (int) filesize($path),
                'tabelas' => count($tables),
                'linhas' => $totalRows,
                'usuario' => (string) $userName,
                'status' => 'disponivel',
                'baixado_em' => null,
            ];
            $this->repo->add($entry);
            return $entry;
        } catch (Throwable $e) {
            if ($path && is_file($path)) {
                @unlink($path);
            }
            throw $e;
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    private function dumpTable(PDO $pdo, $table, callable $write)
    {
        $q = '`' . str_replace('`', '``', $table) . '`';
        $create = $pdo->query('SHOW CREATE TABLE ' . $q)->fetch(PDO::FETCH_NUM)[1];
        $write("-- ----------------------------\n-- Tabela {$q}\n-- ----------------------------\nDROP TABLE IF EXISTS {$q};\n{$create};\n\n");

        $binCols = [];
        $i = 0;
        foreach ($pdo->query('SHOW COLUMNS FROM ' . $q)->fetchAll() as $c) {
            if (preg_match('/blob|binary|bit/i', $c['Type'])) {
                $binCols[$i] = true;
            }
            $i++;
        }

        $stmt = $pdo->query('SELECT * FROM ' . $q, PDO::FETCH_NUM);
        $count = 0;
        $batch = [];
        $cols = null;
        while (($row = $stmt->fetch(PDO::FETCH_NUM)) !== false) {
            $vals = [];
            foreach ($row as $k => $v) {
                if ($v === null) {
                    $vals[] = 'NULL';
                } elseif (isset($binCols[$k])) {
                    $vals[] = $v === '' ? "''" : '0x' . bin2hex($v);
                } else {
                    $vals[] = $pdo->quote($v);
                }
            }
            $batch[] = '(' . implode(',', $vals) . ')';
            $count++;
            if (count($batch) >= self::BATCH_ROWS) {
                $write("INSERT INTO {$q} VALUES\n" . implode(",\n", $batch) . ";\n");
                $batch = [];
            }
        }
        $stmt->closeCursor();
        if ($batch) {
            $write("INSERT INTO {$q} VALUES\n" . implode(",\n", $batch) . ";\n");
        }
        $write("\n");
        return $count;
    }

    private function stripDefiner($sql)
    {
        return preg_replace('/\sDEFINER\s*=\s*`[^`]*`@`[^`]*`/i', '', (string) $sql);
    }

    /** Ordena views para que dependências (views que usam outras views) sejam criadas antes. */
    private function sortViews(PDO $pdo, array $views)
    {
        $defs = [];
        foreach ($views as $v) {
            try {
                $row = $pdo->query('SHOW CREATE VIEW `' . str_replace('`', '``', $v) . '`')->fetch(PDO::FETCH_NUM);
                $defs[$v] = (string) $row[1];
            } catch (Throwable $e) {
                $defs[$v] = '';
            }
        }
        $sorted = [];
        $visit = function ($v, $stack) use (&$visit, &$sorted, $defs) {
            if (isset($sorted[$v]) || isset($stack[$v])) {
                return;
            }
            $stack[$v] = true;
            foreach ($defs as $other => $_) {
                if ($other !== $v && strpos($defs[$v], '`' . $other . '`') !== false) {
                    $visit($other, $stack);
                }
            }
            $sorted[$v] = true;
        };
        foreach ($views as $v) {
            $visit($v, []);
        }
        return array_keys($sorted);
    }

    private function dumpView(PDO $pdo, $view, callable $write)
    {
        try {
            $q = '`' . str_replace('`', '``', $view) . '`';
            $row = $pdo->query('SHOW CREATE VIEW ' . $q)->fetch(PDO::FETCH_NUM);
            $write("-- View {$q}\nDROP VIEW IF EXISTS {$q};\n" . $this->stripDefiner($row[1]) . ";\n\n");
        } catch (Throwable $e) {
            // sem permissão: ignora silenciosamente
        }
    }

    private function dumpTriggers(PDO $pdo, callable $write)
    {
        try {
            $names = array_column($pdo->query('SHOW TRIGGERS')->fetchAll(), 'Trigger');
            foreach ($names as $n) {
                try {
                    $q = '`' . str_replace('`', '``', $n) . '`';
                    $row = $pdo->query('SHOW CREATE TRIGGER ' . $q)->fetch();
                    $sql = $row['SQL Original Statement'] ?? null;
                    if ($sql) {
                        $write("-- Trigger {$q}\nDROP TRIGGER IF EXISTS {$q};\nDELIMITER ;;\n" . $this->stripDefiner($sql) . ";;\nDELIMITER ;\n\n");
                    }
                } catch (Throwable $e) {
                }
            }
        } catch (Throwable $e) {
        }
    }

    private function dumpRoutines(PDO $pdo, callable $write)
    {
        foreach (['PROCEDURE', 'FUNCTION'] as $type) {
            try {
                $list = $pdo->query("SHOW {$type} STATUS WHERE Db = DATABASE()")->fetchAll();
                foreach ($list as $r) {
                    try {
                        $q = '`' . str_replace('`', '``', $r['Name']) . '`';
                        $row = $pdo->query("SHOW CREATE {$type} {$q}")->fetch();
                        $sql = $row['Create ' . ucfirst(strtolower($type))] ?? null;
                        if ($sql) {
                            $write("-- {$type} {$q}\nDROP {$type} IF EXISTS {$q};\nDELIMITER ;;\n" . $this->stripDefiner($sql) . ";;\nDELIMITER ;\n\n");
                        }
                    } catch (Throwable $e) {
                    }
                }
            } catch (Throwable $e) {
            }
        }
    }

    /** Caminho seguro do arquivo de um registro, ou null se inexistente/fora da pasta. */
    public function resolvePath(array $entry)
    {
        $base = realpath($this->dir);
        $full = realpath($this->dir . '/' . basename((string) ($entry['arquivo'] ?? '')));
        if ($base === false || $full === false || !is_file($full)) {
            return null;
        }
        return strpos($full, $base . DIRECTORY_SEPARATOR) === 0 ? $full : null;
    }

    /** Exclui manualmente um backup disponível. Retorna true se tinha arquivo. */
    public function delete($id)
    {
        $entry = $this->repo->find($id);
        if (!$entry || $entry['status'] !== 'disponivel') {
            return false;
        }
        $p = $this->resolvePath($entry);
        if ($p) {
            @unlink($p);
        }
        $this->repo->update($id, ['status' => 'removido']);
        return true;
    }

    /**
     * Envia o arquivo como attachment, depois apaga do servidor e marca "baixado".
     * Retorna false (sem enviar nada) se não estiver disponível.
     */
    public function streamAndRemove($id)
    {
        ignore_user_abort(true);
        @set_time_limit(0);
        $entry = $this->repo->find($id);
        if (!$entry || $entry['status'] !== 'disponivel') {
            return 'indisponivel';
        }
        $path = $this->resolvePath($entry);
        if (!$path) {
            $this->repo->update($id, ['status' => 'removido']);
            return 'removido';
        }

        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        $size = filesize($path);
        $gz = substr($path, -3) === '.gz';
        header('Content-Type: ' . ($gz ? 'application/gzip' : 'application/sql'));
        header('Content-Disposition: attachment; filename="' . basename($path) . '"');
        header('Content-Length: ' . $size);
        header('Cache-Control: private, no-store');
        header('X-Content-Type-Options: nosniff');

        $fp = fopen($path, 'rb');
        $sent = 0;
        while ($fp && !feof($fp) && !connection_aborted()) {
            $buf = fread($fp, 1048576);
            if ($buf === false) {
                break;
            }
            echo $buf;
            $sent += strlen($buf);
            flush();
        }
        if ($fp) {
            fclose($fp);
        }
        if ($sent >= $size && !connection_aborted()) {
            @unlink($path);
            $this->repo->update($id, [
                'status' => 'baixado',
                'baixado_em' => (new DateTimeImmutable('now', new DateTimeZone('America/Sao_Paulo')))->format('c'),
            ]);
        }
        return 'ok';
    }

    /** Dias desde o último backup (qualquer status); null se nenhum. */
    public function daysSinceLast()
    {
        $all = $this->repo->all();
        if (!$all) {
            return null;
        }
        $tz = new DateTimeZone('America/Sao_Paulo');
        $last = (new DateTimeImmutable($all[0]['criado_em']))->setTimezone($tz)->setTime(0, 0);
        $today = (new DateTimeImmutable('now', $tz))->setTime(0, 0);
        return max(0, (int) $last->diff($today)->format('%r%a'));
    }
}

class BackupBusyException extends RuntimeException
{
}
