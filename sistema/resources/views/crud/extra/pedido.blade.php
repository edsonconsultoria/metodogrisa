<section class="rounded-2xl border border-slate-200 bg-white p-5">
    <h2 class="font-semibold text-navy">Itens do pedido</h2>
    <table class="mt-2 w-full text-sm">@foreach ($x['itens'] as $i)<tr class="border-b border-slate-100"><td class="py-1.5">{{ $i->quantidade }}× {{ \Illuminate\Support\Str::title(mb_strtolower($i->nome)) }}</td><td class="text-right">R$ {{ number_format($i->preco * $i->quantidade, 2, ',', '.') }}</td></tr>@endforeach
        <tr><td class="pt-2 text-slate-500">Subtotal</td><td class="pt-2 text-right">R$ {{ number_format($x['subtotal'], 2, ',', '.') }}</td></tr>
        <tr><td class="text-slate-500">Frete</td><td class="text-right">R$ {{ number_format($l->frete, 2, ',', '.') }}</td></tr>
        <tr class="font-bold text-navy"><td class="pt-1">Total</td><td class="pt-1 text-right">R$ {{ number_format($l->total + $l->frete, 2, ',', '.') }}</td></tr></table>
</section>
<section class="rounded-2xl border border-slate-200 bg-white p-5">
    <h2 class="font-semibold text-navy">Atualizar pedido</h2>
    <form method="POST" action="{{ route('site.pedido', $l->id) }}" class="mt-3 space-y-3 text-sm">@csrf
        <label class="block">Status<select name="status" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">@foreach (['novo' => 'Novo', 'pago' => 'Pago', 'enviado' => 'Enviado', 'entregue' => 'Entregue', 'cancelado' => 'Cancelado'] as $v => $t)<option value="{{ $v }}" @selected($l->status === $v)>{{ $t }}</option>@endforeach</select></label>
        <label class="block">Frete (R$)<input name="frete" value="{{ number_format($l->frete, 2, ',', '') }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></label>
        <label class="block">Código de rastreio<input name="rastreio" value="{{ $l->rastreio }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></label>
        <label class="flex items-center gap-2"><input type="checkbox" name="avisar" value="1"> Avisar o cliente por e-mail</label>
        <button class="rounded-full bg-gold-grad px-5 py-2 font-semibold text-navy-900">Salvar</button>
    </form>
    @if (auth()->user()->ehAdmin() && \Illuminate\Support\Facades\Schema::hasTable('nf_notas'))<a href="{{ route('fiscal.create', ['pedido' => $l->id]) }}" class="mt-3 block text-sm font-semibold text-navy underline">Emitir NFS-e deste pedido</a>@endif
    <a href="https://wa.me/55{{ preg_replace('/\D/', '', $l->telefone) }}" target="_blank" rel="noopener" class="mt-3 inline-block text-sm text-emerald-700 underline">Chamar no WhatsApp</a>
</section>
