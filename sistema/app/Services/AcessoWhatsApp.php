<?php

namespace App\Services;

use App\Models\Pessoa;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AcessoWhatsApp
{
    public function telefone(Pessoa $pessoa): ?string
    {
        foreach ([$pessoa->fone_1, $pessoa->fone_2, $pessoa->fone_3] as $numero) {
            $numero = preg_replace('/\D/', '', (string) $numero);
            if (str_starts_with($numero, '00')) $numero = substr($numero, 2);
            if (in_array(strlen($numero), [10, 11], true)) $numero = '55'.$numero;
            if (preg_match('/^55[1-9][0-9]{9,10}$/', $numero)) return $numero;
        }

        return null;
    }

    public function gerar(int $id): array
    {
        return DB::transaction(function () use ($id) {
            $pessoa = Pessoa::whereKey($id)->lockForUpdate()->firstOrFail();
            abort_unless($pessoa->ehAluno() || $pessoa->ehAdmin(), 403);
            $telefone = $this->telefone($pessoa);
            if (! $telefone) throw ValidationException::withMessages(['telefone' => 'Cadastre um telefone brasileiro válido com DDD antes de enviar o acesso.']);
            $senha = Str::password(12, true, true, false);
            $hash = Hash::make($senha);
            $login = $pessoa->login ?: ($pessoa->email ?: 'pessoa'.$pessoa->id);
            if (Pessoa::where('login', $login)->where('id', '!=', $id)->exists()) {
                throw ValidationException::withMessages(['login' => 'O login está em uso por outra pessoa. Corrija o cadastro antes de gerar o acesso.']);
            }
            app(SenhaProvisoria::class)->marcar($id, $hash);
            DB::table('101_pessoas')->where('id', $id)->update(['senha_hash' => $hash, 'login' => $login, 'eh_usuario' => 1, 'alteracao' => now()]);
            $portal = $pessoa->ehAluno() ? config('sistema.portal_aluno_url') : url('/');
            $mensagem = "Olá, {$pessoa->nome}!\n\nSeu acesso ao Método Grisa:\nEndereço: {$portal}\nLogin: {$login}\nSenha provisória: {$senha}\n\nAo entrar, você precisará cadastrar uma nova senha para continuar. Esta senha é pessoal; não compartilhe.";
            Auditoria::registrar('101_pessoas', 'ALTERACAO', "Gerou acesso provisório por WhatsApp para a pessoa #{$id}");

            return ['pessoa' => $pessoa, 'whatsapp' => 'https://wa.me/'.$telefone.'?text='.rawurlencode($mensagem)];
        });
    }
}
