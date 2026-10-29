<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Réplica local (SQLite) da estrutura do banco do EAD, gerada de database/data/legado_schema.json.
 * Só atua em SQLite (desenvolvimento/testes); em produção as tabelas já existem no MySQL.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'sqlite') {
            return;
        }
        $schema = json_decode(file_get_contents(database_path('data/legado_schema.json')), true);
        foreach ($schema as $tabela => $colunas) {
            if (Schema::hasTable($tabela)) {
                continue;
            }
            Schema::create($tabela, function (Blueprint $t) use ($colunas) {
                foreach ($colunas as [$nome, $tipo, $nulo, $chave, $extra]) {
                    $auto = str_contains((string) $extra, 'auto_increment');
                    if ($auto) {
                        $t->increments($nome);

                        continue;
                    }
                    $col = match (true) {
                        str_starts_with($tipo, 'tinyint') => $t->tinyInteger($nome),
                        str_starts_with($tipo, 'bigint') => $t->bigInteger($nome),
                        str_starts_with($tipo, 'int') => $t->integer($nome),
                        str_starts_with($tipo, 'decimal') => $t->decimal($nome, 14, 2),
                        str_starts_with($tipo, 'datetime'), str_starts_with($tipo, 'timestamp') => $t->dateTime($nome),
                        $tipo === 'date' => $t->date($nome),
                        $tipo === 'time' => $t->time($nome),
                        str_contains($tipo, 'text'), str_contains($tipo, 'blob') => $t->text($nome),
                        default => $t->string($nome),
                    };
                    $col->nullable();
                }
            });
        }
    }

    public function down(): void
    {
    }
};
