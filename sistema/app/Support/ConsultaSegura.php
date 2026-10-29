<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/** Executa consultas SQL cadastradas por administradores (listas de mailling, variáveis de documentos) apenas se forem SELECT simples. */
class ConsultaSegura
{
    private const PROIBIDAS = '/\b(insert|update|delete|drop|alter|create|truncate|grant|revoke|replace|call|exec|handler|load_file|outfile|dumpfile|sleep|benchmark|into)\b/i';

    public static function valida(string $sql): bool
    {
        $sql = trim(rtrim(trim($sql), ';'));

        return (bool) preg_match('/^select\s/i', $sql) && ! str_contains($sql, ';') && ! preg_match(self::PROIBIDAS, $sql) && ! str_contains($sql, '--') && ! str_contains($sql, '/*');
    }

    public static function executar(string $sql, array $bindings = []): array
    {
        abort_unless(self::valida($sql), 422, 'Consulta inválida: somente SELECT simples é permitido.');
        $sql = rtrim(trim($sql), ';');
        $usa = array_filter($bindings, fn ($v, $k) => str_contains($sql, ':'.$k), ARRAY_FILTER_USE_BOTH);

        return DB::select($sql, $usa);
    }
}
