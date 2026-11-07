<?php

namespace App\Http\Controllers;

use App\Models\Pessoa;
use App\Services\Auditoria;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SistemaController extends Controller
{
    public function busca(Request $r): View
    {
        $q = trim((string) $r->query('q'));
        $dados = $q === '' ? collect() : DB::table('101_pessoas')->where(fn ($w) => $w->where('nome', 'like', "%$q%")->orWhere('email', 'like', "%$q%")->orWhere('cpf_cnpj', 'like', "%$q%")->orWhere('fone_1', 'like', "%$q%")->orWhere('login', 'like', "%$q%"))->orderBy('nome')->limit(50)->get();

        return view('busca', ['q' => $q, 'dados' => $dados]);
    }

    public function manual(): View
    {
        return view('manual');
    }

    public function perfil(): View
    {
        return view('perfil');
    }

    public function senha(Request $r): RedirectResponse
    {
        $d = $r->validate(['senha_atual' => ['required'], 'nova_senha' => ['required', 'string', 'min:6', 'max:100', 'confirmed']], [], ['senha_atual' => 'senha atual', 'nova_senha' => 'nova senha']);
        if (! Hash::check($d['senha_atual'], $r->user()->senha_hash)) {
            return back()->withErrors(['senha_atual' => 'Senha atual incorreta.']);
        }
        if (app(\App\Services\SenhaProvisoria::class)->pendente($r->user()) && Hash::check($d['nova_senha'], $r->user()->senha_hash)) {
            return back()->withErrors(['nova_senha' => 'Escolha uma senha diferente da senha provisória.']);
        }
        DB::table('101_pessoas')->where('id', $r->user()->id)->update(['senha_hash' => Hash::make($d['nova_senha']), 'alteracao' => now()]);
        Auditoria::registrar('101_pessoas', 'ALTERACAO', 'Alterou a própria senha');

        return back()->with('status', 'Senha alterada com sucesso.');
    }

    /** Gera uma senha nova e envia o acesso por e-mail (portal do aluno e sistema). */
    public function enviarAcesso(Request $r, int $id): RedirectResponse
    {
        abort_unless($r->user()->ehAdmin(), 403);
        $p = Pessoa::findOrFail($id);
        if (! filter_var($p->email, FILTER_VALIDATE_EMAIL)) {
            return back()->withErrors(['email' => 'Esta pessoa não tem e-mail válido cadastrado.']);
        }
        $senha = Str::password(10, true, true, false);
        $login = $p->login ?: $p->email;
        DB::table('101_pessoas')->where('id', $id)->update(['senha_hash' => Hash::make($senha), 'login' => $login, 'eh_usuario' => 1, 'alteracao' => now()]);
        $portal = config('sistema.portal_aluno_url');
        try {
            Mail::raw("Olá, {$p->nome}!\n\nSeu acesso ao Portal do Aluno do Método Grisa:\n\nEndereço: $portal\nLogin: $login\nSenha provisória: $senha\n\nRecomendamos trocar a senha no primeiro acesso (menu 'Meus dados').", fn ($m) => $m->to($p->email, $p->nome)->subject('Seu acesso - Método Grisa'));
        } catch (\Throwable $e) {
            report($e);

            return back()->withErrors(['email' => 'A senha foi gerada, mas o e-mail não pôde ser enviado. Use "Esqueci minha senha" ou tente novamente.']);
        }
        Auditoria::registrar('101_pessoas', 'ALTERACAO', "Enviou novo acesso para a pessoa #$id");

        return back()->with('status', 'Novo acesso enviado para '.$p->email.'.');
    }

    /** Backup SQL completo (estrutura + dados) para download. Somente superadministrador. */
    public function backup(Request $r): View|StreamedResponse
    {
        abort_unless($r->user()->perfil === 'SUPERADMIN', 403, 'Apenas o superadministrador pode gerar backups.');
        if (! $r->isMethod('post')) {
            return view('backup');
        }
        Auditoria::registrar('backup', 'ACESSO', 'Gerou backup do banco de dados');

        return response()->streamDownload(function () {
            $pdo = DB::getPdo();
            $mysql = DB::connection()->getDriverName() === 'mysql';
            echo "-- Backup Método Grisa em ".date('Y-m-d H:i:s')."\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n";
            $tabelas = $mysql ? array_map(fn ($t) => array_values((array) $t)[0], DB::select('SHOW FULL TABLES WHERE Table_type = "BASE TABLE"')) : array_map(fn ($t) => $t->name, DB::select("SELECT name FROM sqlite_master WHERE type='table'"));
            foreach ($tabelas as $t) {
                if ($mysql) {
                    echo "DROP TABLE IF EXISTS `$t`;\n".(array_values((array) DB::select("SHOW CREATE TABLE `$t`")[0])[1]).";\n\n";
                }
                DB::table($t)->orderByRaw('1')->chunk(500, function ($linhas) use ($t, $pdo) {
                    foreach ($linhas as $l) {
                        $vals = array_map(fn ($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), (array) $l);
                        echo "INSERT INTO `$t` VALUES (".implode(',', $vals).");\n";
                    }
                });
                echo "\n";
            }
            echo "SET FOREIGN_KEY_CHECKS=1;\n";
        }, 'backup_metodogrisa_'.date('Ymd_His').'.sql', ['Content-Type' => 'application/sql']);
    }
}
