@extends('layouts.app')
@section('title', 'Meus dados')
@section('conteudo')
@if (app(\App\Services\SenhaProvisoria::class)->pendente(auth()->user()))
    <p class="mb-5 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-800">Sua senha é provisória. Informe a senha recebida pelo WhatsApp e escolha uma nova senha para continuar.</p>
@endif
<h1 class="font-serif text-3xl font-semibold text-navy">Meus dados</h1>
<div class="mt-8 grid gap-8 lg:grid-cols-2">
    <section class="rounded-2xl border border-slate-200 bg-white p-6">
        <div class="flex items-center gap-4"><div class="flex h-16 w-16 items-center justify-center rounded-full bg-navy font-serif text-2xl text-gold-500">{{ mb_substr($u->nome, 0, 1) }}</div><div><p class="text-lg font-semibold text-navy">{{ $u->nome }}</p><p class="text-xs uppercase tracking-wider text-gold-700">{{ ucfirst(strtolower($u->perfil)) }}</p></div></div>
        <dl class="mt-6 space-y-3 text-sm">
            @foreach ([['Login', $u->login], ['E-mail', $u->email], ['Telefone', $u->fone_1], ['Cidade', trim($u->cidade.($u->estado ? ' / '.$u->estado : ''), ' /')]] as [$k, $v])
                <div class="flex justify-between gap-4 border-b border-slate-100 pb-2"><dt class="text-slate-400">{{ $k }}</dt><dd class="text-right text-navy">{{ $v ?: '—' }}</dd></div>
            @endforeach
        </dl>
        <h2 class="mb-2 mt-6 text-sm font-semibold text-navy">Minhas turmas</h2>
        @forelse ($turmas as $t)<p class="text-sm text-slate-600">• {{ $t->nome }}</p>@empty<p class="text-sm text-slate-400">Nenhuma turma ativa.</p>@endforelse
        <p class="mt-5 text-xs text-slate-400">Para corrigir dados cadastrais, fale com a secretaria.</p>
    </section>
    <section class="rounded-2xl border border-slate-200 bg-white p-6">
        <h2 class="font-serif text-xl font-semibold text-navy">Alterar senha</h2>
        <form method="POST" action="{{ route('perfil.senha') }}" class="mt-5 space-y-4">
            @csrf
            <x-campo nome="senha_atual" rotulo="Senha atual" tipo="password" auto="current-password" />
            <x-campo nome="nova_senha" rotulo="Nova senha (mín. 6 caracteres)" tipo="password" auto="new-password" />
            <x-campo nome="nova_senha_confirmation" rotulo="Confirme a nova senha" tipo="password" auto="new-password" />
            <button class="rounded-full bg-gold-grad px-8 py-3 font-semibold text-navy-900 shadow">Salvar nova senha</button>
        </form>
    </section>
</div>
@endsection
