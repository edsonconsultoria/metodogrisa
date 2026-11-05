@extends('layouts.base')
@section('corpo')
@php
    $u = auth()->user();
    $menu = [
        ['Painel', route('painel'), 'painel', 'M3 12l9-9 9 9M5 10v10h5v-6h4v6h5V10'],
        ['Aulas', route('aulas.index'), 'aulas.*', 'M15 10l4.5-2.6v9.2L15 14M4 6h11a1 1 0 011 1v10a1 1 0 01-1 1H4a1 1 0 01-1-1V7a1 1 0 011-1z'],
        ['Provas', route('provas.index'), 'provas.*', 'M9 12l2 2 4-4M7 3h10a2 2 0 012 2v14a2 2 0 01-2 2H7a2 2 0 01-2-2V5a2 2 0 012-2z'],
        ['Documentos', route('documentos'), 'documentos', 'M7 3h7l5 5v13H7zM14 3v5h5'],
        ['Manual', route('manual'), 'manual', 'M4 5a2 2 0 012-2h13v16H6a2 2 0 00-2 2zM4 19a2 2 0 012-2h13'],
        ['Meus dados', route('perfil'), 'perfil', 'M12 12a4 4 0 100-8 4 4 0 000 8zM4 21a8 8 0 0116 0'],
    ];
@endphp
<body class="bg-slate-50 font-sans text-ink antialiased" x-data="{ menu: false }">
<aside class="fixed inset-y-0 left-0 z-40 hidden w-64 flex-col bg-navy-900 text-white lg:flex">
    <a href="{{ route('painel') }}" class="flex items-center gap-3 px-6 py-6">
        <img src="{{ asset('img/logo.png') }}" alt="" class="h-12 w-12">
        <span class="leading-tight"><span class="block font-serif text-lg font-semibold">Método Grisa</span><span class="block text-[10px] uppercase tracking-[0.2em] text-gold-500">Portal do Aluno</span></span>
    </a>
    <nav class="flex-1 space-y-1 px-3">
        @foreach ($menu as [$nome, $url, $rota, $icone])
            <a href="{{ $url }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-medium transition {{ request()->routeIs($rota) ? 'bg-gold-grad text-navy-900 shadow' : 'text-white/75 hover:bg-white/5 hover:text-gold-500' }}">
                <svg class="h-5 w-5 flex-none" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="{{ $icone }}"/></svg>{{ $nome }}
            </a>
        @endforeach
    </nav>
    <div class="border-t border-white/10 p-4">
        <p class="truncate text-sm font-medium">{{ $u->nome }}</p>
        <p class="mb-3 text-xs uppercase tracking-wider text-gold-500">{{ ucfirst(strtolower($u->perfil)) }}</p>
        <form method="POST" action="{{ route('logout') }}">@csrf<button class="w-full rounded-xl border border-white/20 px-4 py-2 text-sm text-white/80 hover:border-gold-500 hover:text-gold-500">Sair</button></form>
    </div>
</aside>

<header class="sticky top-0 z-30 flex items-center justify-between border-b border-slate-200 bg-white/90 px-4 py-3 backdrop-blur lg:hidden">
    <a href="{{ route('painel') }}" class="flex items-center gap-2"><img src="{{ asset('img/logo.png') }}" class="h-9 w-9" alt=""><span class="font-serif font-semibold text-navy">Portal do Aluno</span></a>
    <button @click="menu = true" class="rounded-lg p-2 text-navy" aria-label="Abrir menu"><svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/></svg></button>
</header>
<div x-show="menu" x-cloak class="fixed inset-0 z-50 lg:hidden" @keydown.escape.window="menu = false">
    <div class="absolute inset-0 bg-black/50" @click="menu = false"></div>
    <div class="absolute inset-y-0 left-0 w-72 bg-navy-900 p-4 text-white" x-transition>
        <p class="mb-4 px-2 font-medium">{{ $u->nome }}</p>
        @foreach ($menu as [$nome, $url, $rota])<a href="{{ $url }}" class="block rounded-xl px-4 py-3 {{ request()->routeIs($rota) ? 'bg-gold-500 text-navy-900' : 'text-white/85' }}">{{ $nome }}</a>@endforeach
        <form method="POST" action="{{ route('logout') }}" class="mt-4">@csrf<button class="w-full rounded-xl border border-white/20 px-4 py-3 text-white/80">Sair</button></form>
    </div>
</div>

<main class="lg:pl-64">
    <div class="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:py-10">
        @if (session('status'))<div class="mb-6 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ session('status') }}</div>@endif
        @if ($errors->any() && ! request()->routeIs('perfil'))<div class="mb-6 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</div>@endif
        @yield('conteudo')
    </div>
    <footer class="px-4 pb-8 text-center text-xs text-slate-400">Precisa de ajuda? <a class="text-navy underline" href="https://wa.me/{{ config('portal.whatsapp') }}">WhatsApp da secretaria</a> · © {{ date('Y') }} Instituto Método Grisa</footer>
</main>
</body>
@endsection
