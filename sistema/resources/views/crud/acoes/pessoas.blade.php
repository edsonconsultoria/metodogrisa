<form method="POST" action="{{ route('pessoas.acesso', $id) }}" onsubmit="return confirm('Gerar uma nova senha e enviar por e-mail para esta pessoa?')">@csrf<button class="rounded-full border border-navy px-5 py-2 text-sm font-semibold text-navy">Enviar acesso por e-mail</button></form>

@if (auth()->user()->ehAdmin() && in_array(strtoupper((string) $l->perfil), ['ALUNO', 'ADMIN', 'SUPERADMIN'], true))
<a href="{{ route('pessoas.whatsapp', $id) }}" class="rounded-full border border-emerald-700 px-5 py-2 text-sm font-semibold text-emerald-700">Enviar senha por WhatsApp</a>
@endif
