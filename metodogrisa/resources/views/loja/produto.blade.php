@extends('layouts.app')
@section('title', $produto->nome_formatado)
@section('description', \Illuminate\Support\Str::limit(strip_tags($produto->descricao), 150))
@section('content')
@include('loja._nav')
<section class="mx-auto max-w-6xl px-4 py-12 sm:px-6">
    <a href="{{ route('loja.categoria', $produto->categoria) }}" class="text-sm text-gold-700 hover:underline">← Voltar para {{ $produto->categoria === 'livros' ? 'Livros' : 'CD Áudios' }}</a>
    <div class="mt-6 grid gap-12 md:grid-cols-2">
        <div class="rounded-3xl bg-mist/60 p-8"><img src="{{ $produto->imagem_url }}" alt="{{ $produto->nome_formatado }}" class="mx-auto max-h-[32rem] object-contain drop-shadow-xl"></div>
        <div>
            @if ($produto->destaque)<span class="rounded-full bg-gold-500 px-3 py-1 text-xs font-bold uppercase text-navy-900">Destaque</span>@endif
            <h1 class="mt-3 font-serif text-3xl font-semibold text-navy sm:text-4xl">{{ $produto->nome_formatado }}</h1>
            <p class="mt-1 text-sm text-slate-500">por Dr. Pedro Antonio Grisa @if ($produto->sku)· Cód. {{ $produto->sku }}@endif</p>
            <p class="mt-6 text-4xl font-bold text-navy">R$ {{ number_format($produto->preco, 2, ',', '.') }}</p>
            <p class="text-sm text-slate-500">ou 12x de R$ {{ $produto->parcela }} no cartão</p>
            @if ($produto->estoque !== null && $produto->estoque <= 0)<p class="mt-8 rounded-2xl bg-slate-100 px-5 py-4 font-semibold text-slate-500">Produto esgotado no momento. Fale conosco pelo WhatsApp para saber da reposição.</p>@else
            <form method="POST" action="{{ route('carrinho.adicionar', $produto) }}" class="mt-8 flex items-center gap-3">
                @csrf
                <input type="number" name="qtd" value="1" min="1" max="20" class="w-20 rounded-full border border-slate-300 px-4 py-3 text-center">
                <button class="flex-1 rounded-full bg-gold-grad px-8 py-3.5 font-semibold text-navy-900 shadow transition hover:brightness-110">Colocar no carrinho</button>
            </form>@endif
            @if ($produto->descricao)
                <div class="mt-10"><h2 class="mb-3 text-sm font-bold uppercase tracking-widest text-gold-700">Descrição</h2>
                <div class="prose-grisa text-slate-700">@foreach (preg_split('/\n+/', $produto->descricao) as $l)@if (trim($l))<p>{{ trim($l) }}</p>@endif @endforeach</div></div>
            @endif
        </div>
    </div>
    @if ($relacionados->count())
        <x-titulo class="mt-20" titulo="Veja também" />
        <div class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">@foreach ($relacionados as $p)<x-produto-card :p="$p" />@endforeach</div>
    @endif
</section>
@endsection
