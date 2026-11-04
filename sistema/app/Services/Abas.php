<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Abas da página de edição, como no sistema legado (index.php?m=etapas&a=form&id=151&tab=dados).
 * Cada aba tem chave, rótulo e (opcional) contagem; os dados só são carregados para a aba ativa.
 */
class Abas
{
    /** Módulos que têm abas além de "Dados" e as abas de cada um. */
    private const MAPA = [
        'etapas' => ['turmas' => 'Turmas', 'aulas' => 'Aulas'],
        'etapas_turmas' => ['aulas' => 'Aulas'],
        'turmas' => ['alunos' => 'Alunos', 'disciplinas' => 'Disciplinas', 'etapas' => 'Etapas'],
        'pessoas' => ['aluno' => 'Aluno (matrículas)'],
        'alunos' => ['notas' => 'Notas'],
        'documentos_modelos' => ['documentos' => 'Documentos gerados'],
    ];

    /** @return array<string, array{rotulo: string, n: int|null}> */
    public static function lista(string $slug, ?int $id, ?object $l): array
    {
        $abas = ['dados' => ['rotulo' => 'Dados', 'n' => null]];
        if (! $id || ! $l || ! isset(self::MAPA[$slug])) {
            return $abas;
        }
        foreach (self::MAPA[$slug] as $k => $rotulo) {
            $abas[$k] = ['rotulo' => $rotulo, 'n' => self::contar($slug, $k, $id, $l)];
        }

        return $abas;
    }

    private static function contar(string $slug, string $aba, int $id, object $l): int
    {
        return match ("$slug.$aba") {
            'etapas.turmas' => DB::table('104_cronograma')->where('etapa', $id)->distinct()->count('turma'),
            'etapas.aulas' => DB::table('104_cronograma')->where('etapa', $id)->count(),
            'etapas_turmas.aulas' => DB::table('104_cronograma')->where('etapa', $l->etapa)->where('turma', $l->turma)->count(),
            'turmas.alunos' => DB::table('104_alunos')->where('turma', $id)->count(),
            'turmas.disciplinas' => DB::table('104_turmas_disciplinas')->where('turma', $id)->count(),
            'turmas.etapas' => DB::table('104_etapas_turmas')->where('turma', $id)->count(),
            'pessoas.aluno' => DB::table('104_alunos')->where('aluno', $id)->count(),
            'alunos.notas' => DB::table('104_turmas_notas')->where('aluno', $l->aluno)->count(),
            'documentos_modelos.documentos' => DB::table('104_documentos_gerados')->where('modelo_id', $id)->count(),
            default => 0,
        };
    }

    /** Dados da aba ativa. */
    public static function dados(string $slug, string $aba, int $id, object $l): array
    {
        $aulas = fn ($q) => $q->leftJoin('104_professores as p1', 'p1.id', '=', 'c.professor_1')->leftJoin('104_professores as p2', 'p2.id', '=', 'c.professor_2')
            ->leftJoin('104_professores as p3', 'p3.id', '=', 'c.professor_3')->leftJoin('104_professores as p4', 'p4.id', '=', 'c.professor_4')
            ->orderBy('c.data')->orderBy('c.inicio')
            ->select('c.*', 'p1.apelido as prof1', 'p2.apelido as prof2', 'p3.apelido as prof3', 'p4.apelido as prof4');

        return match ("$slug.$aba") {
            'etapas.turmas' => ['turmas' => DB::table('104_turmas as t')->join('104_cronograma as c', 'c.turma', '=', 't.id')->where('c.etapa', $id)->groupBy('t.id', 't.nome')->orderBy('t.nome')->select('t.id', 't.nome', DB::raw('COUNT(c.id) as qtd_aulas'))->get()],
            'etapas.aulas' => ['aulas' => $aulas(DB::table('104_cronograma as c')->leftJoin('104_turmas as t', 't.id', '=', 'c.turma')->where('c.etapa', $id)->addSelect('t.nome as turma_nome'))->get()],
            'etapas_turmas.aulas' => ['aulas' => $aulas(DB::table('104_cronograma as c')->where('c.etapa', $l->etapa)->where('c.turma', $l->turma))->get()],
            'turmas.alunos' => ['alunos' => DB::table('104_alunos as a')->join('101_pessoas as p', 'p.id', '=', 'a.aluno')->where('a.turma', $id)->orderBy('p.nome')->select('a.id as vinculo', 'a.status', 'a.tipo', 'a.emitido_cert_metodo_grisa', 'a.emitido_cert_universidade', 'p.id as pessoa', 'p.nome', 'p.fone_1', 'p.email')->get()],
            'turmas.disciplinas' => ['disciplinas' => DB::table('104_turmas_disciplinas as td')->leftJoin('104_disciplinas as d', 'd.id', '=', 'td.disciplina')->leftJoin('104_professores as pr', 'pr.id', '=', 'td.professor')->where('td.turma', $id)->orderBy('d.nome')->select('td.id', 'd.nome', 'td.carga_horaria', 'pr.apelido as professor')->get()],
            'turmas.etapas' => ['etapas' => DB::table('104_etapas_turmas as et')->leftJoin('104_etapas as e', 'e.id', '=', 'et.etapa')->where('et.turma', $id)->orderByDesc('e.dia_1')->select('et.id', 'et.etapa', 'e.nome as etapa_nome', 'et.etapa_da_turma', 'et.link_ead')->get()],
            'pessoas.aluno' => ['matriculas' => DB::table('104_alunos as a')->join('104_turmas as t', 't.id', '=', 'a.turma')->where('a.aluno', $id)->orderByDesc('t.inicio')->select('a.id', 'a.status', 'a.tipo', 't.nome as turma_nome', 't.id as turma')->get()],
            'alunos.notas' => ['notas' => DB::table('104_turmas_notas as tn')->leftJoin('104_disciplinas as d', 'd.id', '=', 'tn.disciplina')->leftJoin('104_turmas as t', 't.id', '=', 'tn.turma')->where('tn.aluno', $l->aluno)->orderBy('d.id')->select('tn.id', 'd.nome as disciplina_nome', 't.nome as turma_nome', 'tn.nota')->get()],
            'documentos_modelos.documentos' => ['gerados' => DB::table('104_documentos_gerados as g')->leftJoin('101_pessoas as p', 'p.id', '=', 'g.pessoa_id')->where('g.modelo_id', $id)->orderByDesc('g.id')->select('g.id', 'g.titulo', 'p.nome as pessoa', 'g.created_at')->get()],
            default => [],
        };
    }

    /** Dados extras exibidos na própria aba "Dados" (ex.: variáveis do modelo de documento). */
    public static function extrasDados(string $slug, int $id): array
    {
        return $slug === 'documentos_modelos'
            ? ['variaveis' => DB::table('104_documentos_modelos_variaveis')->where('modelo_id', $id)->orderBy('variavel')->get()]
            : [];
    }
}
