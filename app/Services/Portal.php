<?php

namespace App\Services;

use App\Models\Pessoa;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Consultas do portal sobre as tabelas legadas do EAD (104_*). Alunos só enxergam as próprias turmas ativas.
 */
class Portal
{
    public static function turmaIds(Pessoa $u): array
    {
        if ($u->ehEquipe()) {
            return DB::table('104_turmas')->pluck('id')->all();
        }

        return DB::table('104_alunos')
            ->where('aluno', $u->id)
            ->where(fn ($q) => $q->where('status', 'Ativo')->orWhere('status', '')->orWhereNull('status'))
            ->pluck('turma')->unique()->values()->all();
    }

    public static function turmas(Pessoa $u): Collection
    {
        return DB::table('104_turmas')->whereIn('id', self::turmaIds($u))
            ->orderByDesc('inicio')->orderByDesc('nome')->get();
    }

    public static function aulas(array $turmaIds): Builder
    {
        return DB::table('104_cronograma as c')
            ->leftJoin('104_etapas as e', 'e.id', '=', 'c.etapa')
            ->leftJoin('104_etapas_turmas as et', fn ($j) => $j->on('et.etapa', '=', 'c.etapa')->on('et.turma', '=', 'c.turma'))
            ->leftJoin('104_turmas as t', 't.id', '=', 'c.turma')
            ->leftJoin('104_professores as p1', 'p1.id', '=', 'c.professor_1')
            ->leftJoin('104_professores as p2', 'p2.id', '=', 'c.professor_2')
            ->leftJoin('104_professores as p3', 'p3.id', '=', 'c.professor_3')
            ->leftJoin('104_professores as p4', 'p4.id', '=', 'c.professor_4')
            ->whereIn('c.turma', $turmaIds ?: [0])
            ->select([
                'c.id', 'c.etapa', 'c.turma', 'c.data', 'c.inicio', 'c.termino', 'c.aula', 'c.arquivos', 'c.link_para_aula', 'c.sem_video',
                't.nome as turma_nome', 'e.nome as etapa_nome', 'et.etapa_da_turma', 'et.link_zoom_dia_1', 'et.link_zoom_dia_2', 'et.link_ead',
                'p1.apelido as prof1', 'p2.apelido as prof2', 'p3.apelido as prof3', 'p4.apelido as prof4',
            ]);
    }

    /** Estado de uma aula para exibição: gravada, agendada, em_breve (já aconteceu, sem gravação) ou sem_video. */
    public static function estado(object $aula): string
    {
        $link = trim((string) $aula->link_para_aula);
        if ($link !== '') {
            return 'gravada';
        }
        if ($aula->sem_video === '1') {
            return 'sem_video';
        }
        $data = $aula->data && $aula->data !== '0000-00-00' ? $aula->data : null;

        return ($data && $data >= date('Y-m-d')) ? 'agendada' : 'em_breve';
    }

    public static function professores(object $aula): string
    {
        return collect([$aula->prof1, $aula->prof2, $aula->prof3, $aula->prof4])->filter()->implode(', ');
    }

    public static function tituloEtapa(object $aula): string
    {
        return trim((string) ($aula->etapa_da_turma ?: $aula->etapa_nome)) ?: 'Sem etapa';
    }

    /** Janela de realização da prova (início e término como timestamps). */
    public static function janelaProva(object $prova): array
    {
        return [strtotime($prova->data.' '.$prova->inicio), strtotime($prova->data.' '.$prova->termino)];
    }
}
