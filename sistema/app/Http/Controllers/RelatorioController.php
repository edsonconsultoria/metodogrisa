<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RelatorioController extends Controller
{
    private const DOCS = ['rg_carteira_conselho' => 'RG/Conselho', 'cpf' => 'CPF', 'cer_nascimento_casamento' => 'Certidão', 'comprovante_residencia' => 'Comprovante de residência', 'rne' => 'RNE', 'tcc' => 'TCC', 'diarios_classe' => 'Diários de classe'];

    /** Alunos com documentos pendentes por turma. */
    public function pendencias(Request $r): View
    {
        $turma = (int) $r->query('turma');
        $linhas = DB::table('104_alunos as a')->join('101_pessoas as p', 'p.id', '=', 'a.aluno')->join('104_turmas as t', 't.id', '=', 'a.turma')
            ->where(fn ($w) => $w->where('a.status', 'Ativo')->orWhere('a.status', '')->orWhereNull('a.status'))
            ->when($turma, fn ($q) => $q->where('a.turma', $turma))->orderBy('t.nome')->orderBy('p.nome')
            ->select('a.*', 'p.nome', 'p.email', 'p.fone_1', 't.nome as turma_nome')->limit(1500)->get()
            ->map(function ($a) {
                $a->pendentes = collect(self::DOCS)->filter(fn ($rot, $c) => ! in_array(strtoupper((string) $a->$c), ['S', '1', 'X', 'SIM'], true))->values()->all();

                return $a;
            })->filter(fn ($a) => $a->pendentes)->values();

        return view('relatorios.pendencias', ['linhas' => $linhas, 'turmas' => DB::table('104_turmas')->orderByDesc('inicio')->get(), 'turma' => $turma, 'total' => count(self::DOCS)]);
    }

    public function aulas(Request $r): View
    {
        $de = $r->query('de', date('Y-m-01'));
        $ate = $r->query('ate', date('Y-m-t'));
        $aulas = DB::table('104_cronograma as c')->leftJoin('104_turmas as t', 't.id', '=', 'c.turma')->whereBetween('c.data', [$de, $ate])->orderBy('c.data')->orderBy('c.inicio')->get();
        $profs = DB::table('104_professores')->pluck('apelido', 'id');
        $por = [];
        foreach ($aulas as $a) {
            foreach (['professor_1', 'professor_2', 'professor_3', 'professor_4'] as $c) {
                if ($a->$c) {
                    $min = ($a->inicio && $a->termino) ? max(0, (strtotime($a->termino) - strtotime($a->inicio)) / 60) : 0;
                    $x = &$por[$a->$c];
                    $x['nome'] = $profs[$a->$c] ?? '#'.$a->$c;
                    $x['aulas'][] = $a;
                    $x['minutos'] = ($x['minutos'] ?? 0) + $min;
                    unset($x);
                }
            }
        }
        uasort($por, fn ($a, $b) => strcmp($a['nome'], $b['nome']));

        return view('relatorios.aulas', ['por' => $por, 'de' => $de, 'ate' => $ate]);
    }

    public function aniversariantes(Request $r): View
    {
        $mes = max(1, min(12, (int) $r->query('mes', date('n'))));
        $driver = DB::connection()->getDriverName();
        $expr = $driver === 'sqlite' ? "CAST(strftime('%m', nascimento) AS INTEGER)" : 'MONTH(nascimento)';
        $dia = $driver === 'sqlite' ? "CAST(strftime('%d', nascimento) AS INTEGER)" : 'DAY(nascimento)';
        $q = DB::table('101_pessoas')->whereNotNull('nascimento')->where('nascimento', '>', '1900-01-01')->whereRaw("$expr = ?", [$mes])
            ->when($r->filled('perfil'), fn ($w) => $w->where('perfil', $r->query('perfil')))->orderByRaw($dia)->select('id', 'nome', 'nascimento', 'email', 'fone_1', 'perfil');

        return view('relatorios.aniversariantes', ['pessoas' => $q->get(), 'mes' => $mes]);
    }
}
