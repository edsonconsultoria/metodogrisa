@extends('layouts.admin')
@section('title', 'Emitir NFS-e')
@section('conteudo')
@php($in = fn ($k) => old($k, $v[$k] ?? ''))
@php($campo = 'mt-1 w-full rounded-xl border border-slate-300 px-3 py-2 text-ink focus:border-gold-600 focus:outline-none focus:ring-2 focus:ring-gold-500/40')
<h1 class="font-serif text-3xl font-semibold text-navy">Emitir NFS-e</h1>
@if ($cfg->ambiente == 2)<p class="mt-3 rounded-xl bg-amber-50 px-4 py-2 text-sm text-amber-800">Ambiente de <strong>homologação</strong> — a nota não terá valor fiscal.</p>@endif
<form method="POST" action="{{ route('fiscal.store') }}" class="mt-5 space-y-6 text-sm" x-data="{ q: '', res: [], async buscar() { if (this.q.length < 3) { this.res = []; return } this.res = await (await fetch('{{ route('fiscal.pessoas') }}?q=' + encodeURIComponent(this.q))).json() }, usar(p) { Object.entries(p).forEach(([k, v]) => { const e = document.querySelector('[name=' + k + ']'); if (e) e.value = v ?? '' }); this.res = []; this.q = '' } }">@csrf
    <input type="hidden" name="tomador_pessoa_id" value="{{ $in('tomador_pessoa_id') }}"><input type="hidden" name="pedido_id" value="{{ $in('pedido_id') }}">
    <section class="rounded-2xl border border-slate-200 bg-white p-5">
        <h2 class="font-semibold text-navy">Tomador (cliente)</h2>
        <div class="relative mt-3"><input x-model="q" @input.debounce.300ms="buscar()" placeholder="Buscar no cadastro de pessoas (nome, e-mail ou CPF)…" class="{{ $campo }}" autocomplete="off">
            <ul x-show="res.length" x-cloak class="absolute z-10 mt-1 w-full rounded-xl border border-slate-200 bg-white shadow-lg"><template x-for="p in res" :key="p.tomador_pessoa_id"><li><button type="button" @click="usar(p)" class="block w-full px-4 py-2 text-left hover:bg-slate-50" x-text="p.rotulo"></button></li></template></ul></div>
        <div class="mt-3 grid gap-3 sm:grid-cols-3">
            <label class="sm:col-span-2">Nome / razão social<input name="tomador_nome" value="{{ $in('tomador_nome') }}" class="{{ $campo }}"></label>
            <label>CPF / CNPJ<input name="tomador_doc" value="{{ $in('tomador_doc') }}" class="{{ $campo }}" inputmode="numeric"></label>
            <label>E-mail<input name="tomador_email" value="{{ $in('tomador_email') }}" class="{{ $campo }}"></label>
            <label>Telefone<input name="tomador_fone" value="{{ $in('tomador_fone') }}" class="{{ $campo }}"></label>
        </div>
        <details class="mt-3" @if ($in('tomador_logradouro')) open @endif><summary class="cursor-pointer text-navy">Endereço do tomador (opcional)</summary>
            <p class="mt-1 text-xs text-slate-500">Só é enviado se logradouro, número, bairro, CEP e código IBGE do município estiverem preenchidos.</p>
            <div class="mt-2 grid gap-3 sm:grid-cols-4">
                <label class="sm:col-span-2">Logradouro<input name="tomador_logradouro" value="{{ $in('tomador_logradouro') }}" class="{{ $campo }}"></label>
                <label>Número<input name="tomador_numero" value="{{ $in('tomador_numero') }}" class="{{ $campo }}"></label>
                <label>Complemento<input name="tomador_complemento" value="{{ $in('tomador_complemento') }}" class="{{ $campo }}"></label>
                <label>Bairro<input name="tomador_bairro" value="{{ $in('tomador_bairro') }}" class="{{ $campo }}"></label>
                <label>CEP<input name="tomador_cep" value="{{ $in('tomador_cep') }}" class="{{ $campo }}"></label>
                <label>Cód. IBGE do município<input name="tomador_cod_municipio" value="{{ $in('tomador_cod_municipio') }}" class="{{ $campo }}" placeholder="4205407"></label>
            </div></details>
    </section>
    <section class="rounded-2xl border border-slate-200 bg-white p-5">
        <h2 class="font-semibold text-navy">Serviço</h2>
        <div class="mt-3 grid gap-3 sm:grid-cols-3">
            <label>Competência<input type="date" name="competencia" value="{{ $in('competencia') }}" max="{{ date('Y-m-d') }}" required class="{{ $campo }}"></label>
            <label>Código de tributação nacional<input name="c_trib_nac" value="{{ $in('c_trib_nac') }}" required maxlength="6" class="{{ $campo }}"><span class="text-xs text-slate-400">6 dígitos, ex.: 041501 = Psicanálise</span></label>
            <label>Valor do serviço (R$)<input name="valor" value="{{ $in('valor') }}" required inputmode="decimal" placeholder="200,00" class="{{ $campo }}"></label>
            <label class="sm:col-span-3">Descrição do serviço<textarea name="descricao" rows="3" required class="{{ $campo }}">{{ $in('descricao') }}</textarea></label>
        </div>
        <p class="mt-3 text-xs text-slate-500">ISSQN: operação tributável, não retido · {{ $cfg->op_simp_nac == 3 ? 'Simples Nacional (ME/EPP)' : 'regime conforme a configuração' }} · Série {{ $cfg->serie }}, próxima DPS nº {{ $cfg->proximo_numero }}.</p>
    </section>
    <button class="rounded-full bg-gold-grad px-8 py-3 font-semibold text-navy-900" onclick="return confirm('Emitir a NFS-e agora? @if ($cfg->ambiente == 1)Em PRODUÇÃO a nota tem valor fiscal.@else(homologação)@endif')">Emitir NFS-e</button>
    <a href="{{ route('fiscal.index') }}" class="ml-3 text-navy underline">Voltar</a>
</form>
@endsection
