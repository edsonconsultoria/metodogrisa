@extends('layouts.base')
@section('corpo')
@php
    $u = auth()->user();
    $menu = \App\Services\Modulos::menu($u);
    $slugAtual = request()->route('slug');
    $grupoAtual = $slugAtual ? (config("modulos.modulos.$slugAtual.grupo") ?? null) : null;
    $itensFixos = [
        ['Dashboard', route('dashboard'), 'dashboard'],
    ];
@endphp
<body class="bg-slate-100 font-sans text-ink antialiased" x-data="{ menu: false }">
<aside class="fixed inset-y-0 left-0 z-40 hidden w-64 flex-col overflow-y-auto bg-navy-900 text-white lg:flex">
    <a href="{{ route('dashboard') }}" class="flex items-center gap-3 px-5 py-5">
        <img src="{{ asset('img/logo.png') }}" alt="" class="h-11 w-11">
        <span class="leading-tight"><span class="block font-serif text-lg font-semibold">Método Grisa</span><span class="block text-[10px] uppercase tracking-[0.2em] text-gold-500">Sistema</span></span>
    </a>
    @include('layouts._menu')
</aside>

<header class="sticky top-0 z-30 flex items-center justify-between gap-3 border-b border-slate-200 bg-white/95 px-4 py-3 backdrop-blur lg:pl-72">
    <button @click="menu = true" class="rounded-lg p-2 text-navy lg:hidden" aria-label="Menu"><svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/></svg></button>
    <form action="{{ route('busca') }}" method="GET" class="hidden max-w-md flex-1 sm:block"><input name="q" value="{{ request('q') && request()->routeIs('busca') ? request('q') : '' }}" placeholder="Buscar pessoa por nome, e-mail, CPF ou telefone…" class="w-full rounded-full border border-slate-300 bg-slate-50 px-4 py-2 text-sm focus:border-gold-600 focus:outline-none focus:ring-2 focus:ring-gold-500/40"></form>
    <div class="flex items-center gap-3 text-sm">
        <a href="{{ route('perfil') }}" class="hidden text-right leading-tight sm:block"><span class="block font-medium text-navy">{{ $u->nome }}</span><span class="block text-[10px] uppercase tracking-wider text-gold-700">{{ ucfirst(strtolower($u->perfil)) }}</span></a>
        <form method="POST" action="{{ route('logout') }}">@csrf<button class="rounded-full border border-slate-300 px-4 py-1.5 text-navy hover:border-gold-600">Sair</button></form>
    </div>
</header>

<div x-show="menu" x-cloak class="fixed inset-0 z-50 lg:hidden" @keydown.escape.window="menu = false">
    <div class="absolute inset-0 bg-black/50" @click="menu = false"></div>
    <div class="absolute inset-y-0 left-0 w-72 overflow-y-auto bg-navy-900 text-white" x-transition>@include('layouts._menu')</div>
</div>

<main class="lg:pl-64">
    <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6">
        @if (session('status'))<div class="mb-5 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ session('status') }}</div>@endif
        @if (session('erro'))<div class="mb-5 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">{{ session('erro') }}</div>@endif
        @if ($errors->any())<div class="mb-5 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700"><ul class="list-inside list-disc">@foreach (array_slice($errors->all(), 0, 6) as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
        @yield('conteudo')
    </div>
</main>
</body>
@endsection
