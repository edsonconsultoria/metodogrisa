@extends('layouts.app')
@section('title', 'Pedido recebido')
@section('content')
<x-hero sobre="Obrigado" titulo="Pedido recebido!" />
<section class="mx-auto max-w-2xl px-4 py-16 text-center sm:px-6">
    <p class="text-lg text-navy">Pedido <strong>#{{ str_pad($pedido->id, 5, '0', STR_PAD_LEFT) }}</strong> registrado, {{ $pedido->nome }}.</p>
    <p class="mt-3 text-slate-600">Nossa equipe enviará as instruções de pagamento ({{ $pedido->forma_pagamento }}) e o valor do frete para <strong>{{ $pedido->email }}</strong>. Total dos produtos: <strong>R$ {{ number_format($pedido->total, 2, ',', '.') }}</strong>.</p>
    <a href="https://wa.me/{{ config('grisa.contato.whatsapp_numero') }}?text={{ urlencode('Olá! Fiz o pedido #'.$pedido->id.' no site.') }}" class="mt-8 inline-block rounded-full bg-[#25D366] px-8 py-3 font-semibold text-white">Falar no WhatsApp</a>
    <a href="{{ route('home') }}" class="ml-2 inline-block rounded-full border border-navy px-8 py-3 font-semibold text-navy">Voltar ao início</a>
</section>
@endsection
