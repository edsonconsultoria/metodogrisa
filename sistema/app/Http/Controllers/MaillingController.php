<?php

namespace App\Http\Controllers;

use App\Services\Auditoria;
use App\Support\ConsultaSegura;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class MaillingController extends Controller
{
    public function enviar(Request $r, int $id): View
    {
        abort_unless($r->user()->ehAdmin(), 403);
        $c = DB::table('101_mailling')->where('id', $id)->first();
        abort_unless($c, 404);

        return view('mailling.enviar', ['c' => $c, 'listas' => DB::table('101_mailling_lista')->orderBy('nome_da_lista')->get(), 'turmas' => DB::table('104_turmas')->orderByDesc('inicio')->get()]);
    }

    public function enfileirar(Request $r, int $id): RedirectResponse
    {
        abort_unless($r->user()->ehAdmin(), 403);
        $c = DB::table('101_mailling')->where('id', $id)->first();
        abort_unless($c, 404);
        $d = $r->validate(['origem' => ['required', 'in:lista,emails,alunos,turma,interessados'], 'lista_id' => ['nullable', 'integer'], 'turma_id' => ['nullable', 'integer'], 'emails' => ['nullable', 'string']]);

        $emails = match ($d['origem']) {
            'lista' => $this->emailsDaLista((int) ($d['lista_id'] ?? 0)),
            'emails' => preg_split('/[\s,;]+/', (string) ($d['emails'] ?? '')),
            'alunos' => DB::table('104_alunos as a')->join('101_pessoas as p', 'p.id', '=', 'a.aluno')->where(fn ($w) => $w->where('a.status', 'Ativo')->orWhere('a.status', '')->orWhereNull('a.status'))->pluck('p.email')->all(),
            'turma' => DB::table('104_alunos as a')->join('101_pessoas as p', 'p.id', '=', 'a.aluno')->where('a.turma', $d['turma_id'] ?? 0)->pluck('p.email')->all(),
            'interessados' => DB::table('101_interessados')->pluck('email')->all(),
        };
        $emails = array_values(array_unique(array_filter(array_map(fn ($e) => mb_strtolower(trim((string) $e)), $emails), fn ($e) => filter_var($e, FILTER_VALIDATE_EMAIL))));
        abort_if(! $emails, 422, 'Nenhum e-mail válido encontrado para esta seleção.');

        $pendentes = DB::table('101_mailling_envios')->where('titulo', $c->assunto)->whereNull('enviado')->pluck('email')->all();
        $novos = array_values(array_diff($emails, $pendentes));
        foreach (array_chunk($novos, 200) as $lote) {
            DB::table('101_mailling_envios')->insert(array_map(fn ($e) => ['email' => $e, 'titulo' => $c->assunto, 'mensagem' => $c->mensagem, 'enviado' => null], $lote));
        }
        DB::table('101_mailling')->where('id', $id)->update(['data' => date('Y-m-d'), 'destinatarios' => count($emails).' destinatário(s) — '.$d['origem']]);
        Auditoria::registrar('101_mailling_envios', 'INCLUSAO', 'Enfileirou '.count($novos).' e-mail(s) da campanha #'.$id);

        return redirect()->route('mailling.fila')->with('status', count($novos).' e-mail(s) na fila. Clique em "Enviar próximo lote" para disparar.');
    }

    private function emailsDaLista(int $listaId): array
    {
        $l = DB::table('101_mailling_lista')->where('id', $listaId)->first();
        abort_unless($l, 422, 'Lista não encontrada.');

        return array_map(fn ($x) => ((array) $x)['email'] ?? null, ConsultaSegura::executar((string) $l->sql));
    }

    public function fila(): View
    {
        return view('mailling.fila', [
            'pendentes' => DB::table('101_mailling_envios')->whereNull('enviado')->count(),
            'enviados' => DB::table('101_mailling_envios')->whereNotNull('enviado')->count(),
            'ultimos' => DB::table('101_mailling_envios')->orderByDesc('id')->limit(30)->get(),
        ]);
    }

    public function processar(Request $r): RedirectResponse
    {
        abort_unless($r->user()->ehAdmin(), 403);
        [$ok, $erro] = $this->enviarLote(30);

        return back()->with('status', "$ok e-mail(s) enviado(s)".($erro ? ", $erro com erro (permanecem na fila)." : '.'));
    }

    /** Envia até $limite e-mails pendentes; usado pela tela e pelo comando agendado. */
    public function enviarLote(int $limite): array
    {
        $ok = $erro = 0;
        foreach (DB::table('101_mailling_envios')->whereNull('enviado')->orderBy('id')->limit($limite)->get() as $e) {
            try {
                Mail::html((string) $e->mensagem, fn ($m) => $m->to($e->email)->subject((string) $e->titulo));
                DB::table('101_mailling_envios')->where('id', $e->id)->update(['enviado' => now()]);
                $ok++;
            } catch (\Throwable $ex) {
                report($ex);
                $erro++;
            }
        }

        return [$ok, $erro];
    }
}
