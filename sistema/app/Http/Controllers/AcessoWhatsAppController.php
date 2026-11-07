<?php

namespace App\Http\Controllers;

use App\Models\Pessoa;
use App\Services\AcessoWhatsApp;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class AcessoWhatsAppController extends Controller
{
    public function preparar(Request $request, int $id, AcessoWhatsApp $acesso): Response
    {
        abort_unless($request->user()->ehAdmin(), 403);
        $pessoa = Pessoa::findOrFail($id);
        abort_unless($pessoa->ehAluno() || $pessoa->ehAdmin(), 403);

        return response()->view('pessoas.whatsapp', ['pessoa' => $pessoa, 'telefone' => $acesso->telefone($pessoa)])
            ->header('Cache-Control', 'no-store, private')->header('Referrer-Policy', 'no-referrer');
    }

    public function gerar(Request $request, int $id, AcessoWhatsApp $acesso): Response
    {
        abort_unless($request->user()->ehAdmin(), 403);

        return response()->view('pessoas.whatsapp', $acesso->gerar($id))
            ->header('Cache-Control', 'no-store, private')->header('Referrer-Policy', 'no-referrer');
    }
}
