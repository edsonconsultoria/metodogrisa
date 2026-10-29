@extends('layouts.app')
@section('title', 'Finalizar pedido')
@section('content')
<x-hero sobre="Loja" titulo="Finalizar pedido" />
<section class="mx-auto grid max-w-6xl gap-10 px-4 py-14 sm:px-6 lg:grid-cols-5">
    <form method="POST" action="{{ route('carrinho.finalizar') }}" class="space-y-4 lg:col-span-3">
        @csrf
        @php($campo = 'mt-1 w-full rounded-xl border border-slate-300 px-4 py-3 focus:border-gold-600 focus:outline-none focus:ring-2 focus:ring-gold-500/40')
        <h2 class="font-serif text-2xl text-navy">Seus dados</h2>
        <div class="grid gap-4 sm:grid-cols-2">
            @foreach ([['nome', 'Nome completo', 'text'], ['email', 'E-mail', 'email'], ['telefone', 'Telefone / WhatsApp', 'text'], ['cep', 'CEP', 'text']] as [$n, $l, $t])
                <label class="block text-sm font-medium text-navy">{{ $l }}<input type="{{ $t }}" name="{{ $n }}" value="{{ old($n) }}" required class="{{ $campo }}">@error($n)<span class="text-xs text-red-600">{{ $message }}</span>@enderror</label>
            @endforeach
        </div>
        <label class="block text-sm font-medium text-navy">Endereço (rua, número, complemento)<input name="endereco" value="{{ old('endereco') }}" required class="{{ $campo }}"></label>
        <div class="grid gap-4 sm:grid-cols-3">
            <label class="block text-sm font-medium text-navy sm:col-span-2">Cidade<input name="cidade" value="{{ old('cidade') }}" required class="{{ $campo }}"></label>
            <label class="block text-sm font-medium text-navy">UF<input name="uf" maxlength="2" value="{{ old('uf') }}" required class="{{ $campo }} uppercase"></label>
        </div>
        <label class="block text-sm font-medium text-navy">Forma de pagamento
            <select name="forma_pagamento" class="{{ $campo }}"><option value="pix">Pix</option><option value="cartao">Cartão de crédito (até 12x)</option><option value="boleto">Boleto</option><option value="transferencia">Transferência bancária</option></select></label>
        <label class="block text-sm font-medium text-navy">Observações<textarea name="observacoes" rows="3" class="{{ $campo }}">{{ old('observacoes') }}</textarea></label>
        <button class="w-full rounded-full bg-gold-grad px-8 py-4 font-semibold text-navy-900 shadow transition hover:brightness-110">Confirmar pedido</button>
    </form>
    <aside class="h-fit rounded-3xl bg-mist/60 p-6 lg:col-span-2">
        <h2 class="mb-4 font-serif text-xl text-navy">Resumo</h2>
        @foreach ($itens as $i)<div class="flex justify-between gap-3 border-b border-slate-200 py-2 text-sm"><span>{{ $i['qtd'] }}× {{ $i['produto']->nome_formatado }}</span><span class="font-semibold">R$ {{ number_format($i['subtotal'], 2, ',', '.') }}</span></div>@endforeach
        <p class="mt-4 flex justify-between text-lg font-bold text-navy"><span>Total</span><span>R$ {{ number_format($total, 2, ',', '.') }}</span></p>
    </aside>
</section>
@endsection
