<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * Pessoa cadastrada no EAD (tabela legada 101_pessoas). O mesmo hash de senha do portal antigo é reaproveitado.
 */
class Pessoa extends Authenticatable
{
    protected $table = '101_pessoas';

    public $timestamps = false;

    protected $guarded = [];

    protected $hidden = ['senha_hash'];

    public function getAuthPassword(): string
    {
        return (string) $this->senha_hash;
    }

    public function getRememberTokenName(): string
    {
        return '';
    }

    public function getPerfilAttribute($value): string
    {
        return strtoupper((string) $value);
    }

    public function ehAluno(): bool
    {
        return $this->perfil === 'ALUNO';
    }

    /** Administradores e professores enxergam todas as turmas (como no portal antigo). */
    public function ehEquipe(): bool
    {
        return in_array($this->perfil, ['ADMIN', 'SUPERADMIN', 'PROFESSOR'], true);
    }

    public function ehAdmin(): bool
    {
        return in_array($this->perfil, ['ADMIN', 'SUPERADMIN'], true);
    }

    public function podeEntrar(): bool
    {
        return $this->senha_hash !== null && $this->senha_hash !== '' && $this->ehEquipe();
    }

    public function ehProfessor(): bool
    {
        return $this->perfil === 'PROFESSOR';
    }

    public function primeiroNome(): string
    {
        return explode(' ', trim((string) $this->nome))[0] ?: 'Aluno';
    }
}
