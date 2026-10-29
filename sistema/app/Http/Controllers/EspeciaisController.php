<?php

namespace App\Http\Controllers;

use App\Services\Auditoria;
use Dompdf\Dompdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Ações de vínculo e geração ligadas às telas de detalhe (turmas, provas, questões, etapas). */
class EspeciaisController extends Controller
{
    private function exigirAdmin(Request $r): void
    {
        abort_unless($r->user()->ehAdmin(), 403);
    }

    public function vincularAlunos(Request $r, int $turma): RedirectResponse
    {
        $this->exigirAdmin($r);
        $r->validate(['pessoas' => ['required', 'array'], 'pessoas.*' => ['integer']]);
        $novos = 0;
        foreach (array_unique($r->input('pessoas')) as $p) {
            if (! DB::table('101_pessoas')->where('id', $p)->exists() || DB::table('104_alunos')->where('turma', $turma)->where('aluno', $p)->exists()) {
                continue;
            }
            DB::table('104_alunos')->insert(['turma' => $turma, 'aluno' => $p, 'status' => 'Ativo', 'data_inclusao' => now(), 'data_alteracao' => now()]);
            $novos++;
        }
        Auditoria::registrar('104_alunos', 'INCLUSAO', "Vinculou $novos aluno(s) à turma #$turma");

        return back()->with('status', "$novos aluno(s) vinculado(s).");
    }

    public function vincularDisciplinas(Request $r, int $turma): RedirectResponse
    {
        $this->exigirAdmin($r);
        $ja = DB::table('104_turmas_disciplinas')->where('turma', $turma)->pluck('disciplina')->all();
        $n = 0;
        foreach (DB::table('104_disciplinas')->get() as $d) {
            if (! in_array($d->id, $ja)) {
                DB::table('104_turmas_disciplinas')->insert(['turma' => $turma, 'disciplina' => $d->id, 'carga_horaria' => $d->carga_horaria, 'professor' => $d->professor]);
                $n++;
            }
        }

        return back()->with('status', "$n disciplina(s) vinculada(s).");
    }

    public function novaOpcao(Request $r, int $questao): RedirectResponse
    {
        $d = $r->validate(['resposta' => ['required', 'string']]);
        $correta = $r->boolean('correta');
        if ($correta) {
            DB::table('104_questoes_opcoes')->where('questao', $questao)->update(['correta' => 0]);
        }
        DB::table('104_questoes_opcoes')->insert(['questao' => $questao, 'resposta' => $d['resposta'], 'correta' => $correta ? 1 : 0]);

        return back()->with('status', 'Alternativa adicionada.');
    }

    public function marcarCorreta(int $opcao): RedirectResponse
    {
        $o = DB::table('104_questoes_opcoes')->where('id', $opcao)->first();
        abort_unless($o, 404);
        DB::table('104_questoes_opcoes')->where('questao', $o->questao)->update(['correta' => 0]);
        DB::table('104_questoes_opcoes')->where('id', $opcao)->update(['correta' => 1]);

        return back()->with('status', 'Alternativa correta atualizada.');
    }

    public function provaQuestoes(Request $r, int $prova): RedirectResponse
    {
        $r->validate(['questoes' => ['required', 'array'], 'questoes.*' => ['integer']]);
        $ja = DB::table('104_provas_questoes')->where('prova', $prova)->pluck('questao')->all();
        $n = 0;
        foreach (array_unique($r->input('questoes')) as $q) {
            if (! in_array($q, $ja) && DB::table('104_questoes')->where('id', $q)->exists()) {
                DB::table('104_provas_questoes')->insert(['prova' => $prova, 'questao' => $q]);
                $n++;
            }
        }

        return back()->with('status', "$n questão(ões) adicionada(s).");
    }

    public function provaAlunos(int $prova): RedirectResponse
    {
        $p = DB::table('104_provas')->where('id', $prova)->first();
        abort_unless($p, 404);
        $ja = DB::table('104_provas_alunos')->where('prova', $prova)->pluck('aluno')->all();
        $n = 0;
        $alunos = DB::table('104_alunos')->where('turma', $p->turma)->where(fn ($w) => $w->where('status', 'Ativo')->orWhere('status', '')->orWhereNull('status'))->pluck('aluno');
        foreach ($alunos as $a) {
            if (! in_array($a, $ja)) {
                DB::table('104_provas_alunos')->insert(['prova' => $prova, 'aluno' => $a, 'concluida' => 0, 'autorizacao_especial' => 0]);
                $n++;
            }
        }

        return back()->with('status', "$n aluno(s) vinculado(s) à prova.");
    }

    public function autorizar(int $pa): RedirectResponse
    {
        $v = DB::table('104_provas_alunos')->where('id', $pa)->first();
        abort_unless($v, 404);
        DB::table('104_provas_alunos')->where('id', $pa)->update(['autorizacao_especial' => $v->autorizacao_especial ? 0 : 1]);
        Auditoria::registrar('104_provas_alunos', 'ALTERACAO', 'Alterou autorização especial da prova #'.$v->prova.' para o aluno #'.$v->aluno);

        return back();
    }

    public function reabrir(int $pa): RedirectResponse
    {
        $v = DB::table('104_provas_alunos')->where('id', $pa)->first();
        abort_unless($v, 404);
        DB::transaction(function () use ($v, $pa) {
            DB::table('104_provas_alunos')->where('id', $pa)->update(['concluida' => 0, 'nota' => null]);
            DB::table('104_provas_respostas')->where('prova', $v->prova)->where('aluno', $v->aluno)->delete();
        });
        Auditoria::registrar('104_provas_alunos', 'ALTERACAO', 'Reabriu a prova #'.$v->prova.' do aluno #'.$v->aluno);

        return back()->with('status', 'Prova reaberta para o aluno.');
    }

    public function relatorioProva(int $prova)
    {
        $p = DB::table('104_provas as p')->join('104_turmas as t', 't.id', '=', 'p.turma')->where('p.id', $prova)->select('p.*', 't.nome as turma')->first();
        abort_unless($p, 404);
        $alunos = DB::table('104_provas_alunos as pa')->join('101_pessoas as e', 'e.id', '=', 'pa.aluno')->where('pa.prova', $prova)->orderBy('e.nome')->select('e.nome', 'pa.concluida', 'pa.nota')->get();
        $html = view('relatorios.prova_notas', ['p' => $p, 'alunos' => $alunos])->render();
        $pdf = new Dompdf(['isRemoteEnabled' => false]);
        $pdf->loadHtml($html);
        $pdf->setPaper('A4');
        $pdf->render();

        return response($pdf->output(), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename="notas_prova_'.$prova.'.pdf"']);
    }

    /** Cria as aulas de uma etapa da turma a partir das datas da etapa e dos horários padrão. */
    public function gerarAulas(Request $r, int $id): RedirectResponse
    {
        $this->exigirAdmin($r);
        $et = DB::table('104_etapas_turmas')->where('id', $id)->first();
        abort_unless($et, 404);
        if (DB::table('104_cronograma')->where('etapa', $et->etapa)->where('turma', $et->turma)->exists()) {
            return redirect()->route('modulo.index', ['aulas', 'f_turma' => $et->turma, 'f_etapa' => $et->etapa])->with('status', 'Esta etapa já possui aulas no cronograma.');
        }
        $etapa = DB::table('104_etapas')->where('id', $et->etapa)->first();
        $horarios = DB::table('104_horario_padrao')->whereIn('dia', [1, 2])->orderBy('dia')->orderBy('inicio')->get();
        if (! $etapa || $horarios->isEmpty()) {
            return back()->withErrors(['gerar' => 'Cadastre as datas da etapa e os horários padrão antes de gerar as aulas.']);
        }
        $tema = trim((string) $et->etapa_da_turma) ?: 'Aula';
        $n = 0;
        foreach ($horarios as $h) {
            $data = $h->dia == 1 ? $etapa->dia_1 : $etapa->dia_2;
            if (! $data || $data === '0000-00-00') {
                continue;
            }
            $n++;
            DB::table('104_cronograma')->insert(['etapa' => $et->etapa, 'turma' => $et->turma, 'data' => $data, 'inicio' => $h->inicio, 'termino' => $h->termino, 'aula' => "$tema - Aula $n"]);
        }
        Auditoria::registrar('104_cronograma', 'INCLUSAO', "Gerou $n aula(s) para a etapa #{$et->etapa} da turma #{$et->turma}");

        return redirect()->route('modulo.index', ['aulas', 'f_turma' => $et->turma, 'f_etapa' => $et->etapa])->with('status', "$n aula(s) criada(s). Complete professores e links.");
    }
}
