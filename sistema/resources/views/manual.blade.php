@extends('layouts.admin')
@section('title', 'Manual')
@section('conteudo')
<h1 class="font-serif text-3xl font-semibold text-navy">Manual do sistema</h1>
<div class="mt-6 grid gap-5 md:grid-cols-2">
@foreach ([
 ['Cadastros', 'Pessoas (alunos, professores, administradores) e interessados. Em "Pessoas" você define login, senha e perfil; use "Enviar acesso por e-mail" para entregar a senha ao aluno.'],
 ['Cursos', 'Turmas, etapas, aulas (cronograma), professores e disciplinas. Na turma, vincule alunos e disciplinas. Em "Etapas por turma", gere as aulas automaticamente e depois complete professores, link da gravação e materiais.'],
 ['Provas', 'Cadastre questões e alternativas (marque a correta), monte a prova, vincule os alunos da turma e acompanhe as notas. Use ★ para liberar um aluno fora do horário e ↺ para reabrir a prova.'],
 ['Documentos', 'Crie modelos .docx com variáveis @{{nome}}, @{{cpf}} etc. ou em HTML, e gere para uma pessoa ou para a turma toda.'],
 ['Financeiro', 'Contas, categorias e lançamentos. O dashboard mostra saldo, vencidos e próximos vencimentos; use "baixar" para marcar como pago.'],
 ['Marketing', 'Crie a campanha em "Mailling", escolha os destinatários e envie pela fila (lotes de 30). Listas dinâmicas usam consultas SELECT.'],
 ['Site e Loja', 'Produtos da loja (preço, foto, estoque, destaque), pedidos (status, frete, rastreio e aviso por e-mail) e os contatos/inscrições vindos do site.'],
 ['Sistema', 'Log de atividades e backup do banco (somente superadministrador).'],
] as [$t, $d])<div class="rounded-2xl border border-slate-200 bg-white p-6"><h2 class="font-serif text-xl font-semibold text-navy">{{ $t }}</h2><p class="mt-2 text-sm leading-relaxed text-slate-600">{{ $d }}</p></div>@endforeach
</div>
@endsection
