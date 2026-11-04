<?php

namespace App\Http\Controllers;

use App\Services\Auditoria;
use App\Services\Cronograma\LeitorWord;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** Importa o cronograma em Word da coordenação: cria a etapa, o vínculo com as turmas e todas as aulas. */
class CronogramaImportController extends Controller
{
    private function admin(Request $r): void
    {
        abort_unless($r->user()->ehAdmin(), 403);
    }

    public function form(Request $r): View
    {
        $this->admin($r);

        return view('cronograma.importar');
    }

    public function previa(Request $r): View|RedirectResponse
    {
        $this->admin($r);
        $r->validate(['arquivo' => ['required', 'file', 'max:5120', 'mimes:docx']], [
            'arquivo.required' => 'Selecione o arquivo Word do cronograma.', 'arquivo.mimes' => 'Envie um arquivo Word (.docx).', 'arquivo.max' => 'O arquivo deve ter no máximo 5 MB.',
        ]);
        try {
            $dados = (new LeitorWord)->ler($r->file('arquivo')->getRealPath());
        } catch (\RuntimeException $e) {
            return back()->withErrors(['arquivo' => $e->getMessage()]);
        }

        $turmasDb = DB::table('104_turmas')->orderByDesc('id')->get(['id', 'nome']);
        $profs = DB::table('104_professores')->orderBy('apelido')->get(['id', 'apelido']);

        foreach ($dados['turmas'] as $i => $t) {
            $n = LeitorWord::norm($t['rotulo']);
            $dados['turmas'][$i]['turma_id'] = optional($turmasDb->first(fn ($x) => $n !== '' && str_contains(LeitorWord::norm($x->nome), $n)))->id;
        }
        foreach ($dados['aulas'] as $i => $a) {
            $dados['aulas'][$i]['prof_ids'] = array_map(fn ($nome) => $this->acharProfessor($profs, $nome), $a['profs']);
        }
        $datas = array_values(array_unique(array_column($dados['aulas'], 'data')));
        sort($datas);
        $dados['datas'] = $datas;
        $dados['etapa_nome'] = 'Etapa '.date('m/Y', strtotime($datas[0]));
        $r->session()->put('cron_import', $dados);

        return view('cronograma.previa', ['d' => $dados, 'turmasDb' => $turmasDb, 'profs' => $profs]);
    }

    public function confirmar(Request $r): RedirectResponse
    {
        $this->admin($r);
        $d = $r->session()->get('cron_import');
        if (! $d) {
            return redirect()->route('cronograma.importar')->withErrors(['arquivo' => 'A importação expirou. Envie o arquivo novamente.']);
        }
        $r->validate(['etapa_nome' => ['required', 'string', 'max:50'], 'turma' => ['array'], 'turma.*' => ['nullable', 'integer'], 'encontro' => ['array'], 'encontro.*' => ['nullable', 'string', 'max:50'], 'prof' => ['array'], 'prof.*' => ['array'], 'prof.*.*' => ['nullable', 'integer']]);
        $nome = trim($r->input('etapa_nome'));
        if (DB::table('104_etapas')->where('nome', $nome)->exists()) {
            return back()->withErrors(['etapa_nome' => "Já existe uma etapa chamada \"$nome\". Use outro nome ou edite a etapa existente."]);
        }

        $turmaIds = [];
        foreach ($d['turmas'] as $i => $t) {
            $id = (int) ($r->input("turma.$i") ?: 0);
            if ($id && ! DB::table('104_turmas')->where('id', $id)->exists()) {
                return back()->withErrors(['turma' => 'Turma inválida.']);
            }
            $turmaIds[$i] = $id ?: null;
        }
        if (! array_filter($turmaIds)) {
            return back()->withErrors(['turma' => 'Associe pelo menos uma turma do documento a uma turma cadastrada.']);
        }

        $linhas = [];
        foreach ($d['aulas'] as $k => $a) {
            if (! $turmaIds[$a['turma']]) {
                continue;
            }
            $ids = array_values(array_filter(array_map('intval', (array) $r->input("prof.$k", [])), fn ($v) => $v > 0));
            $ids = array_values(array_unique($ids));
            if (! $ids || DB::table('104_professores')->whereIn('id', $ids)->count() !== count($ids)) {
                return back()->withErrors(['prof' => 'Escolha o professor de todas as aulas destacadas em vermelho.'])->withInput();
            }
            $linhas[$k] = $ids;
        }

        $datas = $d['datas'];
        $n = 0;
        DB::transaction(function () use ($d, $nome, $turmaIds, $linhas, $datas, $r, &$n) {
            $etapaId = DB::table('104_etapas')->insertGetId(['nome' => $nome, 'dia_1' => $datas[0], 'dia_2' => $datas[1] ?? $datas[0]]);
            foreach ($turmaIds as $i => $turma) {
                if (! $turma) {
                    continue;
                }
                // mesmos parâmetros da etapa anterior da turma (links do EAD e do Zoom)
                $ant = DB::table('104_etapas_turmas')->where('turma', $turma)->orderByDesc('id')->first();
                DB::table('104_etapas_turmas')->insert([
                    'etapa' => $etapaId, 'turma' => $turma,
                    'etapa_da_turma' => trim((string) $r->input("encontro.$i")) ?: ($d['turmas'][$i]['encontro'] ?: $nome),
                    'link_ead' => $ant->link_ead ?? null, 'link_zoom_dia_1' => $ant->link_zoom_dia_1 ?? null, 'link_zoom_dia_2' => $ant->link_zoom_dia_2 ?? null,
                ]);
            }
            $coord = [];
            foreach ($d['aulas'] as $k => $a) {
                if (! isset($linhas[$k])) {
                    continue;
                }
                $turma = $turmaIds[$a['turma']];
                $coord[$turma] ??= DB::table('104_cronograma')->where('turma', $turma)->whereNotNull('coordenador')->where('coordenador', '>', 0)->orderByDesc('data')->value('coordenador');
                $p = $linhas[$k];
                DB::table('104_cronograma')->insert([
                    'etapa' => $etapaId, 'turma' => $turma, 'data' => $a['data'], 'inicio' => $a['inicio'].':00', 'termino' => $a['termino'].':00',
                    'aula' => Str::limit($a['tema'], 150, ''), 'professor_1' => $p[0], 'professor_2' => $p[1] ?? null, 'professor_3' => $p[2] ?? null, 'professor_4' => $p[3] ?? null,
                    'coordenador' => $coord[$turma] ?: null, 'sem_video' => '',
                ]);
                $n++;
            }
            Auditoria::registrar('104_cronograma', 'INCLUSAO', "Importou do Word a $nome com $n aula(s) (etapa #$etapaId)");
        });
        $r->session()->forget('cron_import');

        return redirect()->route('modulo.index', 'aulas')->with('status', "$nome criada com $n aula(s). Confira professores, links do Zoom e coordenador.");
    }

    private function acharProfessor($profs, string $nome): ?int
    {
        $n = LeitorWord::norm($nome);
        if ($n === '') {
            return null;
        }
        foreach ([fn ($a) => $a === $n, fn ($a) => str_starts_with($a, $n.' ') || str_starts_with($a, $n), fn ($a) => in_array($n, explode(' ', $a), true)] as $teste) {
            $achados = $profs->filter(fn ($p) => $teste(LeitorWord::norm((string) $p->apelido)));
            if ($achados->count() === 1) {
                return $achados->first()->id;
            }
            if ($achados->count() > 1) {
                return null; // ambíguo: o usuário escolhe
            }
        }

        return null;
    }
}
