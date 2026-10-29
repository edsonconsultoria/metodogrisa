<?php

namespace App\Http\Controllers;

use App\Models\Produto;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LojaController extends Controller
{
    private const CATEGORIAS = [
        'livros' => ['titulo' => 'Livros', 'texto' => 'Obras do Dr. Pedro Antônio Grisa sobre parapsicologia, paranormalidade e poder da mente.'],
        'cd-audios' => ['titulo' => 'CD Áudios', 'texto' => 'Conheça os áudios do Dr. Pedro Antônio Grisa.'],
    ];

    public function index(): View
    {
        return view('loja.index', [
            'destaques' => Produto::where('ativo', true)->where('destaque', true)->get(),
            'categorias' => self::CATEGORIAS,
            'totais' => Produto::where('ativo', true)->selectRaw('categoria, count(*) as n')->groupBy('categoria')->pluck('n', 'categoria'),
        ]);
    }

    public function categoria(Request $request, string $categoria): View
    {
        $ordem = $request->query('ordem', 'nome');
        $q = Produto::where('categoria', $categoria)->where('ativo', true);
        if ($busca = trim((string) $request->query('q'))) {
            $q->where('nome', 'like', '%'.$busca.'%');
        }
        match ($ordem) {
            'menor' => $q->orderBy('preco'),
            'maior' => $q->orderByDesc('preco'),
            default => $q->orderBy('nome'),
        };

        return view('loja.categoria', [
            'produtos' => $q->get(),
            'categoria' => $categoria,
            'info' => self::CATEGORIAS[$categoria],
            'ordem' => $ordem,
            'busca' => $busca,
        ]);
    }

    public function show(Produto $produto): View
    {
        abort_unless($produto->ativo, 404);
        return view('loja.produto', [
            'produto' => $produto,
            'relacionados' => Produto::where('ativo', true)->where('categoria', $produto->categoria)->whereKeyNot($produto->id)->inRandomOrder()->limit(4)->get(),
        ]);
    }

    public function institucional(string $pagina): View
    {
        $paginas = config('grisa.loja_paginas');
        abort_unless(isset($paginas[$pagina]), 404);

        return view('loja.info', ['pagina' => $paginas[$pagina], 'paginas' => $paginas, 'atual' => $pagina]);
    }
}
