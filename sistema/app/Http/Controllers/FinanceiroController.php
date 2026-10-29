<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class FinanceiroController extends Controller
{
    public function dashboard(Request $r): View
    {
        $mes = preg_match('/^\d{4}-\d{2}$/', (string) $r->query('mes')) ? $r->query('mes') : date('Y-m');
        $ini = $mes.'-01';
        $fim = date('Y-m-t', strtotime($ini));
        $mov = DB::table('fin_lancamentos_caixa')->where('status', '!=', 'cancelado')->whereBetween('data_vencimento', [$ini, $fim]);
        $soma = fn (string $tipo, string $status) => (float) (clone $mov)->where('tipo', $tipo)->where('status', $status)->sum('valor');
        $resumo = [
            'receita_paga' => $soma('receita', 'pago'), 'receita_prevista' => $soma('receita', 'pendente'),
            'despesa_paga' => $soma('despesa', 'pago'), 'despesa_prevista' => $soma('despesa', 'pendente'),
        ];
        $resumo['saldo'] = $resumo['receita_paga'] - $resumo['despesa_paga'];
        $resumo['saldo_previsto'] = $resumo['saldo'] + $resumo['receita_prevista'] - $resumo['despesa_prevista'];

        $contas = DB::table('fin_contas')->where('status', 'ativo')->orderBy('nome')->get()->map(function ($c) {
            $base = DB::table('fin_lancamentos_caixa')->where('conta_id', $c->id)->where('status', 'pago');
            $c->saldo = (float) (clone $base)->where('tipo', 'receita')->sum('valor') - (float) (clone $base)->where('tipo', 'despesa')->sum('valor');

            return $c;
        });
        $vencidos = DB::table('fin_lancamentos_caixa')->where('status', 'pendente')->where('data_vencimento', '<', date('Y-m-d'))->orderBy('data_vencimento')->limit(15)->get();
        $proximos = DB::table('fin_lancamentos_caixa')->where('status', 'pendente')->whereBetween('data_vencimento', [date('Y-m-d'), date('Y-m-d', strtotime('+15 days'))])->orderBy('data_vencimento')->limit(15)->get();
        $porCategoria = DB::table('fin_lancamentos_caixa as l')->leftJoin('fin_categorias as c', 'c.id', '=', 'l.categoria_id')->where('l.status', '!=', 'cancelado')->whereBetween('l.data_vencimento', [$ini, $fim])
            ->groupBy('c.nome', 'l.tipo')->selectRaw('c.nome, l.tipo, SUM(l.valor) as total')->orderByDesc('total')->limit(12)->get();

        return view('financeiro.dashboard', compact('mes', 'resumo', 'contas', 'vencidos', 'proximos', 'porCategoria'));
    }

    public function baixar(int $id): RedirectResponse
    {
        $n = DB::table('fin_lancamentos_caixa')->where('id', $id)->where('status', 'pendente')->update(['status' => 'pago', 'data_movimento' => date('Y-m-d')]);

        return back()->with('status', $n ? 'Lançamento baixado.' : 'Lançamento não está pendente.');
    }

    public function relatorios(Request $r): View
    {
        $de = $r->query('de', date('Y-m-01'));
        $ate = $r->query('ate', date('Y-m-t'));
        $q = DB::table('fin_lancamentos_caixa as l')->leftJoin('fin_categorias as c', 'c.id', '=', 'l.categoria_id')->leftJoin('fin_contas as k', 'k.id', '=', 'l.conta_id')
            ->whereBetween('l.data_vencimento', [$de, $ate])->where('l.status', '!=', 'cancelado')
            ->when($r->filled('conta'), fn ($w) => $w->where('l.conta_id', $r->query('conta')))
            ->when($r->filled('status'), fn ($w) => $w->where('l.status', $r->query('status')));
        $linhas = (clone $q)->orderBy('l.data_vencimento')->select('l.*', 'c.nome as categoria', 'k.nome as conta')->limit(2000)->get();
        $totais = ['receita' => (float) $linhas->where('tipo', 'receita')->sum('valor'), 'despesa' => (float) $linhas->where('tipo', 'despesa')->sum('valor')];
        $porCategoria = $linhas->groupBy(fn ($l) => ($l->categoria ?: 'Sem categoria').'|'.$l->tipo)->map(fn ($g, $k) => (object) ['categoria' => explode('|', $k)[0], 'tipo' => explode('|', $k)[1], 'total' => $g->sum('valor')])->sortByDesc('total')->values();
        $fluxo = collect(range(11, 0))->map(function ($i) {
            $m = date('Y-m', strtotime("first day of -$i month"));
            $base = DB::table('fin_lancamentos_caixa')->where('status', 'pago')->where('data_vencimento', 'like', $m.'%');

            return (object) ['mes' => $m, 'receita' => (float) (clone $base)->where('tipo', 'receita')->sum('valor'), 'despesa' => (float) (clone $base)->where('tipo', 'despesa')->sum('valor')];
        });

        return view('financeiro.relatorios', ['linhas' => $linhas, 'totais' => $totais, 'porCategoria' => $porCategoria, 'fluxo' => $fluxo, 'de' => $de, 'ate' => $ate, 'contas' => DB::table('fin_contas')->orderBy('nome')->get()]);
    }
}
