<?php

namespace App\Http\Controllers;

use App\Models\Pedido;
use App\Models\Produto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CarrinhoController extends Controller
{
    private function itens(): array
    {
        $cart = session('carrinho', []);
        $produtos = Produto::where('ativo', true)->whereIn('id', array_keys($cart))->get()->keyBy('id');
        $itens = [];
        foreach ($cart as $id => $qtd) {
            if ($p = $produtos->get($id)) {
                $itens[] = ['produto' => $p, 'qtd' => $qtd, 'subtotal' => $p->preco * $qtd];
            }
        }

        return $itens;
    }

    private function total(array $itens): float
    {
        return array_sum(array_column($itens, 'subtotal'));
    }

    public function index(): View
    {
        $itens = $this->itens();

        return view('loja.carrinho', ['itens' => $itens, 'total' => $this->total($itens)]);
    }

    public function adicionar(Request $request, Produto $produto): RedirectResponse
    {
        abort_unless($produto->ativo, 404);
        if ($produto->estoque !== null && $produto->estoque <= 0) {
            return back()->withErrors(['estoque' => '"'.$produto->nome_formatado.'" está esgotado no momento.']);
        }
        $qtd = max(1, min(20, (int) $request->input('qtd', 1)));
        $cart = session('carrinho', []);
        $max = $produto->estoque === null ? 20 : min(20, $produto->estoque);
        $cart[$produto->id] = min($max, ($cart[$produto->id] ?? 0) + $qtd);
        session(['carrinho' => $cart]);

        return redirect()->route('carrinho.index')->with('status', '"'.$produto->nome_formatado.'" foi adicionado ao carrinho.');
    }

    public function atualizar(Request $request, Produto $produto): RedirectResponse
    {
        $qtd = max(1, min(20, (int) $request->input('qtd', 1)));
        $cart = session('carrinho', []);
        if (isset($cart[$produto->id])) {
            $cart[$produto->id] = $qtd;
            session(['carrinho' => $cart]);
        }

        return back();
    }

    public function remover(Produto $produto): RedirectResponse
    {
        $cart = session('carrinho', []);
        unset($cart[$produto->id]);
        session(['carrinho' => $cart]);

        return back();
    }

    public function checkout(): View|RedirectResponse
    {
        $itens = $this->itens();
        if (! $itens) {
            return redirect()->route('loja.index');
        }

        return view('loja.checkout', ['itens' => $itens, 'total' => $this->total($itens)]);
    }

    public function finalizar(Request $request): RedirectResponse
    {
        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150'],
            'telefone' => ['required', 'string', 'max:30'],
            'cep' => ['required', 'string', 'max:12'],
            'endereco' => ['required', 'string', 'max:255'],
            'cidade' => ['required', 'string', 'max:100'],
            'uf' => ['required', 'string', 'size:2'],
            'forma_pagamento' => ['required', 'in:pix,cartao,boleto,transferencia'],
            'observacoes' => ['nullable', 'string', 'max:1000'],
        ]);
        $itens = $this->itens();
        if (! $itens) {
            return redirect()->route('loja.index');
        }

        $pedido = DB::transaction(function () use ($dados, $itens) {
            // confere e baixa o estoque (quando controlado) dentro da transação
            foreach ($itens as $i) {
                $p = Produto::lockForUpdate()->find($i['produto']->id);
                if ($p->estoque !== null) {
                    if ($p->estoque < $i['qtd']) {
                        throw \Illuminate\Validation\ValidationException::withMessages(['estoque' => '"'.$p->nome_formatado.'" não tem estoque suficiente (restam '.max(0, $p->estoque).').']);
                    }
                    $p->decrement('estoque', $i['qtd']);
                }
            }
            $pedido = Pedido::create($dados + ['total' => $this->total($itens)]);
            foreach ($itens as $i) {
                $pedido->itens()->create([
                    'produto_id' => $i['produto']->id,
                    'nome' => $i['produto']->nome,
                    'preco' => $i['produto']->preco,
                    'quantidade' => $i['qtd'],
                ]);
            }

            return $pedido;
        });
        session()->forget('carrinho');
        session(['pedido_ok' => $pedido->id]);

        return redirect()->route('carrinho.sucesso', $pedido);
    }

    public function sucesso(Pedido $pedido): View
    {
        abort_unless(session('pedido_ok') === $pedido->id, 403);

        return view('loja.sucesso', ['pedido' => $pedido->load('itens')]);
    }
}
