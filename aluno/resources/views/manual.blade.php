@extends('layouts.app')
@section('title', 'Manual do aluno')
@section('conteudo')
<h1 class="font-serif text-3xl font-semibold text-navy">Manual do aluno</h1>
<p class="mt-1 text-slate-500">Bem-vindo(a) ao Portal do Aluno do Método Grisa. Veja como aproveitar cada recurso.</p>
<div class="mt-8 grid gap-5 md:grid-cols-2">
    @foreach ([
        ['Painel', 'Resumo da sua turma: progresso do curso, próximas aulas, gravações recentes e suas provas.', route('painel')],
        ['Aulas', 'Escolha sua turma e assista às gravações organizadas por etapa. Em cada aula você encontra o professor, o horário, os links das aulas ao vivo e os materiais para baixar.', route('aulas.index')],
        ['Cronograma', 'Na página de Aulas, use o filtro "Próximas aulas" para ver as datas e horários das etapas do seu curso.', route('aulas.index', ['mostrar' => 'proximas'])],
        ['Provas', 'As provas ficam disponíveis apenas no horário agendado. As respostas são salvas automaticamente e a nota (0 a 10) aparece assim que você finalizar. A correção detalhada é liberada após o término do horário da prova.', route('provas.index')],
        ['Documentos', 'Apostilas e arquivos disponibilizados para a sua turma.', route('documentos')],
        ['Meus dados e senha', 'Confira seu cadastro e altere sua senha sempre que quiser. Se esquecer a senha, use "Esqueci minha senha" na tela de login.', route('perfil')],
    ] as [$t, $d, $url])
        <a href="{{ $url }}" class="rounded-2xl border border-slate-200 bg-white p-6 transition hover:border-gold-500 hover:shadow-lg">
            <h2 class="font-serif text-xl font-semibold text-navy">{{ $t }}</h2><p class="mt-2 text-sm leading-relaxed text-slate-600">{{ $d }}</p>
        </a>
    @endforeach
</div>
<p class="mt-8 rounded-2xl bg-gold-500/15 p-5 text-sm text-navy">Dúvidas? Fale com a secretaria pelo <a class="font-semibold underline" href="https://wa.me/{{ config('portal.whatsapp') }}">WhatsApp (48) 99133-1345</a>.</p>
@endsection
