<?php

namespace App\Http\Controllers;

use App\Models\Contato;
use App\Models\Produto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SiteController extends Controller
{
    public function home(): View
    {
        return view('site.home', ['destaques' => Produto::where('ativo', true)->where('destaque', true)->get()]);
    }

    public function sobre(): View
    {
        return view('site.sobre', ['equipe' => config('grisa.equipe')]);
    }

    public function cursos(): View
    {
        return view('site.cursos');
    }

    public function biografia(): View
    {
        $texto = file_get_contents(resource_path('content/biografia.txt'));

        return view('site.biografia', ['paragrafos' => array_filter(array_map('trim', explode("\n", $texto)))]);
    }

    public function contato(): View
    {
        return view('site.contato', ['tipo' => 'contato']);
    }

    public function agendamento(): View
    {
        return view('site.agendamento');
    }

    public function webinar(): View
    {
        return view('site.webinar');
    }

    public function enviar(Request $request): RedirectResponse
    {
        $dados = $request->validate([
            'tipo' => ['required', 'in:contato,agendamento,webinar'],
            'nome' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150'],
            'telefone' => ['nullable', 'string', 'max:30'],
            'mensagem' => ['nullable', 'string', 'max:3000'],
        ]);
        Contato::create($dados);

        return back()->with('status', 'Mensagem enviada com sucesso! Entraremos em contato em breve.');
    }
}
