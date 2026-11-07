<?php

namespace App\Http\Controllers;

use App\Services\Portal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class PerfilController extends Controller
{
    public function show(Request $request): View
    {
        return view('perfil', ['u' => $request->user(), 'turmas' => Portal::turmas($request->user())]);
    }

    public function senha(Request $request): RedirectResponse
    {
        $d = $request->validate([
            'senha_atual' => ['required', 'string'],
            'nova_senha' => ['required', 'string', 'min:6', 'max:100', 'confirmed'],
        ], [], ['senha_atual' => 'senha atual', 'nova_senha' => 'nova senha']);

        $u = $request->user();
        if (! Hash::check($d['senha_atual'], $u->senha_hash)) {
            return back()->withErrors(['senha_atual' => 'Senha atual incorreta.']);
        }
        if (app(\App\Services\SenhaProvisoria::class)->pendente($u) && Hash::check($d['nova_senha'], $u->senha_hash)) {
            return back()->withErrors(['nova_senha' => 'Escolha uma senha diferente da senha provisória.']);
        }
        DB::table('101_pessoas')->where('id', $u->id)->update(['senha_hash' => Hash::make($d['nova_senha']), 'alteracao' => now()]);

        return back()->with('status', 'Senha alterada com sucesso.');
    }
}
