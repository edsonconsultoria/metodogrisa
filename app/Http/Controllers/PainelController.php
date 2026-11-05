<?php

namespace App\Http\Controllers;

use App\Services\Portal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PainelController extends Controller
{
    public function index(Request $request): View
    {
        $u = $request->user();
        $turmas = Portal::turmas($u);
        $ids = $turmas->pluck('id')->all();
        $hoje = date('Y-m-d');

        $aulas = Portal::aulas($ids)->get();
        $proximas = $aulas->filter(fn ($a) => $a->data && $a->data >= $hoje)->sortBy(fn ($a) => $a->data.$a->inicio)->take(4)->values();
        $gravadas = $aulas->filter(fn ($a) => Portal::estado($a) === 'gravada')->sortByDesc(fn ($a) => $a->data.$a->inicio)->take(4)->values();

        $progresso = $turmas->map(function ($t) use ($aulas, $hoje) {
            $da = $aulas->where('turma', $t->id);

            return (object) ['turma' => $t, 'total' => $da->count(), 'realizadas' => $da->filter(fn ($a) => $a->data && $a->data < $hoje)->count(), 'gravadas' => $da->filter(fn ($a) => Portal::estado($a) === 'gravada')->count()];
        });

        $provas = $this->provasDoUsuario($u)->take(3);
        $media = DB::table('104_provas_alunos')->where('aluno', $u->id)->where('concluida', 1)->avg('nota');

        return view('painel', compact('turmas', 'proximas', 'gravadas', 'progresso', 'provas', 'media'));
    }

    private function provasDoUsuario($u)
    {
        if ($u->ehEquipe()) {
            return collect();
        }

        return DB::table('104_provas_alunos as pa')->join('104_provas as p', 'p.id', '=', 'pa.prova')->join('104_turmas as t', 't.id', '=', 'p.turma')
            ->where('pa.aluno', $u->id)->orderByDesc('p.data')->select('pa.id as pa_id', 'pa.concluida', 'pa.nota', 'p.tipo', 'p.data', 'p.inicio', 'p.termino', 't.nome as turma_nome')->get();
    }
}
