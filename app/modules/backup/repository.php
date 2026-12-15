<?php
// app/modules/backup/repository.php
// Camada de persistência do registro de backups (backups.json) com flock + escrita atômica.

class BackupRepository
{
    private $dir;
    private $file;
    private $lockFile;

    public function __construct($dir)
    {
        $this->dir = $dir;
        $this->file = $dir . '/backups.json';
        $this->lockFile = $dir . '/backups.json.lock';
    }

    /** Lista todos os registros, mais recente primeiro. */
    public function all()
    {
        $items = $this->mutate(function ($items) {
            return $items;
        });
        usort($items, function ($a, $b) {
            return strcmp((string) ($b['criado_em'] ?? ''), (string) ($a['criado_em'] ?? ''));
        });
        return $items;
    }

    public function find($id)
    {
        foreach ($this->all() as $item) {
            if (($item['id'] ?? '') === $id) {
                return $item;
            }
        }
        return null;
    }

    public function add(array $item)
    {
        $this->mutate(function ($items) use ($item) {
            $items[] = $item;
            return $items;
        }, true);
    }

    /** Altera campos de um registro. Retorna true se encontrou. */
    public function update($id, array $fields)
    {
        $found = false;
        $this->mutate(function ($items) use ($id, $fields, &$found) {
            foreach ($items as &$it) {
                if (($it['id'] ?? '') === $id) {
                    $it = array_merge($it, $fields);
                    $found = true;
                }
            }
            unset($it);
            return $items;
        }, true);
        return $found;
    }

    /**
     * Lê (com lock exclusivo), aplica o callback e, se $write, grava de forma atômica.
     * JSON ausente/corrompido é recriado (o corrompido é preservado como .corrupt-*).
     */
    private function mutate(callable $fn, $write = false)
    {
        if (!is_dir($this->dir)) {
            @mkdir($this->dir, 0750, true);
        }
        $lock = fopen($this->lockFile, 'c');
        if ($lock === false) {
            throw new RuntimeException('Não foi possível abrir o lock do registro de backups.');
        }
        try {
            flock($lock, LOCK_EX);
            $items = [];
            if (is_file($this->file)) {
                $raw = (string) file_get_contents($this->file);
                $data = json_decode($raw, true);
                if (is_array($data)) {
                    $items = array_values(array_filter($data, 'is_array'));
                } elseif (trim($raw) !== '') {
                    @rename($this->file, $this->file . '.corrupt-' . date('Ymd_His'));
                    error_log('[backup] backups.json corrompido; recriado.');
                    $write = true;
                }
            } else {
                $write = true;
            }
            $items = $fn($items);
            if ($write) {
                $tmp = $this->file . '.tmp' . bin2hex(random_bytes(4));
                $json = json_encode(array_values($items), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                if (file_put_contents($tmp, $json, LOCK_EX) === false || !rename($tmp, $this->file)) {
                    @unlink($tmp);
                    throw new RuntimeException('Falha ao gravar backups.json.');
                }
                @chmod($this->file, 0640);
            }
            return $items;
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }
}
