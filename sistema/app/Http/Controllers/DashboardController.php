<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $hoje = date('Y-m-d');
        $ativo = fn ($q) => $q->where(fn ($w) => $w->where('status', 'Ativo')->orWhere('status', '')->orWhereNull('status'));
        $d = [
            'pessoas' => DB::table('101_pessoas')->count(),
            'alunos' => DB::table('104_alunos')->tap($ativo)->distinct()->count('aluno'),
            'turmas' => DB::table('104_turmas')->where(fn ($w) => $w->whereNull('termino')->orWhere('termino', '>=', $hoje))->count(),
            'sem_gravacao' => DB::table('104_cronograma')->where('data', '<', $hoje)->where('data', '>', '2000-01-01')->where(fn ($w) => $w->whereNull('link_para_aula')->orWhere('link_para_aula', ''))->where(fn ($w) => $w->whereNull('sem_video')->orWhere('sem_video', '!=', '1'))->count(),
            'provas_abertas' => DB::table('104_provas')->where('data', $hoje)->count(),
            'interessados' => DB::table('101_interessados')->where('cadastramento', '>=', date('Y-m-d', strtotime('-30 days')))->count(),
        ];
        $d['proximas'] = DB::table('104_cronograma as c')->leftJoin('104_turmas as t', 't.id', '=', 'c.turma')->where('c.data', '>=', $hoje)->orderBy('c.data')->orderBy('c.inicio')->limit(6)->select('c.id', 'c.data', 'c.inicio', 'c.aula', 't.nome as turma')->get();
        $d['vencidos'] = Schema::hasTable('fin_lancamentos_caixa') ? DB::table('fin_lancamentos_caixa')->where('status', 'pendente')->where('data_vencimento', '<', $hoje)->orderBy('data_vencimento')->limit(5)->get() : collect();
        $d['venc_total'] = Schema::hasTable('fin_lancamentos_caixa') ? DB::table('fin_lancamentos_caixa')->where('status', 'pendente')->where('data_vencimento', '<', $hoje)->count() : 0;
        $d['loja_instalada'] = \App\Services\Modulos::tabelaExiste('site_pedidos');
        $site = $d['loja_instalada'];
        $d['pedidos_novos'] = $site ? DB::table('site_pedidos')->where('status', 'novo')->orderByDesc('id')->limit(5)->get() : collect();
        $d['pedidos_total'] = $site ? DB::table('site_pedidos')->where('status', 'novo')->count() : 0;
        $d['contatos_novos'] = $site ? DB::table('site_contatos')->where('status', 'novo')->orderByDesc('id')->limit(5)->get() : collect();
        $d['contatos_total'] = $site ? DB::table('site_contatos')->where('status', 'novo')->count() : 0;

        return view('dashboard', $d);
    }
}
