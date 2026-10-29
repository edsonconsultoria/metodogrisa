<?php

namespace App\Http\Controllers;

use App\Services\Auditoria;
use App\Services\Documentos;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use ZipArchive;

class DocumentosController extends Controller
{
    public function form(Request $r): View
    {
        abort_unless($r->user()->ehAdmin(), 403);

        return view('documentos.gerar', ['modelos' => DB::table('104_documentos_modelos')->where('ativo', 1)->orderBy('nome')->get(), 'turmas' => DB::table('104_turmas')->orderByDesc('inicio')->get(), 'modelo' => (int) $r->query('modelo')]);
    }

    public function gerar(Request $r, Documentos $docs)
    {
        abort_unless($r->user()->ehAdmin(), 403);
        $d = $r->validate(['modelo_id' => ['required', 'integer'], 'pessoa_id' => ['nullable', 'integer'], 'turma_id' => ['nullable', 'integer']]);
        abort_if(empty($d['pessoa_id']) && empty($d['turma_id']), 422, 'Escolha uma pessoa ou uma turma.');
        $modelo = DB::table('104_documentos_modelos')->where('id', $d['modelo_id'])->first();
        abort_unless($modelo, 404);

        $pessoas = ! empty($d['pessoa_id']) ? [(int) $d['pessoa_id']] : DB::table('104_alunos')->where('turma', $d['turma_id'])->where(fn ($w) => $w->where('status', 'Ativo')->orWhere('status', '')->orWhereNull('status'))->pluck('aluno')->all();
        abort_if(! $pessoas, 422, 'Nenhum aluno ativo encontrado na turma.');
        $ids = array_map(fn ($p) => $docs->gerar($modelo, $p, $r->user()->id), $pessoas);
        Auditoria::registrar('104_documentos_gerados', 'INCLUSAO', 'Gerou '.count($ids).' documento(s) do modelo #'.$modelo->id);

        if (count($ids) === 1) {
            return redirect()->route('docs.baixar', $ids[0]);
        }
        $zipPath = tempnam(sys_get_temp_dir(), 'docs');
        $zip = new ZipArchive;
        $zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        foreach (DB::table('104_documentos_gerados')->whereIn('id', $ids)->get() as $g) {
            $zip->addFile(rtrim(config('sistema.uploads_path'), '/').'/'.$g->arquivo_docx, preg_replace('/[^\w\- ]+/u', '', $g->titulo).'.'.pathinfo($g->arquivo_docx, PATHINFO_EXTENSION));
        }
        $zip->close();

        return response()->download($zipPath, 'documentos_'.date('Ymd_His').'.zip')->deleteFileAfterSend();
    }

    public function baixar(Request $r, int $id)
    {
        abort_unless($r->user()->ehAdmin(), 403);
        $g = DB::table('104_documentos_gerados')->where('id', $id)->first();
        abort_unless($g, 404);
        $arquivo = rtrim(config('sistema.uploads_path'), '/').'/'.$g->arquivo_docx;
        abort_unless(is_file($arquivo) && str_starts_with(realpath($arquivo), realpath(config('sistema.uploads_path'))), 404);

        return response()->download($arquivo, preg_replace('/[^\w\- ]+/u', '', $g->titulo).'.'.pathinfo($arquivo, PATHINFO_EXTENSION));
    }
}
