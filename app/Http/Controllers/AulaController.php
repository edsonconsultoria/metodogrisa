<?php

namespace App\Http\Controllers;

use App\Services\Portal;
use App\Support\Html;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AulaController extends Controller
{
    public function index(Request $request): View
    {
        $u = $request->user();
        $turmas = Portal::turmas($u);
        $turmaId = (int) $request->query('turma', $turmas->first()->id ?? 0);
        if (! $turmas->contains('id', $turmaId)) {
            $turmaId = (int) ($turmas->first()->id ?? 0);
        }
        $turma = $turmas->firstWhere('id', $turmaId);

        $q = Portal::aulas([$turmaId]);
        if ($busca = trim((string) $request->query('q'))) {
            $q->where('c.aula', 'like', '%'.$busca.'%');
        }
        if ($prof = (int) $request->query('professor')) {
            $q->where(fn ($w) => $w->where('c.professor_1', $prof)->orWhere('c.professor_2', $prof)->orWhere('c.professor_3', $prof)->orWhere('c.professor_4', $prof));
        }
        $aulas = $q->orderBy('c.data')->orderBy('c.inicio')->get();

        $filtro = $request->query('mostrar', 'todas');
        $aulas = match ($filtro) {
            'gravadas' => $aulas->filter(fn ($a) => Portal::estado($a) === 'gravada'),
            'proximas' => $aulas->filter(fn ($a) => Portal::estado($a) === 'agendada'),
            default => $aulas,
        };

        $porEtapa = $aulas->groupBy(fn ($a) => $a->etapa ?? 0)->map(fn ($g) => (object) ['titulo' => Portal::tituloEtapa($g->first()), 'aulas' => $g, 'zoom' => $g->first()]);

        $professores = DB::table('104_professores as p')->join('104_cronograma as c', fn ($j) => $j->on('c.professor_1', '=', 'p.id')->orOn('c.professor_2', '=', 'p.id')->orOn('c.professor_3', '=', 'p.id')->orOn('c.professor_4', '=', 'p.id'))
            ->where('c.turma', $turmaId)->select('p.id', 'p.apelido')->distinct()->orderBy('p.apelido')->get();

        return view('aulas.index', compact('turmas', 'turma', 'porEtapa', 'professores', 'filtro') + ['busca' => $busca, 'prof' => $prof]);
    }

    public function show(Request $request, int $id): View
    {
        $aula = Portal::aulas(Portal::turmaIds($request->user()))->where('c.id', $id)->first();
        abort_unless($aula, 404, 'Aula não encontrada ou acesso não permitido.');

        $video = Html::urlSegura($aula->link_para_aula);
        $irmas = Portal::aulas([$aula->turma])->where('c.etapa', $aula->etapa)->orderBy('c.data')->orderBy('c.inicio')->get();

        return view('aulas.show', [
            'aula' => $aula, 'estado' => Portal::estado($aula),
            'professores' => Portal::professores($aula),
            'youtube' => $video ? Html::youtubeId($video) : null,
            'video' => $video,
            'arquivos' => Html::arquivos($aula->arquivos),
            'irmas' => $irmas,
            'zoom' => collect([Html::urlSegura($aula->link_zoom_dia_1), Html::urlSegura($aula->link_zoom_dia_2)])->filter()->values(),
            'linkEad' => Html::urlSegura($aula->link_ead),
        ]);
    }

    public function documentos(Request $request): View
    {
        $turmas = Portal::turmas($request->user())->map(function ($t) {
            $t->arquivos = Html::arquivos($t->documentos);

            return $t;
        });

        return view('documentos', compact('turmas'));
    }
}
