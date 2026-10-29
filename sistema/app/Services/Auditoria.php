<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Auditoria
{
    public static function registrar(string $tabela, string $acao, string $descricao): void
    {
        if (! Schema::hasTable('log')) {
            return;
        }
        // a coluna `log.acao` é um enum fixo; ações especiais viram a mais próxima e o detalhe fica na descrição
        $mapa = ['COPIA' => 'INCLUSAO', 'EXCLUSAO_LOTE' => 'EXCLUSAO', 'LOGIN' => 'LOGIN', 'LOGOUT' => 'LOGOUT', 'ACESSO' => 'ACESSO', 'RELATORIO' => 'RELATORIO'];
        $acao = $mapa[$acao] ?? (in_array($acao, ['INCLUSAO', 'ALTERACAO', 'EXCLUSAO'], true) ? $acao : 'ALTERACAO');
        try {
            DB::table('log')->insert([
                'data_hora' => now(), 'usuario_id' => auth()->id(), 'ip' => request()->ip(),
                'tabela_afetada' => $tabela, 'acao' => $acao, 'descricao' => mb_substr($descricao, 0, 1000),
            ]);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
