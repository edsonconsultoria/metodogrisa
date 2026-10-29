<?php

namespace App\Http\Controllers;

use App\Services\Auditoria;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

/** Administração da loja e dos formulários do site metodogrisa.com.br. */
class SiteAdminController extends Controller
{
    /** Cria as tabelas site_* (aditivo) e importa o catálogo inicial. Somente superadministrador. */
    public function instalar(Request $r): RedirectResponse
    {
        abort_unless($r->user()->perfil === 'SUPERADMIN', 403, 'Apenas o superadministrador pode instalar as tabelas da loja.');
        \Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
        \Illuminate\Support\Facades\Artisan::call('site:importar-produtos');
        Auditoria::registrar('site_produtos', 'INCLUSAO', 'Instalou as tabelas da loja e importou o catálogo inicial');

        return redirect()->route('dashboard')->with('status', 'Tabelas da loja instaladas e catálogo importado.');
    }

    public function resumo(): View
    {
        $pedidos = DB::table('site_pedidos');
        $receita = fn (array $st) => (float) DB::table('site_pedidos')->whereIn('status', $st)->selectRaw('SUM(total + frete) as t')->value('t');

        return view('site.resumo', [
            'porStatus' => DB::table('site_pedidos')->selectRaw('status, COUNT(*) as n, SUM(total + frete) as t')->groupBy('status')->get()->keyBy('status'),
            'faturado' => $receita(['pago', 'enviado', 'entregue']), 'aberto' => $receita(['novo']),
            'recentes' => (clone $pedidos)->orderByDesc('id')->limit(8)->get(),
            'maisVendidos' => DB::table('site_pedido_itens as i')->join('site_pedidos as p', 'p.id', '=', 'i.pedido_id')->where('p.status', '!=', 'cancelado')->groupBy('i.nome')->selectRaw('i.nome, SUM(i.quantidade) as qtd, SUM(i.quantidade * i.preco) as total')->orderByDesc('qtd')->limit(8)->get(),
            'produtos' => ['ativos' => DB::table('site_produtos')->where('ativo', 1)->count(), 'inativos' => DB::table('site_produtos')->where('ativo', 0)->count(), 'esgotados' => DB::table('site_produtos')->whereNotNull('estoque')->where('estoque', '<=', 0)->count()],
            'contatos' => DB::table('site_contatos')->selectRaw('tipo, COUNT(*) as n')->where('status', 'novo')->groupBy('tipo')->pluck('n', 'tipo'),
        ]);
    }

    public function pedido(Request $r, int $id): RedirectResponse
    {
        $d = $r->validate(['status' => ['required', 'in:novo,pago,enviado,entregue,cancelado'], 'frete' => ['nullable', 'string'], 'rastreio' => ['nullable', 'string', 'max:60']]);
        $p = DB::table('site_pedidos')->where('id', $id)->first();
        abort_unless($p, 404);
        $frete = (float) str_replace(',', '.', str_replace('.', '', (string) ($d['frete'] ?? '0')));
        DB::table('site_pedidos')->where('id', $id)->update(['status' => $d['status'], 'frete' => $frete, 'rastreio' => $d['rastreio'] ?? null, 'updated_at' => now()]);
        // devolve ao estoque quando um pedido é cancelado (e retira se for reaberto)
        if ($p->status !== 'cancelado' && $d['status'] === 'cancelado') {
            $this->ajustarEstoque($id, +1);
        } elseif ($p->status === 'cancelado' && $d['status'] !== 'cancelado') {
            $this->ajustarEstoque($id, -1);
        }
        Auditoria::registrar('site_pedidos', 'ALTERACAO', "Pedido #$id: {$p->status} → {$d['status']}");

        if ($r->boolean('avisar')) {
            $texto = "Olá, {$p->nome}!\n\nSeu pedido #".str_pad((string) $id, 5, '0', STR_PAD_LEFT)." na loja do Método Grisa está: ".strtoupper($d['status']).'.'
                .(! empty($d['rastreio']) ? "\nCódigo de rastreio: {$d['rastreio']}" : '')."\n\nQualquer dúvida, responda este e-mail ou fale conosco pelo WhatsApp (48) 99133-1345.";
            try {
                Mail::raw($texto, fn ($m) => $m->to($p->email, $p->nome)->subject('Atualização do seu pedido - Método Grisa'));
            } catch (\Throwable $e) {
                report($e);

                return back()->with('status', 'Pedido atualizado, mas não foi possível enviar o e-mail ao cliente.');
            }
        }

        return back()->with('status', 'Pedido atualizado.');
    }

    private function ajustarEstoque(int $pedido, int $sinal): void
    {
        foreach (DB::table('site_pedido_itens')->where('pedido_id', $pedido)->get() as $i) {
            DB::table('site_produtos')->where('id', $i->produto_id)->whereNotNull('estoque')->increment('estoque', $sinal * $i->quantidade);
        }
    }

    public function contato(Request $r, int $id): RedirectResponse
    {
        $c = DB::table('site_contatos')->where('id', $id)->first();
        abort_unless($c, 404);
        if ($r->input('acao') === 'interessado') {
            if (! DB::table('101_interessados')->where('email', $c->email)->exists()) {
                DB::table('101_interessados')->insert(['nome' => $c->nome, 'telefone' => $c->telefone, 'email' => $c->email, 'cadastramento' => date('Y-m-d'), 'origem' => 'Site', 'notas' => (string) $c->mensagem]);
            }
            DB::table('site_contatos')->where('id', $id)->update(['status' => 'atendido', 'updated_at' => now()]);
            $msg = 'Contato cadastrado como interessado.';
        } else {
            DB::table('site_contatos')->where('id', $id)->update(['status' => 'atendido', 'updated_at' => now()]);
            $msg = 'Contato marcado como atendido.';
        }

        return back()->with('status', $msg);
    }
}
