<!DOCTYPE html>
<html lang="pt-BR" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Método Grisa') | Parapsicologia e Hipnoterapia</title>
    <meta name="description" content="@yield('description', 'Instituto Método Grisa: formação em Parapsicologia Clínica e Hipnoterapia, cursos, terapia e a loja oficial das obras do Dr. Pedro Antônio Grisa.')">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" href="{{ asset('img/site/logo.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@200;300;400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com/3.4.17"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['Poppins', 'sans-serif'], serif: ['"Playfair Display"', 'serif'] },
                    colors: {
                        ink: '#1D1D36',
                        navy: { DEFAULT: '#001D44', 900: '#00122b', 800: '#001D44', 700: '#0a2a5c' },
                        gold: { 300: '#f8e68a', 400: '#f7dc5e', 500: '#F5D536', 600: '#d4af37', 700: '#b8921e' },
                        mist: '#E8E6E6',
                    },
                    backgroundImage: { 'gold-grad': 'linear-gradient(135deg,#b8921e 0%,#F5D536 50%,#d4af37 100%)' },
                },
            },
        }
    </script>
    <style>
        [x-cloak]{display:none!important}
        .prose-grisa p{margin-bottom:1rem;line-height:1.85}
    </style>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js"></script>
</head>
<body class="bg-white font-sans text-ink antialiased">
@php
    $c = config('grisa.contato');
    $qtdCarrinho = array_sum(session('carrinho', []));
    $menu = [
        ['Início', route('home'), 'home'],
        ['Sobre nós', route('sobre'), 'sobre'],
        ['Cursos', route('cursos'), 'cursos'],
        ['Dr. Pedro A. Grisa', route('biografia'), 'biografia'],
        ['Loja', route('loja.index'), 'loja.*'],
        ['Contato', route('contato'), 'contato'],
        ['Terapia', route('agendamento'), 'agendamento'],
    ];
@endphp

<header x-data="{ open: false }" class="sticky top-0 z-50 border-b border-gold-500/20 bg-navy-900/95 backdrop-blur">
    <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-3 sm:px-6">
        <a href="{{ route('home') }}" class="flex items-center gap-3">
            <img src="{{ asset('img/site/logo.png') }}" alt="Método Grisa" class="h-12 w-12">
            <span class="hidden leading-tight sm:block">
                <span class="block font-serif text-lg font-semibold text-white">Método Grisa</span>
                <span class="block text-[10px] uppercase tracking-[0.2em] text-gold-500">Parapsicologia e Hipnoterapia</span>
            </span>
        </a>

        <nav class="hidden items-center lg:flex">
            @foreach ($menu as [$nome, $url, $rota])
                <a href="{{ $url }}" class="whitespace-nowrap rounded-full px-3 py-2 text-sm font-medium transition xl:px-4 {{ request()->routeIs($rota) ? 'bg-gold-500 text-navy-900' : 'text-white/80 hover:text-gold-500' }}">{{ $nome }}</a>
            @endforeach
        </nav>

        <div class="flex items-center gap-2">
            <a href="{{ route('carrinho.index') }}" class="relative rounded-full p-2 text-white hover:text-gold-500" aria-label="Carrinho">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 0 0-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 0 0-16.536-1.84M7.5 14.25 5.106 5.272M6 20.25a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Zm12.75 0a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Z"/></svg>
                @if ($qtdCarrinho)<span class="absolute -right-0.5 -top-0.5 flex h-5 w-5 items-center justify-center rounded-full bg-gold-500 text-[11px] font-bold text-navy-900">{{ $qtdCarrinho }}</span>@endif
            </a>
            <a href="{{ $c['portal_aluno'] }}" class="hidden rounded-full border border-gold-500 px-5 py-2 text-sm font-semibold text-gold-500 transition hover:bg-gold-500 hover:text-navy-900 sm:block">Portal do aluno</a>
            <button @click="open = !open" class="rounded-lg p-2 text-white lg:hidden" aria-label="Menu">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
        </div>
    </div>
    <nav x-show="open" x-cloak x-transition class="border-t border-white/10 bg-navy-900 px-4 pb-4 lg:hidden">
        @foreach ($menu as [$nome, $url, $rota])
            <a href="{{ $url }}" class="block rounded-lg px-3 py-3 text-white/90 hover:bg-white/5 hover:text-gold-500">{{ $nome }}</a>
        @endforeach
        <a href="{{ $c['portal_aluno'] }}" class="mt-2 block rounded-full bg-gold-500 px-4 py-3 text-center font-semibold text-navy-900">Portal do aluno</a>
    </nav>
</header>

@if (session('status'))
    <div class="bg-emerald-600 px-4 py-3 text-center text-sm text-white">{{ session('status') }}</div>
@endif
@if ($errors->has('estoque'))
    <div class="bg-red-600 px-4 py-3 text-center text-sm text-white">{{ $errors->first('estoque') }}</div>
@endif

<main>@yield('content')</main>

<footer class="bg-navy-900 text-white/80">
    <div class="mx-auto grid max-w-7xl gap-10 px-4 py-14 sm:px-6 md:grid-cols-4">
        <div>
            <img src="{{ asset('img/site/logo.png') }}" alt="Método Grisa" class="mb-4 h-20 w-20">
            <p class="text-sm leading-relaxed">Instituto de Parapsicologia Clínica e Hipnoterapia. Cursos, palestras e atendimento individual e de casal, presencial e online.</p>
        </div>
        <div>
            <h3 class="mb-4 font-semibold text-gold-500">Navegue</h3>
            <ul class="space-y-2 text-sm">
                @foreach ($menu as [$nome, $url])<li><a href="{{ $url }}" class="hover:text-gold-500">{{ $nome }}</a></li>@endforeach
                <li><a href="{{ $c['portal_aluno'] }}" class="hover:text-gold-500">Portal do aluno</a></li>
            </ul>
        </div>
        <div>
            <h3 class="mb-4 font-semibold text-gold-500">Nossas unidades</h3>
            <ul class="space-y-2 text-sm"><li>Florianópolis-SC (sede)</li><li>Erechim-RS</li><li>Volta Redonda-RJ</li></ul>
            <h3 class="mb-3 mt-6 font-semibold text-gold-500">Loja</h3>
            <ul class="space-y-2 text-sm">
                @foreach (config('grisa.loja_paginas') as $slug => $p)<li><a href="{{ route('loja.info', $slug) }}" class="hover:text-gold-500">{{ $p['titulo'] }}</a></li>@endforeach
            </ul>
        </div>
        <div>
            <h3 class="mb-4 font-semibold text-gold-500">Contato</h3>
            <ul class="space-y-2 text-sm">
                <li>{{ $c['endereco'] }}</li>
                <li><a class="hover:text-gold-500" href="https://wa.me/{{ $c['whatsapp_numero'] }}">WhatsApp {{ $c['whatsapp'] }}</a></li>
                <li>Central {{ $c['central'] }}</li>
                <li><a class="hover:text-gold-500" href="mailto:{{ $c['email'] }}">{{ $c['email'] }}</a></li>
                <li>{{ $c['dias'] }}, {{ $c['horario'] }}</li>
            </ul>
            <div class="mt-5 flex gap-3">
                <a href="{{ $c['instagram'] }}" target="_blank" rel="noopener" class="rounded-full border border-white/20 px-4 py-2 text-xs hover:border-gold-500 hover:text-gold-500">Instagram</a>
                <a href="{{ $c['facebook'] }}" target="_blank" rel="noopener" class="rounded-full border border-white/20 px-4 py-2 text-xs hover:border-gold-500 hover:text-gold-500">Facebook</a>
            </div>
        </div>
    </div>
    <div class="border-t border-white/10 py-5 text-center text-xs text-white/50">© {{ date('Y') }} Instituto Método Grisa. Todos os direitos reservados.</div>
</footer>

<a href="https://wa.me/{{ $c['whatsapp_numero'] }}?text={{ urlencode('Olá! Vim pelo site do Método Grisa.') }}" target="_blank" rel="noopener" aria-label="WhatsApp"
   class="fixed bottom-5 right-5 z-40 flex h-14 w-14 items-center justify-center rounded-full bg-[#25D366] text-white shadow-lg transition hover:scale-105">
    <svg class="h-7 w-7" fill="currentColor" viewBox="0 0 24 24"><path d="M12.04 2a9.9 9.9 0 0 0-8.47 15l-1.5 5.5 5.64-1.48A9.9 9.9 0 1 0 12.04 2Zm5.8 14c-.25.7-1.45 1.34-2 1.4-.52.06-1.17.09-1.88-.12a17 17 0 0 1-1.7-.63c-3-1.3-4.95-4.3-5.1-4.5-.15-.2-1.2-1.6-1.2-3s.75-2.1 1.02-2.38c.26-.3.57-.37.76-.37h.55c.18 0 .42-.07.65.5.25.58.84 2.02.9 2.17.08.14.12.3.02.5-.1.18-.14.3-.28.46l-.42.5c-.14.14-.29.3-.12.58.16.3.72 1.2 1.55 1.93 1.06.95 1.97 1.24 2.25 1.38.28.14.44.12.6-.07.17-.2.7-.8.9-1.08.18-.28.37-.23.62-.14.26.1 1.64.78 1.92.92.28.14.46.2.53.33.07.1.07.7-.18 1.4Z"/></svg>
</a>
</body>
</html>
