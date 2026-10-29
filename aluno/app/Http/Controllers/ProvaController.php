<?php

namespace App\Http\Controllers;

use App\Services\Portal;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ProvaController extends Controller
{
    /** Tolerância (segundos) para o envio automático do cronômetro chegar depois do término. */
    private const TOLERANCIA = 300;

    public function index(Request $request): View
    {
        $u = $request->user();
        if ($u->ehEquipe()) {
            $provas = DB::table('104_provas as p')->join('104_turmas as t', 't.id', '=', 'p.turma')
                ->orderByDesc('p.data')->orderByDesc('p.inicio')
                ->select('p.id as prova_id', 'p.tipo', 'p.data', 'p.inicio', 'p.termino', 't.nome as turma_nome')->get();
            if (! $u->ehAdmin()) {
                $provas = collect();
            }
        } else {
            $provas = DB::table('104_provas_alunos as pa')->join('104_provas as p', 'p.id', '=', 'pa.prova')->join('104_turmas as t', 't.id', '=', 'p.turma')
                ->where('pa.aluno', $u->id)->orderByDesc('p.data')->orderByDesc('p.inicio')
                ->select('pa.id as pa_id', 'pa.concluida', 'pa.nota', 'pa.autorizacao_especial', 'p.id as prova_id', 'p.tipo', 'p.data', 'p.inicio', 'p.termino', 't.nome as turma_nome')->get();
        }
        $agora = time();
        $provas->each(function ($p) use ($agora) {
            [$ini, $fim] = Portal::janelaProva($p);
            $p->aberta = $agora >= $ini && $agora <= $fim;
            $p->futura = $agora < $ini;
        });

        return view('provas.index', ['provas' => $provas, 'simulacao' => $u->ehEquipe()]);
    }

    /** Prova do aluno (ou resultado, se já concluída). */
    public function show(Request $request, int $pa): View|RedirectResponse
    {
        $vinculo = $this->vinculo($request, $pa);
        if ($vinculo->concluida) {
            return $this->resultado($vinculo, $request->user()->id, $pa);
        }
        [$ini, $fim] = Portal::janelaProva($vinculo);
        $agora = time();
        if (($agora < $ini || $agora > $fim) && ! $vinculo->autorizacao_especial) {
            return view('provas.fora', ['prova' => $vinculo]);
        }

        $respostas = DB::table('104_provas_respostas')->where('prova', $vinculo->prova)->where('aluno', $request->user()->id)->pluck('resposta', 'questao')->all();
        $inicioSessao = $request->session()->get('prova_inicio_'.$pa) ?? tap(date('H:i:s'), fn ($h) => $request->session()->put('prova_inicio_'.$pa, $h));

        return view('provas.fazer', [
            'prova' => $vinculo, 'questoes' => $this->questoes($vinculo->prova, $pa), 'respostas' => $respostas,
            'fim' => $agora > $fim ? null : $fim, 'inicioSessao' => $inicioSessao, 'simulacao' => false, 'pa' => $pa,
        ]);
    }

    /** Equipe (admin) pode testar qualquer prova sem gravar nada no banco. */
    public function teste(Request $request, int $prova): View
    {
        abort_unless($request->user()->ehAdmin(), 403, 'Apenas administradores podem testar provas.');
        $p = DB::table('104_provas')->where('id', $prova)->first();
        abort_unless($p, 404);
        if ($request->boolean('reiniciar')) {
            $request->session()->forget(['sim_resp.'.$prova, 'sim_res.'.$prova]);
        }
        if ($res = $request->session()->get('sim_res.'.$prova)) {
            return $this->resultadoSimulado($p, $res);
        }

        return view('provas.fazer', [
            'prova' => $p, 'questoes' => $this->questoes($prova, $prova), 'respostas' => $request->session()->get('sim_resp.'.$prova, []),
            'fim' => null, 'inicioSessao' => date('H:i:s'), 'simulacao' => true, 'pa' => $prova,
        ]);
    }

    public function responder(Request $request): JsonResponse
    {
        $d = $request->validate(['prova_id' => ['required', 'integer'], 'questao_id' => ['required', 'integer'], 'resposta_id' => ['nullable', 'integer']]);
        $u = $request->user();

        if ($u->ehEquipe()) {
            $request->session()->put("sim_resp.{$d['prova_id']}.{$d['questao_id']}", $d['resposta_id'] ?? null);

            return response()->json(['ok' => true, 'simulado' => true]);
        }

        $vinculo = DB::table('104_provas_alunos as pa')->join('104_provas as p', 'p.id', '=', 'pa.prova')
            ->where('pa.prova', $d['prova_id'])->where('pa.aluno', $u->id)->select('pa.*', 'p.data', 'p.inicio', 'p.termino')->first();
        if (! $vinculo || $vinculo->concluida || ! $this->dentroDaJanela($vinculo)) {
            return response()->json(['ok' => false, 'mensagem' => 'Esta prova não está mais aberta para respostas.'], 422);
        }
        $pertence = DB::table('104_provas_questoes')->where('prova', $d['prova_id'])->where('questao', $d['questao_id'])->exists();
        $opcaoValida = empty($d['resposta_id']) || DB::table('104_questoes_opcoes')->where('id', $d['resposta_id'])->where('questao', $d['questao_id'])->exists();
        if (! $pertence || ! $opcaoValida) {
            return response()->json(['ok' => false, 'mensagem' => 'Resposta inválida.'], 422);
        }

        $chave = ['prova' => $d['prova_id'], 'aluno' => $u->id, 'questao' => $d['questao_id']];
        DB::table('104_provas_respostas')->updateOrInsert($chave, ['resposta' => $d['resposta_id'] ?? null]);

        return response()->json(['ok' => true]);
    }

    public function finalizar(Request $request): RedirectResponse
    {
        $u = $request->user();
        $post = $request->input('respostas', []);
        $post = is_array($post) ? $post : [];

        if ($u->ehEquipe()) {
            abort_unless($u->ehAdmin(), 403);
            $provaId = (int) $request->input('prova_id');
            $ids = DB::table('104_provas_questoes')->where('prova', $provaId)->pluck('questao')->all();
            $acertos = 0;
            foreach ($ids as $q) {
                $esc = $post[$q] ?? null;
                if ($esc && DB::table('104_questoes_opcoes')->where('id', $esc)->where('questao', $q)->where('correta', 1)->exists()) {
                    $acertos++;
                }
            }
            $request->session()->put('sim_resp.'.$provaId, $post);
            $request->session()->put('sim_res.'.$provaId, ['acertos' => $acertos, 'total' => count($ids), 'nota' => $this->nota($acertos, count($ids))]);

            return redirect()->route('provas.teste', $provaId);
        }

        $pa = (int) $request->input('pa_id');
        $v = $this->vinculo($request, $pa);
        if ($v->concluida) {
            return redirect()->route('provas.index');
        }
        if (! $this->dentroDaJanela($v)) {
            return redirect()->route('provas.index')->withErrors(['prova' => 'O prazo desta prova já terminou e não foi possível registrar o envio.']);
        }

        $ids = DB::table('104_provas_questoes as pq')->join('104_questoes as q', 'q.id', '=', 'pq.questao')->where('pq.prova', $v->prova)->pluck('pq.questao')->all();
        DB::transaction(function () use ($v, $u, $ids, $post, $pa) {
            // Resposta marcada na hora do envio tem prioridade; senão vale a última salva automaticamente.
            $salvas = DB::table('104_provas_respostas')->where('prova', $v->prova)->where('aluno', $u->id)->pluck('resposta', 'questao')->all();
            DB::table('104_provas_respostas')->where('prova', $v->prova)->where('aluno', $u->id)->delete();
            foreach ($ids as $q) {
                $esc = ($post[$q] ?? '') !== '' ? (int) $post[$q] : ($salvas[$q] ?? null);
                if ($esc && ! DB::table('104_questoes_opcoes')->where('id', $esc)->where('questao', $q)->exists()) {
                    $esc = null;
                }
                DB::table('104_provas_respostas')->insert(['prova' => $v->prova, 'aluno' => $u->id, 'questao' => $q, 'resposta' => $esc]);
            }
            $acertos = DB::table('104_provas_respostas as pr')->join('104_questoes_opcoes as qo', fn ($j) => $j->on('qo.id', '=', 'pr.resposta')->on('qo.questao', '=', 'pr.questao'))
                ->where('pr.prova', $v->prova)->where('pr.aluno', $u->id)->where('qo.correta', 1)->count();
            DB::table('104_provas_alunos')->where('id', $pa)->update(['concluida' => 1, 'nota' => $this->nota($acertos, count($ids))]);
        });
        $request->session()->forget('prova_inicio_'.$pa);

        return redirect()->route('provas.show', $pa)->with('status', 'Prova enviada com sucesso!');
    }

    // ---------------------------------------------------------------------------------------------

    private function vinculo(Request $request, int $pa): object
    {
        $v = DB::table('104_provas_alunos as pa')->join('104_provas as p', 'p.id', '=', 'pa.prova')
            ->where('pa.id', $pa)->where('pa.aluno', $request->user()->id)
            ->select('pa.*', 'p.tipo', 'p.data', 'p.inicio', 'p.termino')->first();
        abort_unless($v, 404, 'Prova não encontrada ou acesso negado.');

        return $v;
    }

    private function dentroDaJanela(object $v): bool
    {
        if (! empty($v->autorizacao_especial)) {
            return true;
        }
        [$ini, $fim] = Portal::janelaProva($v);

        return time() >= $ini && time() <= $fim + self::TOLERANCIA;
    }

    private function nota(int $acertos, int $total): float
    {
        return $total > 0 ? round($acertos * (10 / $total), 2) : 0.0;
    }

    /** Questões e alternativas embaralhadas de forma determinística por tentativa (igual ao portal antigo). */
    private function questoes(int $provaId, int $semente): array
    {
        $qs = DB::table('104_questoes as q')->join('104_provas_questoes as pq', 'pq.questao', '=', 'q.id')
            ->where('pq.prova', $provaId)->orderBy('pq.id')->select('q.id', 'q.enunciado')->get()
            ->map(fn ($q) => (array) $q)->all();
        mt_srand($semente);
        shuffle($qs);
        foreach ($qs as &$q) {
            $q['opcoes'] = DB::table('104_questoes_opcoes')->where('questao', $q['id'])->orderBy('id')->get()->map(fn ($o) => (array) $o)->all();
            shuffle($q['opcoes']);
        }
        unset($q);
        mt_srand();

        return $qs;
    }

    private function resultado(object $v, int $alunoId, int $pa): View
    {
        $questoes = $this->questoes($v->prova, $pa);
        $escolhas = DB::table('104_provas_respostas')->where('prova', $v->prova)->where('aluno', $alunoId)->pluck('resposta', 'questao')->all();

        return $this->montarResultado($questoes, $escolhas, $v, (float) $v->nota, time() > Portal::janelaProva($v)[1]);
    }

    private function resultadoSimulado(object $p, array $res): View
    {
        $escolhas = session('sim_resp.'.$p->id, []);

        return $this->montarResultado($this->questoes($p->id, $p->id), $escolhas, $p, (float) $res['nota'], true, true);
    }

    private function montarResultado(array $questoes, array $escolhas, object $prova, float $nota, bool $mostrarCorrecao, bool $simulado = false): View
    {
        $acertos = 0;
        foreach ($questoes as &$q) {
            $q['escolhida'] = $escolhas[$q['id']] ?? null;
            $q['acertou'] = false;
            foreach ($q['opcoes'] as $o) {
                if ($q['escolhida'] && $o['id'] == $q['escolhida'] && $o['correta']) {
                    $q['acertou'] = true;
                    $acertos++;
                }
            }
        }
        unset($q);

        return view('provas.resultado', ['prova' => $prova, 'questoes' => $questoes, 'nota' => $nota, 'acertos' => $acertos, 'total' => count($questoes), 'correcao' => $mostrarCorrecao, 'simulado' => $simulado]);
    }
}
