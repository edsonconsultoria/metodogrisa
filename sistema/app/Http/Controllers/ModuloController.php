<?php

namespace App\Http\Controllers;

use App\Services\Arquivos;
use App\Services\Auditoria;
use App\Services\Modulos;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** CRUD genérico dirigido por config/modulos.php. */
class ModuloController extends Controller
{
    private function modulo(Request $request, string $slug, bool $escrita = false): array
    {
        $m = Modulos::get($slug);
        abort_unless(Modulos::permitido($request->user(), $m), 403, 'Acesso negado a este módulo.');
        abort_if($escrita && ! empty($m['somente_leitura']), 403, 'Este módulo é somente leitura.');

        return $m;
    }

    private function consulta(Request $request, array $m)
    {
        $q = DB::table($m['tabela']);
        if (($termo = trim((string) $request->query('q'))) !== '') {
            $cols = array_values(array_filter($m['busca'], fn ($c) => Schema::hasColumn($m['tabela'], $c)));
            $q->where(function ($w) use ($cols, $termo, $m) {
                foreach ($cols as $c) {
                    $w->orWhere($c, 'like', '%'.$termo.'%');
                }
                if (ctype_digit($termo)) {
                    $w->orWhere($m['pk'], (int) $termo);
                }
            });
        }
        foreach ($m['filtros'] as $f) {
            $v = $request->query('f_'.$f);
            if ($v === null || $v === '') {
                continue;
            }
            if ($f === 'sem_gravacao') {
                $q->where(fn ($w) => $w->whereNull('link_para_aula')->orWhere('link_para_aula', ''))->where(fn ($w) => $w->whereNull('sem_video')->orWhere('sem_video', '!=', '1'));
            } elseif (isset($m['campos'][$f])) {
                $q->where($f, $v);
            }
        }
        $sort = $request->query('ordenar');
        if ($sort && (isset($m['campos'][$sort]) || $sort === $m['pk'])) {
            $q->orderBy($sort, $request->query('dir') === 'desc' ? 'desc' : 'asc');
        } else {
            $q->orderByRaw($m['ordem']);
        }

        return $q;
    }

    private function filtrosView(array $m): array
    {
        $saida = [];
        foreach ($m['filtros'] as $f) {
            if ($f === 'sem_gravacao') {
                $saida[$f] = ['rotulo' => 'Gravação', 'opcoes' => ['1' => 'Sem gravação ainda']];

                continue;
            }
            $c = $m['campos'][$f] ?? null;
            if (! $c) {
                continue;
            }
            $op = match ($c['tipo']) {
                'rel' => Modulos::opcoes($c['mod']),
                'sel' => $c['opcoes'],
                'bool' => ['1' => 'Sim', '0' => 'Não'],
                default => DB::table($m['tabela'])->whereNotNull($f)->where($f, '!=', '')->distinct()->orderBy($f)->limit(200)->pluck($f, $f)->all(),
            };
            $saida[$f] = ['rotulo' => $c['rotulo'], 'opcoes' => $op];
        }

        return $saida;
    }

    public function index(Request $request, string $slug): View|StreamedResponse
    {
        $m = $this->modulo($request, $slug);
        $q = $this->consulta($request, $m);

        if ($request->boolean('exportar')) {
            return $this->exportar($m, $q);
        }
        $dados = $q->paginate(config('sistema.por_pagina'))->withQueryString();
        $rels = $this->resolver($m, $dados->items(), $m['lista']);

        $agendas = $slug === 'etapas' ? app(\App\Services\Etapas\Cronograma::class)->agendas($dados->pluck($m['pk'])->all()) : [];

        return view('crud.index', ['agendas' => $agendas, 'm' => $m, 'dados' => $dados, 'rels' => $rels, 'filtros' => $this->filtrosView($m)]);
    }

    /** Resolve rótulos de campos relacionais para um conjunto de linhas. */
    private function resolver(array $m, iterable $linhas, array $colunas): array
    {
        $rels = [];
        foreach ($colunas as $col) {
            $c = $m['campos'][$col] ?? null;
            if ($c && $c['tipo'] === 'rel') {
                $rels[$col] = Modulos::rotulos($c['mod'], collect($linhas)->pluck($col)->all());
            }
        }

        return $rels;
    }

    public function valor(array $m, object $linha, string $col, array $rels): string
    {
        return self::formatar($m['campos'][$col] ?? ['tipo' => 'texto'], $linha->$col ?? null, $rels[$col] ?? []);
    }

    public static function formatar(array $c, mixed $v, array $rel = []): string
    {
        if ($v === null || $v === '') {
            return '';
        }

        return match ($c['tipo']) {
            'rel' => $rel[$v] ?? '#'.$v,
            'sel' => $c['opcoes'][$v] ?? (string) $v,
            'bool' => $v ? 'Sim' : 'Não',
            'data' => date('d/m/Y', strtotime((string) $v)),
            'datahora' => date('d/m/Y H:i', strtotime((string) $v)),
            'hora' => substr((string) $v, 0, 5),
            'dec' => number_format((float) $v, 2, ',', '.'),
            'longo', 'html' => mb_strimwidth(trim(preg_replace('/\s+/', ' ', strip_tags((string) $v))), 0, 90, '…'),
            'arquivos' => count(Arquivos::lista($v)).' arquivo(s)',
            'senha' => '••••',
            default => (string) $v,
        };
    }

    private function exportar(array $m, $q): StreamedResponse
    {
        $linhas = $q->limit(50000)->get();
        $rels = $this->resolver($m, $linhas, $m['lista']);

        return response()->streamDownload(function () use ($m, $linhas, $rels) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, array_map(fn ($c) => $m['campos'][$c]['rotulo'] ?? $c, $m['lista']), ';');
            foreach ($linhas as $l) {
                fputcsv($out, array_map(fn ($c) => $this->valor($m, $l, $c, $rels), $m['lista']), ';');
            }
            fclose($out);
        }, $m['slug'].'_'.date('Ymd_His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function show(Request $request, string $slug, int $id): View
    {
        $m = $this->modulo($request, $slug);
        $linha = DB::table($m['tabela'])->where($m['pk'], $id)->first();
        abort_unless($linha, 404);
        $rels = $this->resolver($m, [$linha], array_keys($m['campos']));

        return view('crud.show', ['m' => $m, 'l' => $linha, 'rels' => $rels, 'id' => $id, 'extra' => app(\App\Services\Detalhes::class)->para($m, $linha)]);
    }

    public function create(Request $request, string $slug): View
    {
        $m = $this->modulo($request, $slug, true);
        abort_if(! empty($m['sem_criar']), 403, 'Os registros deste módulo chegam pelo site.');
        $inicial = (object) collect($m['campos'])->map(fn ($c) => $c['tipo'] === 'bool' ? 1 : null)->all();
        // valores iniciais por querystring (ex.: ?turma=3)
        foreach ($request->query() as $k => $v) {
            if (isset($m['campos'][$k])) {
                $inicial->$k = $v;
            }
        }

        return view('crud.form', ['m' => $m, 'l' => $inicial, 'id' => null] + $this->auxiliares($m, $inicial));
    }

    public function edit(Request $request, string $slug, int $id): View
    {
        $m = $this->modulo($request, $slug, true);
        $linha = DB::table($m['tabela'])->where($m['pk'], $id)->first();
        abort_unless($linha, 404);

        // abas como no sistema legado (?tab=dados|turmas|aulas…)
        $abas = \App\Services\Abas::lista($slug, $id, $linha);
        $aba = isset($abas[$request->query('tab')]) ? $request->query('tab') : 'dados';

        return view('crud.form', [
            'm' => $m, 'l' => $linha, 'id' => $id, 'abas' => $abas, 'aba' => $aba,
            'abaDados' => $aba === 'dados' ? \App\Services\Abas::extrasDados($slug, $id) : \App\Services\Abas::dados($slug, $aba, $id, $linha),
        ] + $this->auxiliares($m, $linha));
    }

    private function auxiliares(array $m, object $linha): array
    {
        $opcoes = [];
        $atuais = [];
        foreach ($m['campos'] as $n => $c) {
            if (! empty($c['oculto']) || $c['tipo'] !== 'rel') {
                continue;
            }
            if (! empty(Modulos::get($c['mod'])['grande'])) {
                $atuais[$n] = Modulos::rotulos($c['mod'], [$linha->$n ?? null]);
            } else {
                $opcoes[$n] = Modulos::opcoes($c['mod']);
            }
        }

        return ['opcoes' => $opcoes, 'atuais' => $atuais];
    }

    public function store(Request $request, string $slug): RedirectResponse
    {
        $m = $this->modulo($request, $slug, true);
        abort_if(! empty($m['sem_criar']), 403);

        return $this->gravar($request, $m, null);
    }

    public function update(Request $request, string $slug, int $id): RedirectResponse
    {
        return $this->gravar($request, $this->modulo($request, $slug, true), $id);
    }

    private function gravar(Request $request, array $m, ?int $id): RedirectResponse
    {
        $anterior = $id ? DB::table($m['tabela'])->where($m['pk'], $id)->first() : null;
        abort_if($id && ! $anterior, 404);

        $regras = [];
        foreach ($m['campos'] as $n => $c) {
            if (! empty($c['oculto']) && empty($c['virtual'])) {
                continue;
            }
            $r = [$c['obrigatorio'] && ! in_array($c['tipo'], ['arquivos', 'arquivo', 'imagem_site'], true) ? 'required' : 'nullable'];
            $r = array_merge($r, match ($c['tipo']) {
                'int', 'rel' => ['integer'], 'dec' => ['numeric'], 'data' => ['date'], 'datahora' => ['date'], 'email' => ['email', 'max:255'], 'url' => ['url', 'max:500'],
                'sel' => ['in:'.implode(',', array_keys($c['opcoes']))], 'arquivos' => ['array'], 'arquivo', 'imagem_site' => ['file', 'max:20480'], default => [],
            });
            $regras[$n] = $r;
            if ($c['tipo'] === 'arquivos') {
                $regras[$n.'_novos.*'] = ['file', 'max:20480'];
            }
        }
        // números no formato brasileiro (1.234,56) viram 1234.56 antes de validar
        foreach ($m['campos'] as $n => $c) {
            if ($c['tipo'] === 'dec' && is_string($v = $request->input($n)) && str_contains($v, ',')) {
                $request->merge([$n => str_replace(',', '.', str_replace('.', '', $v))]);
            }
        }
        $request->validate($regras, [], collect($m['campos'])->mapWithKeys(fn ($c) => [$c['nome'] => mb_strtolower($c['rotulo'])])->all());

        $dados = [];
        foreach ($m['campos'] as $n => $c) {
            if ((! empty($c['oculto']) && empty($c['virtual'])) || $c['tipo'] === 'imagem_site') {
                continue;
            }
            $v = $request->input($n);
            switch ($c['tipo']) {
                case 'bool':
                    $dados[$n] = $request->boolean($n) ? 1 : 0;
                    break;
                case 'arquivos':
                    $dados[$n] = $this->arquivosCampo($request, $n, $anterior->$n ?? null);
                    break;
                case 'arquivo':
                    $dados[$n] = $request->hasFile($n) ? Arquivos::salvar($request->file($n))['file'] : ($request->boolean($n.'_remover') ? null : ($anterior->$n ?? null));
                    break;
                case 'datahora':
                    $dados[$n] = $v ? date('Y-m-d H:i:s', strtotime($v)) : null;
                    break;
                case 'senha':
                    $dados[$n] = $v;
                    break;
                default:
                    $dados[$n] = ($v === null || $v === '') ? ($c['nulo'] ? null : ($c['tipo'] === 'int' || $c['tipo'] === 'rel' || $c['tipo'] === 'dec' ? 0 : '')) : $v;
            }
        }
        if ($hook = $m['hook'] ?? null) {
            $hook::antes($dados, $id, $request);
        }
        $agora = now();
        foreach (['updated_at', 'data_alteracao'] as $col) {
            if (Schema::hasColumn($m['tabela'], $col) && empty($m['campos'][$col]['virtual']) && ! array_key_exists($col, $dados)) {
                $dados[$col] = $agora;
            }
        }
        if (! $id) {
            foreach (['created_at', 'data_inclusao'] as $col) {
                if (Schema::hasColumn($m['tabela'], $col) && ! array_key_exists($col, $dados)) {
                    $dados[$col] = $agora;
                }
            }
        }
        $dados = array_intersect_key($dados, array_flip(Schema::getColumnListing($m['tabela'])));

        if ($id) {
            DB::table($m['tabela'])->where($m['pk'], $id)->update($dados);
        } else {
            $id = (int) DB::table($m['tabela'])->insertGetId($dados);
        }
        if ($hook ?? null) {
            $hook::depois($id, $dados, $anterior === null, $request);
        }
        Auditoria::registrar($m['tabela'], $anterior ? 'ALTERACAO' : 'INCLUSAO', ($anterior ? 'Alterou' : 'Incluiu')." registro #{$id} em {$m['titulo']}");

        $volta = $request->input('_voltar');
        $destino = ($volta && str_starts_with($volta, url('/'))) ? $volta : route('modulo.index', $m['slug']);

        return redirect($destino)->with('status', 'Registro salvo com sucesso.');
    }

    private function arquivosCampo(Request $request, string $n, ?string $atual): string
    {
        $itens = Arquivos::lista($atual);
        $remover = (array) $request->input($n.'_remover', []);
        $itens = array_values(array_filter($itens, fn ($i) => ! in_array($i['file'], $remover, true)));
        foreach ((array) $request->file($n.'_novos', []) as $f) {
            if ($f) {
                $itens[] = Arquivos::salvar($f);
            }
        }

        return $itens ? json_encode($itens, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : '';
    }

    public function destroy(Request $request, string $slug, int $id): RedirectResponse
    {
        $m = $this->modulo($request, $slug, true);
        $n = DB::table($m['tabela'])->where($m['pk'], $id)->delete();
        if ($n) {
            Auditoria::registrar($m['tabela'], 'EXCLUSAO', "Excluiu registro #{$id} de {$m['titulo']}");
        }

        return redirect()->route('modulo.index', $slug)->with('status', $n ? 'Registro excluído.' : 'Registro não encontrado.');
    }

    public function lote(Request $request, string $slug): RedirectResponse
    {
        $m = $this->modulo($request, $slug, true);
        $ids = array_filter((array) $request->input('ids'), 'is_numeric');
        abort_if(! $ids, 422, 'Selecione ao menos um registro.');
        $n = 0;
        if ($request->input('acao') === 'excluir') {
            $n = DB::table($m['tabela'])->whereIn($m['pk'], $ids)->delete();
            Auditoria::registrar($m['tabela'], 'EXCLUSAO_LOTE', "Excluiu {$n} registro(s) de {$m['titulo']}: ".implode(',', $ids));
        }

        return back()->with('status', "$n registro(s) excluído(s).");
    }

    public function copiar(Request $request, string $slug, int $id): RedirectResponse
    {
        $m = $this->modulo($request, $slug, true);
        abort_unless(! empty($m['copiavel']), 403);
        $linha = (array) DB::table($m['tabela'])->where($m['pk'], $id)->first();
        abort_unless($linha, 404);
        unset($linha[$m['pk']]);
        foreach (['created_at', 'updated_at'] as $c) {
            if (array_key_exists($c, $linha)) {
                $linha[$c] = now();
            }
        }
        foreach (['login', 'senha_hash', 'slug'] as $c) {
            if (array_key_exists($c, $linha)) {
                $linha[$c] = null;
            }
        }
        if (isset($linha['nome'])) {
            $linha['nome'] .= ' (cópia)';
        }
        $novo = (int) DB::table($m['tabela'])->insertGetId($linha);
        Auditoria::registrar($m['tabela'], 'COPIA', "Copiou registro #{$id} para #{$novo} em {$m['titulo']}");

        return redirect()->route('modulo.edit', [$slug, $novo])->with('status', 'Registro copiado. Ajuste os dados e salve.');
    }

    public function opcoes(Request $request, string $slug): JsonResponse
    {
        $m = Modulos::get($slug);
        abort_unless($request->user(), 403);

        return response()->json(Modulos::busca($slug, trim((string) $request->query('q')), 30));
    }
}
