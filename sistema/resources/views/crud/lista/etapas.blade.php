<a href="{{ route('etapas.cronograma', $id) }}" class="text-navy hover:text-gold-700">Cronograma (grade)</a>
<button type="button" data-agenda='@json($agendas[$id] ?? [])' class="text-navy hover:text-gold-700"
    onclick="const urls = JSON.parse(this.dataset.agenda); if (!urls.length) { alert('Nenhum agendamento encontrado para gerar a agenda.'); } else if (confirm('Isso abrirá ' + urls.length + ' aba(s) com eventos no Google Agenda. Deseja continuar?')) { urls.forEach(url => window.open(url, '_blank', 'noopener,noreferrer')); }">Gerar agenda</button>
@unless ($ro)
    <button type="submit" form="copiar-etapa-{{ $id }}" class="text-navy hover:text-gold-700">Copiar</button>
    <button type="submit" form="excluir-etapa-{{ $id }}" class="text-red-600 hover:text-red-700">Excluir</button>
@endunless
