<?php

namespace App\Services\Cronograma;

use DOMDocument;
use DOMElement;
use DOMXPath;
use RuntimeException;
use ZipArchive;

/**
 * Lê o Word de cronograma da coordenação: um quadro por dia ("Sábado – 07 de novembro de 2026"),
 * com uma ou mais turmas lado a lado (Tema + Prof.) e uma linha por horário.
 */
class LeitorWord
{
    private const MESES = ['janeiro' => 1, 'fevereiro' => 2, 'marco' => 3, 'abril' => 4, 'maio' => 5, 'junho' => 6, 'julho' => 7, 'agosto' => 8, 'setembro' => 9, 'outubro' => 10, 'novembro' => 11, 'dezembro' => 12];

    /** @return array{turmas: array<int, array{rotulo: string, encontro: string}>, aulas: array<int, array<string, mixed>>, avisos: array<int, string>} */
    public function ler(string $caminho): array
    {
        $zip = new ZipArchive;
        if ($zip->open($caminho) !== true || ($xml = $zip->getFromName('word/document.xml')) === false) {
            throw new RuntimeException('Arquivo inválido: envie um documento Word (.docx).');
        }
        $zip->close();

        $dom = new DOMDocument;
        if (! @$dom->loadXML($xml, LIBXML_NONET | LIBXML_NOWARNING)) {
            throw new RuntimeException('Não foi possível ler o conteúdo do documento.');
        }
        $xp = new DOMXPath($dom);
        $xp->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

        $turmas = [];
        $aulas = [];
        $avisos = [];
        $data = null;

        foreach ($xp->query('/w:document/w:body/*') as $no) {
            if ($no->localName === 'p') {
                $d = $this->data($this->textoParagrafo($xp, $no));
                if ($d) {
                    $data = $d;
                }
            } elseif ($no->localName === 'tbl') {
                $this->tabela($xp, $no, $data, $turmas, $aulas, $avisos);
            }
        }
        if (! $aulas) {
            throw new RuntimeException('Nenhuma aula encontrada. Confira se o documento segue o modelo (um quadro por dia, com Horários, Tema e Prof.).');
        }

        return ['turmas' => array_values($turmas), 'aulas' => $aulas, 'avisos' => $avisos];
    }

    private function tabela(DOMXPath $xp, DOMElement $tbl, ?string $data, array &$turmas, array &$aulas, array &$avisos): void
    {
        $linhas = [];
        foreach ($xp->query('./w:tr', $tbl) as $tr) {
            $cel = [];
            foreach ($xp->query('./w:tc', $tr) as $tc) {
                $ps = [];
                foreach ($xp->query('./w:p', $tc) as $p) {
                    $t = $this->textoParagrafo($xp, $p);
                    if ($t !== '') {
                        $ps[] = $t;
                    }
                }
                $cel[] = $this->limpa(implode(' ', $ps));
            }
            $linhas[] = $cel;
        }

        // cabeçalho: células "Turma 2026 6º encontro" (nas 2 primeiras linhas)
        $dia = [];
        foreach (array_slice($linhas, 0, 2) as $cel) {
            foreach ($cel as $c) {
                if (preg_match('/turma|encontro/i', $c) && ! preg_match('/^hor[aá]rios?$/i', $c)) {
                    $enc = preg_match('/\d+\s*[ºo°ª]?\s*encontro/iu', $c, $m) ? $this->limpa($m[0]) : '';
                    $rot = $this->limpa(trim(str_replace($m[0] ?? '', '', $c)));
                    $dia[] = ['rotulo' => $rot !== '' ? $rot : $c, 'encontro' => $enc];
                }
            }
        }
        if (! $dia) {
            return;
        }
        if (! $data) {
            $avisos[] = 'Há um quadro sem a data do dia acima dele; ele foi ignorado.';

            return;
        }
        $idx = [];
        foreach ($dia as $t) {
            $k = $this->norm($t['rotulo']);
            if (! isset($turmas[$k])) {
                $turmas[$k] = $t;
            } elseif ($turmas[$k]['encontro'] === '' && $t['encontro'] !== '') {
                $turmas[$k]['encontro'] = $t['encontro'];
            }
            $idx[] = $k;
        }
        $chaves = array_keys($turmas);

        foreach ($linhas as $cel) {
            if (! $cel || ! preg_match_all('/(\d{1,2})\s*[:h.]\s*(\d{2})/u', $cel[0], $h) || count($h[0]) < 2) {
                continue;
            }
            $ini = sprintf('%02d:%s', $h[1][0], $h[2][0]);
            $fim = sprintf('%02d:%s', $h[1][1], $h[2][1]);
            $resto = array_slice($cel, 1);
            if (count($resto) < 2 * count($idx)) {
                $avisos[] = "Linha $ini–$fim de ".date('d/m/Y', strtotime($data)).' tem menos colunas que o esperado (células mescladas?); confira.';
            }
            foreach ($idx as $i => $k) {
                $tema = $resto[2 * $i] ?? '';
                $prof = $resto[2 * $i + 1] ?? '';
                if ($tema === '') {
                    continue;
                }
                $aulas[] = [
                    'turma' => array_search($k, $chaves, true), 'data' => $data, 'inicio' => $ini, 'termino' => $fim,
                    'tema' => $tema, 'profs' => array_slice($this->professores($prof), 0, 4),
                ];
            }
        }
    }

    /** @return array<int, string> */
    private function professores(string $s): array
    {
        $partes = preg_split('/\s*(?:\/|,|;|&|\+|\se\s)\s*/u', $s) ?: [];

        return array_values(array_filter(array_map([$this, 'limpa'], $partes), fn ($p) => $p !== ''));
    }

    private function textoParagrafo(DOMXPath $xp, DOMElement $p): string
    {
        $t = '';
        foreach ($xp->query('.//w:t', $p) as $n) {
            $t .= $n->textContent;
        }

        return $this->limpa($t);
    }

    private function data(string $t): ?string
    {
        if (preg_match('/(\d{1,2})\s+de\s+([[:alpha:]çÇ]+)\s+de\s+(\d{4})/iu', $t, $m)) {
            $mes = self::MESES[$this->norm($m[2])] ?? null;
            if ($mes && checkdate($mes, (int) $m[1], (int) $m[3])) {
                return sprintf('%04d-%02d-%02d', $m[3], $mes, $m[1]);
            }
        }

        return null;
    }

    private function limpa(string $s): string
    {
        return trim(preg_replace('/\s+/u', ' ', str_replace("\u{00A0}", ' ', $s)));
    }

    public static function norm(string $s): string
    {
        $s = \Illuminate\Support\Str::ascii($s);

        return trim(preg_replace('/[^a-z0-9]+/', ' ', strtolower($s)));
    }
}
