<?php
// app/core/services/PessoaSenhaEadService.php

class PessoaSenhaEadException extends RuntimeException
{
    private int $httpStatus;

    public function __construct(string $message, int $httpStatus = 400, ?Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
        $this->httpStatus = $httpStatus;
    }

    public function getHttpStatus(): int
    {
        return $this->httpStatus;
    }
}

class PessoaSenhaEadService
{
    public const EAD_URL = 'https://eadmetodogrisa.com.br/';
    public const PERFIS_EAD = ['ALUNO', 'PROFESSOR', 'ADMIN', 'SUPERADMIN'];
    public const PERFIS_ADMIN = ['ADMIN', 'SUPERADMIN'];
    private const ALFABETO_SENHA = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789';

    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Indica se a ação de envio de senha do EAD deve aparecer na listagem para a linha informada.
     */
    public static function podeRedefinirNaLista(array $pessoa, bool $isSuperAdmin): bool
    {
        $ehUsuario = (int) ($pessoa['eh_usuario'] ?? 0) === 1;
        $login = trim((string) ($pessoa['login'] ?? ''));
        $email = trim((string) ($pessoa['email_principal'] ?? $pessoa['email'] ?? ''));

        if (!$ehUsuario && $login === '') {
            return false;
        }

        if ($login === '' && $email === '') {
            return false;
        }

        $perfil = strtoupper(trim((string) ($pessoa['perfil'] ?? '')));
        if (!$isSuperAdmin && in_array($perfil, self::PERFIS_ADMIN, true)) {
            return false;
        }

        return true;
    }

    /**
     * Gera senha alfanumérica de 6 caracteres contendo letras e números.
     */
    public static function gerarSenhaAlfanumerica(int $tamanho = 6): string
    {
        if ($tamanho < 2) {
            throw new InvalidArgumentException('O tamanho mínimo da senha é 2 caracteres.');
        }

        $maxIndex = strlen(self::ALFABETO_SENHA) - 1;
        do {
            $senha = '';
            for ($i = 0; $i < $tamanho; $i++) {
                $senha .= self::ALFABETO_SENHA[random_int(0, $maxIndex)];
            }
        } while (!preg_match('/[A-Za-z]/', $senha) || !preg_match('/[0-9]/', $senha));

        return $senha;
    }

    /**
     * Normaliza o primeiro telefone válido para WhatsApp (prioridade: fone_3, fone_1, fone_2).
     */
    public static function normalizarTelefoneWhatsApp(array $pessoa): ?string
    {
        $candidatos = [
            $pessoa['fone_3'] ?? '',
            $pessoa['fone_1'] ?? '',
            $pessoa['fone_2'] ?? '',
        ];

        foreach ($candidatos as $candidato) {
            $numero = preg_replace('/\D/', '', (string) $candidato);
            if ($numero === '') {
                continue;
            }

            if (str_starts_with($numero, '00')) {
                $numero = substr($numero, 2);
            }

            // Trata números brasileiros com zero antes do DDD (ex.: 048999999999)
            if (str_starts_with($numero, '0') && (strlen($numero) === 11 || strlen($numero) === 12)) {
                $numero = substr($numero, 1);
            }

            if (strlen($numero) === 10 || strlen($numero) === 11) {
                $numero = '55' . $numero;
            }

            if (preg_match('/^[1-9][0-9]{11,14}$/D', $numero)) {
                return $numero;
            }
        }

        return null;
    }

    /**
     * Monta a URL do WhatsApp com a mensagem de acesso ao EAD.
     */
    public static function montarUrlWhatsApp(string $telefone, string $nome, string $login, string $senha): string
    {
        $nomeLimpo = trim($nome) !== '' ? trim($nome) : 'usuário';
        $mensagem = 'Olá, ' . $nomeLimpo . "! Seguem seus dados de acesso ao EAD do Método Grisa:\n\n"
            . self::EAD_URL . "\n"
            . 'Login: ' . $login . "\n"
            . 'Nova senha: ' . $senha . "\n\n"
            . 'Troque a senha após entrar na plataforma.';

        return 'https://wa.me/' . $telefone . '?text=' . rawurlencode($mensagem);
    }

    /**
     * Redefine a senha do usuário no banco e retorna os dados para redirecionamento ao WhatsApp.
     *
     * @return array{id:int, nome:string, login:string, telefone:string, whatsapp_url:string}
     */
    public function redefinirEPrepararWhatsApp(int $id, bool $isSuperAdmin): array
    {
        if ($id <= 0) {
            throw new PessoaSenhaEadException('Cadastro inválido.', 400);
        }

        try {
            $stmt = $this->pdo->prepare(
                'SELECT id, nome, email, login, fone_1, fone_2, fone_3, perfil, eh_usuario, senha_hash
                 FROM 101_pessoas
                 WHERE id = :id
                 LIMIT 1'
            );
            $stmt->execute([':id' => $id]);
            $pessoa = $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            throw new PessoaSenhaEadException('Não foi possível consultar o cadastro do usuário.', 500, $e);
        }

        if (!$pessoa) {
            throw new PessoaSenhaEadException('Cadastro não encontrado.', 404);
        }

        $ehUsuario = (int) ($pessoa['eh_usuario'] ?? 0) === 1;
        $login = trim((string) ($pessoa['login'] ?? ''));
        $email = trim((string) ($pessoa['email'] ?? ''));

        if (!$ehUsuario && $login === '') {
            throw new PessoaSenhaEadException('Este cadastro não possui acesso de usuário habilitado.', 404);
        }

        $loginAcesso = $login !== '' ? $login : $email;
        if ($loginAcesso === '') {
            throw new PessoaSenhaEadException('Este usuário não possui login nem e-mail cadastrado.', 422);
        }

        $perfil = strtoupper(trim((string) ($pessoa['perfil'] ?? '')));
        if (!$isSuperAdmin && in_array($perfil, self::PERFIS_ADMIN, true)) {
            throw new PessoaSenhaEadException('Apenas um superadministrador pode redefinir a senha de uma conta administrativa.', 403);
        }

        if (!in_array($perfil, self::PERFIS_EAD, true)) {
            throw new PessoaSenhaEadException(
                'Este cadastro está sem perfil válido para o EAD (ALUNO, PROFESSOR, ADMIN ou SUPERADMIN). Edite o cadastro e defina o perfil antes de enviar a senha.',
                422
            );
        }

        $telefone = self::normalizarTelefoneWhatsApp($pessoa);
        if ($telefone === null) {
            throw new PessoaSenhaEadException('Cadastre um número de WhatsApp válido (com DDD) antes de gerar a senha.', 422);
        }

        $novaSenha = self::gerarSenhaAlfanumerica(6);
        $novoHash = password_hash($novaSenha, PASSWORD_DEFAULT);

        $temAlteracao = function_exists('columnExists') ? columnExists('101_pessoas', 'alteracao') : true;
        $setAlteracao = $temAlteracao ? ', alteracao = NOW()' : '';

        try {
            $update = $this->pdo->prepare(
                "UPDATE 101_pessoas
                 SET senha_hash = :hash, eh_usuario = 1{$setAlteracao}
                 WHERE id = :id
                   AND senha_hash <=> :hash_anterior
                   AND login <=> :login
                   AND email <=> :email
                   AND perfil <=> :perfil
                   AND fone_1 <=> :fone_1
                   AND fone_2 <=> :fone_2
                   AND fone_3 <=> :fone_3"
            );
            $update->execute([
                ':hash' => $novoHash,
                ':id' => $id,
                ':hash_anterior' => $pessoa['senha_hash'],
                ':login' => $pessoa['login'],
                ':email' => $pessoa['email'],
                ':perfil' => $pessoa['perfil'],
                ':fone_1' => $pessoa['fone_1'],
                ':fone_2' => $pessoa['fone_2'],
                ':fone_3' => $pessoa['fone_3'],
            ]);
        } catch (Throwable $e) {
            throw new PessoaSenhaEadException('Não foi possível redefinir a senha do EAD.', 500, $e);
        }

        if ($update->rowCount() !== 1) {
            throw new PessoaSenhaEadException('O cadastro foi alterado simultaneamente. Confira os dados e tente novamente.', 409);
        }

        return [
            'id' => $id,
            'nome' => (string) ($pessoa['nome'] ?? ''),
            'login' => $loginAcesso,
            'telefone' => $telefone,
            'whatsapp_url' => self::montarUrlWhatsApp($telefone, (string) ($pessoa['nome'] ?? ''), $loginAcesso, $novaSenha),
        ];
    }
}
