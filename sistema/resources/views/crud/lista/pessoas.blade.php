@if (auth()->user()->ehAdmin() && in_array(strtoupper((string) $l->perfil), ['ALUNO', 'ADMIN', 'SUPERADMIN'], true))
    <a href="{{ route('pessoas.whatsapp', $id) }}" class="text-emerald-700 hover:text-emerald-800">Enviar senha por WhatsApp</a>
@endif
