@extends('layouts.admin')
@section('title', 'Fila de envio')
@section('conteudo')
<div class="flex flex-wrap items-center justify-between gap-3"><h1 class="font-serif text-3xl font-semibold text-navy">Fila de envio</h1>
    <form method="POST" action="{{ route('mailling.processar') }}">@csrf<button @disabled(! $pendentes) class="rounded-full bg-gold-grad px-6 py-2.5 text-sm font-semibold text-navy-900 shadow disabled:opacity-40">Enviar próximo lote (30)</button></form></div>
<div class="mt-5 grid gap-4 sm:grid-cols-2"><div class="rounded-2xl bg-white p-5"><p class="text-xs uppercase text-slate-400">Pendentes</p><p class="font-serif text-3xl font-bold text-gold-700">{{ $pendentes }}</p></div><div class="rounded-2xl bg-white p-5"><p class="text-xs uppercase text-slate-400">Enviados</p><p class="font-serif text-3xl font-bold text-emerald-700">{{ $enviados }}</p></div></div>
<p class="mt-3 text-xs text-slate-400">Dica: para envio automático, agende no cron do servidor: <code>php artisan mailling:processar</code></p>
<table class="mt-5 w-full overflow-hidden rounded-2xl border border-slate-200 bg-white text-sm"><thead class="bg-slate-50 text-left text-xs uppercase text-slate-400"><tr><th class="p-3">E-mail</th><th>Assunto</th><th>Enviado em</th></tr></thead><tbody>@foreach ($ultimos as $e)<tr class="border-t border-slate-100"><td class="p-3">{{ $e->email }}</td><td>{{ $e->titulo }}</td><td>{{ $e->enviado ? date('d/m/Y H:i', strtotime($e->enviado)) : 'na fila' }}</td></tr>@endforeach</tbody></table>
@endsection
