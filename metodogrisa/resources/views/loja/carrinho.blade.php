@extends('layouts.app')
@section('title', 'Carrinho')
@section('content')
<x-hero sobre="Loja" titulo="Meu carrinho" />
<section class="mx-auto max-w-5xl px-4 py-14 sm:px-6">
@if (! $itens)
    <div class="py-16 text-center"><p class="text-slate-500">Seu carrinho está vazio.</p><a href="{{ route('loja.index') }}" class="mt-6 inline-block rounded-full bg-navy px-8 py-3 font-semibold text-white">Ir para a loja</a></div>
@else
    <div class="divide-y divide-slate-200 rounded-3xl border border-slate-200">
        @foreach ($itens as $i)
            <div class="flex flex-wrap items-center gap-4 p-5">
                <img src="{{ $i['produto']->imagem_url }}" alt="" class="h-24 w-20 rounded-lg bg-mist object-contain p-1">
                <div class="min-w-0 flex-1"><a href="{{ route('loja.produto', $i['produto']) }}" class="font-semibold text-navy hover:text-gold-700">{{ $i['produto']->nome_formatado }}</a><p class="text-sm text-slate-500">R$ {{ number_format($i['produto']->preco, 2, ',', '.') }} cada</p></div>
                <form method="POST" action="{{ route('carrinho.atualizar', $i['produto']) }}" class="flex items-center gap-2">@csrf @method('PATCH')
                    <input type="number" name="qtd" value="{{ $i['qtd'] }}" min="1" max="20" class="w-16 rounded-full border border-slate-300 px-3 py-2 text-center"><button class="text-sm text-navy underline">Atualizar</button></form>
                <p class="w-28 text-right font-bold text-navy">R$ {{ number_format($i['subtotal'], 2, ',', '.') }}</p>
                <form method="POST" action="{{ route('carrinho.remover', $i['produto']) }}">@csrf @method('DELETE')<button class="text-sm text-red-600 hover:underline">Remover</button></form>
            </div>
        @endforeach
    </div>
    <div class="mt-8 flex flex-col items-end gap-4">
        <p class="text-2xl font-bold text-navy">Total: R$ {{ number_format($total, 2, ',', '.') }}</p>
        <p class="text-xs text-slate-500">Frete calculado e informado por nossa equipe após o pedido.</p>
        <div class="flex gap-3"><a href="{{ route('loja.index') }}" class="rounded-full border border-navy px-6 py-3 font-semibold text-navy">Continuar comprando</a><a href="{{ route('carrinho.checkout') }}" class="rounded-full bg-gold-grad px-8 py-3 font-semibold text-navy-900">Finalizar pedido</a></div>
    </div>
@endif
</section>
@endsection
