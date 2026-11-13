<?php

namespace App\Http\Controllers;

use App\Services\Auditoria;
use App\Services\BackupService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Módulo Backup (somente ADMIN/SUPERADMIN). Toda a lógica pesada fica no BackupService. */
class BackupController extends Controller
{
    public function __construct(private BackupService $backup)
    {
    }

    private function autorizar(Request $r): void
    {
        abort_unless($r->user() && $r->user()->ehAdmin(), 403, 'Apenas administradores acessam o módulo de backup.');
    }

    public function index(Request $r): View
    {
        $this->autorizar($r);
        $lista = $this->backup->listar();
        $dias = $this->backup->diasDesdeUltimo();

        return view('backup', compact('lista', 'dias'));
    }

    public function gerar(Request $r): RedirectResponse
    {
        $this->autorizar($r);
        try {
            $b = $this->backup->gerar($r->user()->nome ?? ('#'.$r->user()->getKey()));
        } catch (\Throwable $e) {
            if ($e->getMessage() === 'ocupado') {
                return back()->with('erro', 'Já existe um backup em andamento. Aguarde a conclusão e tente novamente.');
            }
            error_log('[backup] falha ao gerar: '.$e->getMessage());
            report($e);

            return back()->with('erro', 'Não foi possível gerar o backup. Tente novamente ou contate o suporte.');
        }
        Auditoria::registrar('backup', 'ACESSO', 'Gerou backup do banco de dados ('.$b['id'].')');

        return back()->with('status', "Backup gerado com sucesso: {$b['tabelas']} tabelas, ".number_format($b['linhas'], 0, ',', '.').' linhas.');
    }

    public function baixar(Request $r, string $id): RedirectResponse|StreamedResponse
    {
        $this->autorizar($r);
        $item = preg_match('/^[a-f0-9]{16}$/', $id) ? $this->backup->buscar($id) : null;
        if (! $item) {
            return back()->with('erro', 'Backup não encontrado.');
        }
        if ($item['status'] !== 'disponivel') {
            return back()->with('erro', 'Este backup já foi baixado ou removido.');
        }
        $caminho = $this->backup->caminhoDe($item);
        if (! $caminho) {
            $this->backup->marcarRemovidoSeAusente($id);

            return back()->with('erro', 'O arquivo deste backup não existe mais no servidor.');
        }
        Auditoria::registrar('backup', 'ACESSO', 'Baixou backup '.$id);

        $servico = $this->backup;
        $gz = str_ends_with($caminho, '.gz');
        $resp = new StreamedResponse(function () use ($caminho, $servico, $id) {
            @set_time_limit(0);
            @ignore_user_abort(true);
            while (ob_get_level() > 0) {
                @ob_end_clean();
            }
            $fp = fopen($caminho, 'rb');
            $ok = (bool) $fp;
            while ($fp && ! feof($fp)) {
                echo fread($fp, 262144);
                flush();
                if (connection_aborted()) {
                    $ok = false;
                    break;
                }
            }
            if ($fp) {
                fclose($fp);
            }
            if ($ok) { // só apaga e marca como baixado se o envio terminou
                @unlink($caminho);
                $servico->marcarBaixado($id);
            }
        });
        $resp->headers->set('Content-Type', $gz ? 'application/gzip' : 'application/sql');
        $resp->headers->set('Content-Length', (string) filesize($caminho));
        $resp->headers->set('Content-Disposition', 'attachment; filename="'.basename($caminho).'"');
        $resp->headers->set('Cache-Control', 'no-store, private');
        $resp->headers->set('X-Content-Type-Options', 'nosniff');

        return $resp;
    }

    public function excluir(Request $r, string $id): RedirectResponse
    {
        $this->autorizar($r);
        if (! preg_match('/^[a-f0-9]{16}$/', $id) || ! $this->backup->excluir($id)) {
            return back()->with('erro', 'Não foi possível excluir este backup.');
        }
        Auditoria::registrar('backup', 'EXCLUSAO', 'Excluiu backup '.$id);

        return back()->with('status', 'Backup excluído do servidor.');
    }
}
