<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Encerra a sessão de quem perdeu a senha/perfil no cadastro desde o último acesso. */
class ApenasComPerfil
{
    public function handle(Request $request, Closure $next): Response
    {
        $u = Auth::user();
        if ($u && ! $u->podeEntrar()) {
            Auth::logout();
            $request->session()->invalidate();

            return redirect()->route('login')->withErrors(['login' => 'Seu acesso foi desativado. Fale com a secretaria.']);
        }

        if ($u && app(\App\Services\SenhaProvisoria::class)->pendente($u)
            && ! $request->routeIs('perfil', 'perfil.senha', 'logout')) {
            return redirect()->route('perfil')->with('status', 'Sua senha é provisória. Cadastre uma nova senha para continuar.');
        }

        return $next($request);
    }
}
