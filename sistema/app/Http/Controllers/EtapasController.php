<?php

namespace App\Http\Controllers;

use App\Services\Etapas\Cronograma;
use App\Services\Modulos;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class EtapasController extends Controller
{
    public function cronograma(Request $request, int $id, Cronograma $cronograma): View
    {
        abort_unless(Modulos::permitido($request->user(), Modulos::get('etapas')), 403);
        $etapa = DB::table('104_etapas')->where('id', $id)->first();
        abort_unless($etapa, 404);
        $aulas = $cronograma->aulas([$id]);
        $turmas = DB::table('104_etapas_turmas as et')->join('104_turmas as t', 't.id', '=', 'et.turma')
            ->where('et.etapa', $id)->select('t.id', 't.nome')->orderByDesc('t.nome')->get()->keyBy('id');
        foreach ($aulas as $aula) {
            if (! $turmas->has($aula->turma)) {
                $turmas->put($aula->turma, (object) ['id' => $aula->turma, 'nome' => $aula->turma_nome ?: 'Sem turma']);
            }
        }

        return view('etapas.cronograma', compact('etapa', 'aulas', 'turmas'));
    }
}
