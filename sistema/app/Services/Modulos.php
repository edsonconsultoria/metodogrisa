<?php

namespace App\Services;

use App\Models\Pessoa;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Lê config/modulos.php e completa cada módulo com as colunas reais da tabela (tipos, obrigatoriedade, relações). */
class Modulos
{
    private static array $cache = [];

    private static ?array $tabelas = null;

    public static function tabelaExiste(string $tabela): bool
    {
        self::$tabelas ??= array_flip(Schema::getTableListing(null, false));

        return isset(self::$tabelas[$tabela]);
    }

    public static function slugs(): array
    {
        return array_keys(config('modulos.modulos'));
    }

    public static function bruto(string $slug): ?array
    {
        return config("modulos.modulos.$slug");
    }

    public static function permitido(Pessoa $u, array $m): bool
    {
        $perfis = $m['perfis'] ?? ['ADMIN', 'SUPERADMIN'];

        return in_array($u->perfil, $perfis, true) || $u->perfil === 'SUPERADMIN';
    }

    /** Módulos visíveis ao usuário, agrupados na ordem do menu. */
    public static function menu(Pessoa $u): array
    {
        $saida = [];
        $ordem = array_flip(config('modulos.ordem_menu', []));
        $modulos = config('modulos.modulos');
        uksort($modulos, fn ($a, $b) => ($ordem[$a] ?? 999) <=> ($ordem[$b] ?? 999));
        foreach (config('modulos.grupos') as $grupo) {
            foreach ($modulos as $slug => $m) {
                if (($m['grupo'] ?? '') === $grupo && self::permitido($u, $m) && self::tabelaExiste($m['tabela'])) {
                    $saida[$grupo][$slug] = $m['titulo'];
                }
            }
        }

        return $saida;
    }

    public static function get(string $slug): array
    {
        if (isset(self::$cache[$slug])) {
            return self::$cache[$slug];
        }
        $m = self::bruto($slug);
        abort_unless($m && self::tabelaExiste($m['tabela']), 404, 'Módulo não encontrado ou ainda não instalado.');
        $m['slug'] = $slug;
        $m['pk'] = $m['pk'] ?? 'id';
        $campos = [];
        $overrides = $m['campos'] ?? [];
        $rotulos = config('modulos.rotulos');
        $fk = $m['rel'] ?? [];
        $fkGlobal = config('modulos.fk');
        foreach (Schema::getColumns($m['tabela']) as $col) {
            $nome = $col['name'];
            if ($nome === $m['pk']) {
                continue;
            }
            $tipo = self::tipo($col);
            $c = [
                'nome' => $nome,
                'rotulo' => $rotulos[$nome] ?? ucfirst(str_replace('_', ' ', $nome)),
                'tipo' => $tipo,
                'obrigatorio' => ! $col['nullable'] && $col['default'] === null && ! $col['auto_increment'] && $tipo !== 'bool',
                'nulo' => (bool) $col['nullable'],
            ];
            $alvo = $fk[$nome] ?? $fkGlobal[$nome] ?? null;
            if ($alvo && $alvo !== $slug && self::bruto($alvo) && in_array($tipo, ['int', 'texto'], true)) {
                $c['tipo'] = 'rel';
                $c['mod'] = $alvo;
            }
            $c = array_merge($c, $overrides[$nome] ?? []);
            if (preg_match("/^enum\((.*)\)$/i", $col['type'], $e)) {
                // enums do MySQL: as opções válidas vêm do próprio banco
                preg_match_all("/'((?:[^']|'')*)'/", $e[1], $vals);
                $c['tipo'] = 'sel';
                $c['opcoes'] = collect($vals[1])->mapWithKeys(fn ($v) => [str_replace("''", "'", $v) => ucfirst(str_replace('_', ' ', $v))])->all();
            }
            if (! empty($c['ocultar'])) {
                $c['oculto'] = true;
            }
            $campos[$nome] = $c;
        }
        foreach ($overrides as $nome => $o) {
            if (! isset($campos[$nome]) && ! empty($o['virtual'])) {
                $campos[$nome] = array_merge(['nome' => $nome, 'rotulo' => ucfirst($nome), 'tipo' => 'texto', 'obrigatorio' => false, 'nulo' => true], $o);
            }
        }
        $m['campos'] = $campos;
        $m['lista'] = $m['lista'] ?? array_slice(array_keys(array_filter($campos, fn ($c) => empty($c['oculto']) && ! in_array($c['tipo'], ['longo', 'html', 'arquivos', 'senha'], true))), 0, 6);
        $m['busca'] = $m['busca'] ?? [];
        $m['filtros'] = $m['filtros'] ?? [];
        $m['ordem'] = $m['ordem'] ?? $m['pk'].' desc';
        $m['rotulo'] = $m['rotulo'] ?? [$m['pk']];

        return self::$cache[$slug] = $m;
    }

    private static function tipo(array $col): string
    {
        $nome = strtolower($col['type_name']);
        $tipo = strtolower($col['type']);

        return match (true) {
            str_starts_with($nome, 'tinyint') => 'bool',
            str_contains($nome, 'int') => 'int',
            str_contains($nome, 'decimal'), str_contains($nome, 'numeric'), str_contains($nome, 'float'), str_contains($nome, 'double') => 'dec',
            str_contains($nome, 'datetime'), str_contains($nome, 'timestamp') => 'datahora',
            $nome === 'date' => 'data',
            $nome === 'time' => 'hora',
            str_contains($nome, 'text'), str_contains($nome, 'blob') => 'longo',
            default => 'texto',
        };
    }

    /** Rótulos legíveis (id => texto) dos registros de um módulo, para listas e selects. */
    public static function rotulos(string $slug, array $ids): array
    {
        $ids = array_values(array_unique(array_filter($ids, fn ($i) => $i !== null && $i !== '')));
        if (! $ids) {
            return [];
        }
        $m = self::get($slug);
        $linhas = DB::table($m['tabela'])->whereIn($m['pk'], $ids)->get();

        return $linhas->mapWithKeys(fn ($l) => [$l->{$m['pk']} => self::rotuloDe($m, $l)])->all();
    }

    public static function rotuloDe(array $m, object $linha): string
    {
        $partes = [];
        foreach ($m['rotulo'] as $c) {
            $v = trim(strip_tags((string) ($linha->$c ?? '')));
            if ($v !== '') {
                $partes[] = preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? date('d/m/Y', strtotime($v)) : $v;
            }
        }
        $t = implode(' · ', $partes) ?: '#'.$linha->{$m['pk']};

        return mb_strlen($t) > 90 ? mb_substr($t, 0, 87).'…' : $t;
    }

    /** Opções de um select (módulos pequenos). */
    public static function opcoes(string $slug): array
    {
        $m = self::get($slug);
        $q = DB::table($m['tabela'])->limit(3000);
        $col = $m['rotulo'][0];
        if (Schema::hasColumn($m['tabela'], $col) && $col !== $m['pk']) {
            $q->orderBy($col);
        } else {
            $q->orderByDesc($m['pk']);
        }

        return $q->get()->mapWithKeys(fn ($l) => [$l->{$m['pk']} => self::rotuloDe($m, $l)])->all();
    }

    public static function busca(string $slug, string $termo, int $limite = 30): array
    {
        $m = self::get($slug);
        $q = DB::table($m['tabela']);
        $cols = array_values(array_filter($m['busca'] ?: $m['rotulo'], fn ($c) => Schema::hasColumn($m['tabela'], $c)));
        $q->where(function ($w) use ($cols, $termo, $m) {
            foreach ($cols as $c) {
                $w->orWhere($c, 'like', '%'.$termo.'%');
            }
            if (ctype_digit($termo)) {
                $w->orWhere($m['pk'], (int) $termo);
            }
        });

        return $q->limit($limite)->get()->map(fn ($l) => ['id' => $l->{$m['pk']}, 'texto' => self::rotuloDe($m, $l)])->all();
    }
}
