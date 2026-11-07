<?php

namespace App\Services;

use App\Models\Pessoa;

/** Marca somente a impressão do hash provisório; compartilhada pelos dois portais. */
class SenhaProvisoria
{
    private function arquivo(int $id): string
    {
        $diretorio = config('auth.senhas_provisorias_path');
        if (! $diretorio) {
            $diretorio = is_dir(base_path('sistema/app'))
                ? base_path('sistema/storage/app/private/senhas-provisorias')
                : storage_path('app/private/senhas-provisorias');
        }

        return $diretorio.'/'.$id.'.json';
    }

    public function marcar(int $id, string $hash): void
    {
        $arquivo = $this->arquivo($id);
        $diretorio = dirname($arquivo);
        if (! is_dir($diretorio) && ! mkdir($diretorio, 0700, true) && ! is_dir($diretorio)) {
            throw new \RuntimeException('Não foi possível registrar a senha provisória.');
        }
        $temporario = tempnam($diretorio, '.senha-');
        try {
            if (file_put_contents($temporario, json_encode(['hash' => hash('sha256', $hash)], JSON_THROW_ON_ERROR), LOCK_EX) === false || ! rename($temporario, $arquivo)) {
                throw new \RuntimeException('Não foi possível registrar a senha provisória.');
            }
            chmod($arquivo, 0600);
        } finally {
            if (is_file($temporario)) unlink($temporario);
        }
    }

    public function pendente(Pessoa $pessoa): bool
    {
        $arquivo = $this->arquivo((int) $pessoa->id);
        if (! is_file($arquivo)) return false;
        $registro = json_decode(file_get_contents($arquivo), true);

        return isset($registro['hash']) && hash_equals($registro['hash'], hash('sha256', (string) $pessoa->senha_hash));
    }
}
