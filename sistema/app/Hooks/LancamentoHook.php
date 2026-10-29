<?php

namespace App\Hooks;

use Illuminate\Http\Request;

class LancamentoHook
{
    public static function antes(array &$dados, ?int $id, Request $r): void
    {
        if (($dados['status'] ?? '') === 'pago' && empty($dados['data_movimento'])) {
            $dados['data_movimento'] = now()->toDateString();
        }
        if (($dados['status'] ?? '') !== 'pago' && ! $r->filled('data_movimento')) {
            $dados['data_movimento'] = $dados['data_movimento'] ?? null;
        }
        abort_if(isset($dados['valor']) && (float) $dados['valor'] < 0, 422, 'O valor deve ser positivo; use o tipo para indicar receita ou despesa.');
    }

    public static function depois(int $id, array $dados, bool $novo, Request $r): void
    {
    }
}
