@extends('layouts.base')
@section('corpo')
<body class="min-h-screen bg-navy-900 font-sans text-ink antialiased">
<div class="relative flex min-h-screen items-center justify-center overflow-hidden px-4 py-10">
    <div class="absolute inset-0 opacity-40" style="background:radial-gradient(circle at 85% 10%,#F5D536 0,transparent 28%),radial-gradient(circle at 0% 100%,#0a2a5c 0,transparent 50%)"></div>
    <div class="relative w-full max-w-md">
        <div class="mb-8 text-center">
            <img src="{{ asset('img/logo.png') }}" alt="Método Grisa" class="mx-auto h-24 w-24">
            <h1 class="mt-4 font-serif text-3xl font-semibold text-white">Sistema Administrativo</h1>
            <p class="mt-1 text-xs uppercase tracking-[0.25em] text-gold-500">Método Grisa · Parapsicologia e Hipnoterapia</p>
        </div>
        <div class="rounded-3xl bg-white p-8 shadow-2xl">
            @if (session('status'))<div class="mb-5 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ session('status') }}</div>@endif
            @yield('conteudo')
        </div>
        <p class="mt-6 text-center text-xs text-white/50"><a href="{{ config('portal.site') }}" class="hover:text-gold-500">metodogrisa.com.br</a> · © {{ date('Y') }} Instituto Método Grisa</p>
    </div>
</div>
</body>
@endsection
