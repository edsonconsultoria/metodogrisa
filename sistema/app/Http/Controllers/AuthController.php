<?php

namespace App\Http\Controllers;

use App\Models\Pessoa;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function form(): View
    {
        return view('auth.login');
    }

    public function entrar(Request $request): RedirectResponse
    {
        $dados = $request->validate(['login' => ['required', 'string', 'max:255'], 'senha' => ['required', 'string', 'max:255']]);
        $login = trim($dados['login']);

        $pessoa = Pessoa::where('login', $login)->orWhere('email', $login)->first();
        // Hash::check sempre executa (mesmo sem usuário) para não revelar quais logins existem pelo tempo de resposta.
        $ok = Hash::check($dados['senha'], $pessoa?->senha_hash ?: Hash::make(bin2hex(random_bytes(8))));

        if (! $pessoa || ! $ok || ! $pessoa->podeEntrar()) {
            return back()->withInput($request->only('login'))->withErrors(['login' => 'Login ou senha inválidos.']);
        }

        Auth::login($pessoa);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function sair(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function esqueci(): View
    {
        return view('auth.esqueci');
    }

    public function enviarLink(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'email', 'max:150']]);
        $pessoa = Pessoa::where('email', trim($request->email))->first();

        if ($pessoa && $pessoa->podeEntrar()) {
            // Link assinado e temporário: a senha só muda quando a pessoa confirma pelo e-mail (o portal antigo trocava na hora).
            $link = URL::temporarySignedRoute('senha.redefinir', now()->addMinutes(60), ['id' => $pessoa->id, 'v' => substr(sha1($pessoa->senha_hash), 0, 12)]);
            try {
                Mail::raw("Olá, {$pessoa->nome}!\n\nRecebemos um pedido para redefinir sua senha do Sistema do Método Grisa.\nClique no link abaixo (válido por 60 minutos):\n\n{$link}\n\nSe você não pediu, ignore esta mensagem.", function ($m) use ($pessoa) {
                    $m->to($pessoa->email, $pessoa->nome)->subject('Redefinição de senha - Sistema Método Grisa');
                });
            } catch (\Throwable $e) {
                report($e);

                return back()->withErrors(['email' => 'Não foi possível enviar o e-mail agora. Tente novamente mais tarde.']);
            }
        }

        // Mesma resposta exista ou não o e-mail, para não expor quem está cadastrado.
        return back()->with('status', 'Se o e-mail estiver cadastrado, enviamos o link para redefinir a senha.');
    }

    public function redefinirForm(Request $request, int $id): View
    {
        $this->validarLink($request, $id);

        return view('auth.redefinir', ['url' => $request->fullUrl()]);
    }

    public function redefinir(Request $request, int $id): RedirectResponse
    {
        $pessoa = $this->validarLink($request, $id);
        $dados = $request->validate(['senha' => ['required', 'string', 'min:6', 'max:100', 'confirmed']]);

        DB::table('101_pessoas')->where('id', $pessoa->id)->update(['senha_hash' => Hash::make($dados['senha']), 'alteracao' => now()]);

        return redirect()->route('login')->with('status', 'Senha alterada! Entre com a nova senha.');
    }

    private function validarLink(Request $request, int $id): Pessoa
    {
        abort_unless($request->hasValidSignature(), 403, 'Link inválido ou expirado. Peça um novo.');
        $pessoa = Pessoa::findOrFail($id);
        // O link morre quando a senha muda (uso único).
        abort_unless(hash_equals(substr(sha1($pessoa->senha_hash), 0, 12), (string) $request->query('v')), 403, 'Este link já foi utilizado.');

        return $pessoa;
    }
}
