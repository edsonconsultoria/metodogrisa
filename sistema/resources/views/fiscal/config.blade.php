@extends('layouts.admin')
@section('title', 'Configuração fiscal')
@section('conteudo')
@php($campo = 'mt-1 w-full rounded-xl border border-slate-300 px-3 py-2 text-ink focus:border-gold-600 focus:outline-none focus:ring-2 focus:ring-gold-500/40')
<div class="flex flex-wrap items-center justify-between gap-3"><h1 class="font-serif text-3xl font-semibold text-navy">Configuração fiscal</h1><a href="{{ route('fiscal.index') }}" class="text-sm text-navy underline">← Notas fiscais</a></div>
@if (! $instalado)
    <section class="mt-5 rounded-2xl border border-slate-200 bg-white p-5 text-sm"><p>O módulo fiscal ainda não foi instalado neste banco (cria as tabelas <code>nf_config</code> e <code>nf_notas</code>, sem alterar as existentes).</p>
        @if (auth()->user()->perfil === 'SUPERADMIN')<form method="POST" action="{{ route('fiscal.instalar') }}" class="mt-3">@csrf<button class="rounded-full bg-gold-grad px-6 py-2 font-semibold text-navy-900">Instalar módulo fiscal</button></form>@else<p class="mt-2 text-slate-500">Peça ao superadministrador para instalar.</p>@endif</section>
@else
@php($c = old() ? (object) old() : $cfg)
<section class="mt-5 rounded-2xl border border-slate-200 bg-white p-5 text-sm">
    <h2 class="font-semibold text-navy">Certificado digital A1 (e-CNPJ)</h2>
    @if ($cfg->certificado)<p class="mt-2 text-emerald-700">✔ {{ $cfg->certificado_titular }} — válido até {{ date('d/m/Y', strtotime($cfg->certificado_validade)) }}</p>@else<p class="mt-2 text-red-700">Nenhum certificado enviado. A emissão exige o e-CNPJ do prestador (arquivo .pfx/.p12).</p>@endif
    <form method="POST" action="{{ route('fiscal.certificado') }}" enctype="multipart/form-data" class="mt-3 flex flex-wrap items-end gap-3">@csrf
        <label>Arquivo .pfx<input type="file" name="pfx" accept=".pfx,.p12" required class="mt-1 block text-sm"></label>
        <label>Senha<input type="password" name="senha" required autocomplete="off" class="{{ $campo }}"></label>
        <button class="rounded-full bg-navy px-6 py-2 font-semibold text-white">Enviar certificado</button>
    </form>
    <p class="mt-2 text-xs text-slate-500">O arquivo e a senha ficam criptografados no banco (chave da aplicação) e só são usados para assinar e autenticar na API nacional.</p>
</section>
<form method="POST" action="{{ route('fiscal.salvar') }}" class="mt-6 space-y-6 text-sm">@csrf
    <section class="rounded-2xl border border-slate-200 bg-white p-5"><h2 class="font-semibold text-navy">Prestador</h2>
        <div class="mt-3 grid gap-3 sm:grid-cols-4">
            <label>CNPJ<input name="cnpj" value="{{ $c->cnpj }}" class="{{ $campo }}"></label>
            <label class="sm:col-span-3">Razão social<input name="razao_social" value="{{ $c->razao_social }}" class="{{ $campo }}"></label>
            <label>Inscrição municipal<input name="inscricao_municipal" value="{{ $c->inscricao_municipal }}" class="{{ $campo }}"></label>
            <label>Telefone<input name="fone" value="{{ $c->fone }}" class="{{ $campo }}"></label>
            <label class="sm:col-span-2">E-mail<input name="email" value="{{ $c->email }}" class="{{ $campo }}"></label>
            <label class="sm:col-span-2">Logradouro<input name="logradouro" value="{{ $c->logradouro }}" class="{{ $campo }}"></label>
            <label>Número<input name="numero" value="{{ $c->numero }}" class="{{ $campo }}"></label>
            <label>Complemento<input name="complemento" value="{{ $c->complemento }}" class="{{ $campo }}"></label>
            <label>Bairro<input name="bairro" value="{{ $c->bairro }}" class="{{ $campo }}"></label>
            <label>CEP<input name="cep" value="{{ $c->cep }}" class="{{ $campo }}"></label>
            <label>Município<input name="municipio" value="{{ $c->municipio }}" class="{{ $campo }}"></label>
            <label>UF<input name="uf" value="{{ $c->uf }}" maxlength="2" class="{{ $campo }}"></label>
            <label>Cód. IBGE do município<input name="cod_municipio" value="{{ $c->cod_municipio }}" class="{{ $campo }}"></label>
        </div></section>
    <section class="rounded-2xl border border-slate-200 bg-white p-5"><h2 class="font-semibold text-navy">Tributação e numeração</h2>
        <div class="mt-3 grid gap-3 sm:grid-cols-4">
            <label>Simples Nacional<select name="op_simp_nac" class="{{ $campo }}">@foreach ([1 => 'Não optante', 2 => 'Optante — MEI', 3 => 'Optante — ME/EPP'] as $k => $t)<option value="{{ $k }}" @selected($c->op_simp_nac == $k)>{{ $t }}</option>@endforeach</select></label>
            <label>Apuração dos tributos (SN)<select name="reg_ap_trib_sn" class="{{ $campo }}">@foreach ([1 => 'Federais e municipal pelo SN', 2 => 'Federais pelo SN, ISSQN fora', 3 => 'Federais e municipal fora do SN'] as $k => $t)<option value="{{ $k }}" @selected($c->reg_ap_trib_sn == $k)>{{ $t }}</option>@endforeach</select></label>
            <label>Regime especial<select name="reg_esp_trib" class="{{ $campo }}">@foreach ([0 => 'Nenhum', 1 => 'Ato cooperado', 2 => 'Estimativa', 3 => 'Sociedade de profissionais', 4 => 'Cooperativa', 5 => 'MEI (ME/EPP)', 6 => 'ME/EPP sociedade'] as $k => $t)<option value="{{ $k }}" @selected($c->reg_esp_trib == $k)>{{ $t }}</option>@endforeach</select></label>
            <label>Ambiente<select name="ambiente" class="{{ $campo }}"><option value="2" @selected($c->ambiente == 2)>Homologação (sem valor fiscal)</option><option value="1" @selected($c->ambiente == 1)>Produção</option></select></label>
            <label>Série da DPS<input name="serie" value="{{ $c->serie }}" class="{{ $campo }}"></label>
            <label>Próximo nº da DPS<input name="proximo_numero" value="{{ $c->proximo_numero }}" class="{{ $campo }}"></label>
            <label>Cód. tributação nacional padrão<input name="c_trib_nac" value="{{ $c->c_trib_nac }}" class="{{ $campo }}"></label>
            <label>Descrição padrão<input name="descricao_padrao" value="{{ $c->descricao_padrao }}" class="{{ $campo }}"></label>
            <label>Tributos aprox. federais (%)<input name="p_trib_fed" value="{{ $c->p_trib_fed }}" class="{{ $campo }}"></label>
            <label>Tributos aprox. estaduais (%)<input name="p_trib_est" value="{{ $c->p_trib_est }}" class="{{ $campo }}"></label>
            <label>Tributos aprox. municipais (%)<input name="p_trib_mun" value="{{ $c->p_trib_mun }}" class="{{ $campo }}"></label>
        </div>
        <p class="mt-3 text-xs text-slate-500">Série: para emissão por sistema próprio (API) o Sefin Nacional só aceita séries de <strong>1 a 49999</strong>; a série 70000 é do Emissor Web do portal (erro E0010). Use, por exemplo, série <strong>1</strong> com próximo nº <strong>1</strong> — a numeração é separada da do portal. Teste sempre em <strong>homologação</strong> antes de usar produção.</p>
    </section>
    <button class="rounded-full bg-gold-grad px-8 py-3 font-semibold text-navy-900">Salvar configuração</button>
</form>
@endif
@endsection
