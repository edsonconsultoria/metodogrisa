<?php

namespace App\Hooks;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class PessoaHook
{
    public static function antes(array &$dados, ?int $id, Request $r): void
    {
        $senha = trim((string) $r->input('senha'));
        unset($dados['senha']);
        if ($senha !== '') {
            abort_if(mb_strlen($senha) < 6, 422, 'A senha deve ter ao menos 6 caracteres.');
            $dados['senha_hash'] = Hash::make($senha);
        }
        if (! empty($dados['eh_usuario']) && empty($dados['login']) && ! empty($dados['email'])) {
            $dados['login'] = $dados['email'];
        }
        $dados['alteracao'] = now();
        if (! $id) {
            $dados['inclusao'] = now();
        }
    }

    public static function depois(int $id, array $dados, bool $novo, Request $r): void
    {
    }
}
