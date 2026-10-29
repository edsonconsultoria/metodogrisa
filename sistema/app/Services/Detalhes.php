<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/** Blocos extras da página de detalhe de alguns módulos (listas relacionadas e ações). */
class Detalhes
{
    public function para(array $m, object $l): ?array
    {
        return match ($m['detalhe'] ?? null) {
            'turma' => $this->turma($l),
            'questao' => ['tipo' => 'questao', 'opcoes' => DB::table('104_questoes_opcoes')->where('questao', $l->id)->orderBy('id')->get()],
            'prova' => $this->prova($l),
            'modelo' => $this->modelo($l),
            'pedido' => $this->pedido($l),
            default => null,
        };
    }

    private function turma(object $l): array
    {
        return [
            'tipo' => 'turma',
            'alunos' => DB::table('104_alunos as a')->join('101_pessoas as p', 'p.id', '=', 'a.aluno')->where('a.turma', $l->id)->orderBy('p.nome')->select('a.id as vinculo', 'a.status', 'a.tipo', 'p.id as pessoa', 'p.nome', 'p.email', 'p.fone_1')->get(),
            'disciplinas' => DB::table('104_turmas_disciplinas as td')->leftJoin('104_disciplinas as d', 'd.id', '=', 'td.disciplina')->where('td.turma', $l->id)->select('td.id', 'd.nome', 'td.carga_horaria')->get(),
            'provas' => DB::table('104_provas')->where('turma', $l->id)->orderByDesc('data')->get(),
            'aulas' => DB::table('104_cronograma')->where('turma', $l->id)->count(),
        ];
    }

    private function prova(object $l): array
    {
        $alunos = DB::table('104_provas_alunos as pa')->join('101_pessoas as p', 'p.id', '=', 'pa.aluno')->where('pa.prova', $l->id)->orderBy('p.nome')->select('pa.*', 'p.nome')->get();

        return [
            'tipo' => 'prova',
            'questoes' => DB::table('104_provas_questoes as pq')->join('104_questoes as q', 'q.id', '=', 'pq.questao')->where('pq.prova', $l->id)->orderBy('pq.id')->select('pq.id as vinculo', 'q.id', 'q.enunciado')->get(),
            'alunos' => $alunos,
            'media' => $alunos->where('concluida', 1)->avg('nota'),
            'turma_alunos' => DB::table('104_alunos')->where('turma', $l->turma)->count(),
        ];
    }

    private function modelo(object $l): array
    {
        return [
            'tipo' => 'modelo',
            'variaveis' => DB::table('104_documentos_modelos_variaveis')->where('modelo_id', $l->id)->orderBy('variavel')->get(),
            'gerados' => DB::table('104_documentos_gerados')->where('modelo_id', $l->id)->orderByDesc('id')->limit(15)->get(),
        ];
    }

    private function pedido(object $l): array
    {
        return ['tipo' => 'pedido', 'itens' => DB::table('site_pedido_itens')->where('pedido_id', $l->id)->get(), 'subtotal' => (float) DB::table('site_pedido_itens')->where('pedido_id', $l->id)->selectRaw('SUM(preco*quantidade) as t')->value('t')];
    }
}
