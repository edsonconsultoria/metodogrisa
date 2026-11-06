<?php

namespace App\Services\Etapas;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class Cronograma
{
    public function aulas(array $etapas): Collection
    {
        return DB::table('104_cronograma as c')
            ->leftJoin('104_turmas as t', 't.id', '=', 'c.turma')
            ->leftJoin('104_professores as p1', 'p1.id', '=', 'c.professor_1')
            ->leftJoin('104_professores as p2', 'p2.id', '=', 'c.professor_2')
            ->leftJoin('104_professores as p3', 'p3.id', '=', 'c.professor_3')
            ->leftJoin('104_professores as p4', 'p4.id', '=', 'c.professor_4')
            ->whereIn('c.etapa', $etapas)->orderBy('c.data')->orderBy('c.inicio')
            ->select('c.*', 't.nome as turma_nome', 'p1.apelido as prof1', 'p2.apelido as prof2', 'p3.apelido as prof3', 'p4.apelido as prof4')->get();
    }

    public function agendas(array $etapas): array
    {
        $agendas = [];
        foreach ($this->aulas($etapas) as $aula) {
            if (! $aula->data || $aula->data === '0000-00-00' || ! $aula->inicio || ! $aula->termino) {
                continue;
            }
            $inicio = CarbonImmutable::parse($aula->data.' '.$aula->inicio, 'America/Sao_Paulo');
            $fim = CarbonImmutable::parse($aula->data.' '.$aula->termino, 'America/Sao_Paulo');
            if ($fim->lessThanOrEqualTo($inicio)) {
                continue;
            }
            $professores = implode('/', array_filter([$aula->prof1, $aula->prof2, $aula->prof3, $aula->prof4]));
            $titulo = implode(' - ', array_filter([$aula->turma_nome, $professores, trim((string) $aula->aula)]));
            $agendas[$aula->etapa][] = 'https://calendar.google.com/calendar/u/0/r/eventedit?'.http_build_query([
                'text' => $titulo,
                'dates' => $inicio->format('Ymd\THis').'/'.$fim->format('Ymd\THis'),
                'ctz' => 'America/Sao_Paulo',
            ], '', '&', PHP_QUERY_RFC3986);
        }

        return $agendas;
    }
}
