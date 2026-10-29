<?php

namespace App\Services;

use App\Support\ConsultaSegura;
use App\Support\Texto;
use Dompdf\Dompdf;
use Illuminate\Support\Facades\DB;
use ZipArchive;

/** Geração de documentos a partir de modelos (.docx com {{variaveis}} ou HTML → PDF). */
class Documentos
{
    public function variaveis(int $modeloId, int $pessoaId): array
    {
        $p = DB::table('101_pessoas')->where('id', $pessoaId)->first();
        $r = [
            '{{nome}}' => (string) ($p->nome ?? ''), '{{cpf}}' => (string) ($p->cpf_cnpj ?? ''), '{{email}}' => (string) ($p->email ?? ''),
            '{{data_extenso}}' => Texto::dataExtenso(), '{{data}}' => date('d/m/Y'),
        ];
        foreach (DB::table('104_documentos_modelos_variaveis')->where('modelo_id', $modeloId)->where('ativo', 1)->get() as $v) {
            $nome = trim($v->variavel);
            $tag = (str_starts_with($nome, '{{') && str_contains($nome, '}}')) ? $nome : '{{'.$nome.'}}';
            $valor = '';
            if ($v->origem === 'fixo') {
                $valor = (string) $v->valor;
            } elseif ($v->origem === 'sql') {
                try {
                    $linha = ConsultaSegura::executar((string) $v->valor, ['pessoa_id' => $pessoaId])[0] ?? null;
                    $valor = $linha ? (string) array_values((array) $linha)[0] : '';
                } catch (\Throwable $e) {
                    $valor = '[Erro na consulta da variável]';
                }
            } elseif ($v->origem === 'funcao') {
                $valor = in_array(trim((string) $v->valor), ['data_extenso', 'date_atual_extenso'], true) ? Texto::dataExtenso() : '[Função não definida]';
            }
            $r[$tag] = $valor;
        }

        return $r;
    }

    /** Gera o arquivo e registra em 104_documentos_gerados. Retorna o id do registro. */
    public function gerar(object $modelo, int $pessoaId, int $usuarioId): int
    {
        $vars = $this->variaveis($modelo->id, $pessoaId);
        $pessoa = DB::table('101_pessoas')->where('id', $pessoaId)->first();
        $dir = rtrim(config('sistema.uploads_path'), '/').'/documentos_gerados';
        if (! is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $base = date('Ymd_His').'_'.bin2hex(random_bytes(4));
        $template = $modelo->arquivo_template ? rtrim(config('sistema.uploads_path'), '/').'/'.ltrim($modelo->arquivo_template, '/') : null;

        if ($template && is_file($template) && strtolower(pathinfo($template, PATHINFO_EXTENSION)) === 'docx') {
            $arquivo = "documentos_gerados/{$base}.docx";
            $this->preencherDocx($template, rtrim(config('sistema.uploads_path'), '/').'/'.$arquivo, $vars);
        } elseif (trim((string) $modelo->conteudo_html) !== '') {
            $arquivo = "documentos_gerados/{$base}.pdf";
            $html = strtr($modelo->conteudo_html, array_map(fn ($v) => e($v), $vars));
            $pdf = new Dompdf(['isRemoteEnabled' => false]);
            $pdf->loadHtml('<meta charset="utf-8"><style>body{font-family:DejaVu Sans,sans-serif;font-size:12px}</style>'.$html);
            $pdf->setPaper('A4');
            $pdf->render();
            file_put_contents(rtrim(config('sistema.uploads_path'), '/').'/'.$arquivo, $pdf->output());
        } else {
            abort(422, 'O modelo não possui arquivo .docx nem conteúdo HTML.');
        }

        return (int) DB::table('104_documentos_gerados')->insertGetId([
            'modelo_id' => $modelo->id, 'pessoa_id' => $pessoaId, 'titulo' => $modelo->nome.' - '.($pessoa->nome ?? $pessoaId), 'arquivo_docx' => $arquivo,
            'vars_json' => json_encode($vars, JSON_UNESCAPED_UNICODE), 'hash' => hash_file('sha256', rtrim(config('sistema.uploads_path'), '/').'/'.$arquivo),
            'criado_por' => $usuarioId, 'created_at' => now(),
        ]);
    }

    /** O Word fragmenta {{tags}} em vários nós XML; limpamos antes de substituir. */
    private function preencherDocx(string $modelo, string $saida, array $vars): void
    {
        copy($modelo, $saida);
        $zip = new ZipArchive;
        abort_unless($zip->open($saida) === true, 500, 'Não foi possível abrir o modelo .docx.');
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $nome = $zip->getNameIndex($i);
            if (! preg_match('#^word/(document|header\d*|footer\d*)\.xml$#', $nome)) {
                continue;
            }
            $xml = $zip->getFromIndex($i);
            $xml = preg_replace_callback('/\{+.*?\}+/su', fn ($m) => strip_tags($m[0]), $xml);
            $xml = strtr($xml, array_map(fn ($v) => htmlspecialchars((string) $v, ENT_XML1 | ENT_QUOTES, 'UTF-8'), $vars));
            $zip->addFromString($nome, $xml);
        }
        $zip->close();
    }
}
