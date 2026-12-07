<?php

require_once __DIR__ . '/../../config/config.php';

header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');

if (!current_user_is_at_least_admin()) {
    http_response_code(403);
    exit('Acesso negado.');
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Use a ação Mandar senha do EAD no cadastro da pessoa.');
}

csrf_verify();

$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($id === false) {
    http_response_code(400);
    exit('Cadastro inválido.');
}

try {
    $stmt = $pdo->prepare(
        'SELECT nome, login, fone_1, fone_3, perfil, senha_hash
         FROM 101_pessoas WHERE id = :id AND eh_usuario = 1'
    );
    $stmt->execute([':id' => $id]);
    $pessoa = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$pessoa || trim((string) $pessoa['login']) === '') {
        http_response_code(404);
        exit('Este cadastro não tem um usuário do EAD com login.');
    }

    if (!current_user_is_superadmin()
        && in_array(strtoupper((string) $pessoa['perfil']), ['ADMIN', 'SUPERADMIN'], true)) {
        http_response_code(403);
        exit('Apenas um superadministrador pode redefinir a senha de uma conta administrativa.');
    }

    $telefone = '';
    foreach ([$pessoa['fone_3'], $pessoa['fone_1']] as $candidato) {
        $numero = preg_replace('/\D/', '', (string) $candidato);
        if (strlen($numero) === 10 || strlen($numero) === 11) {
            $numero = '55' . $numero;
        }
        if (preg_match('/^[1-9][0-9]{11,14}$/D', $numero)) {
            $telefone = $numero;
            break;
        }
    }
    if ($telefone === '') {
        http_response_code(422);
        exit('Cadastre um número de WhatsApp válido antes de gerar a senha.');
    }

    $alfanumericos = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
    do {
        $senha = '';
        for ($i = 0; $i < 6; $i++) {
            $senha .= $alfanumericos[random_int(0, strlen($alfanumericos) - 1)];
        }
    } while (!preg_match('/[a-z]/i', $senha) || !preg_match('/[0-9]/', $senha));

    $stmt = $pdo->prepare(
        'UPDATE 101_pessoas SET senha_hash = :hash, alteracao = NOW()
         WHERE id = :id AND eh_usuario = 1 AND senha_hash <=> :hash_anterior
           AND login = :login AND perfil <=> :perfil
           AND fone_1 <=> :fone_1 AND fone_3 <=> :fone_3'
    );
    $stmt->execute([
        ':hash' => password_hash($senha, PASSWORD_DEFAULT),
        ':id' => $id,
        ':hash_anterior' => $pessoa['senha_hash'],
        ':login' => $pessoa['login'],
        ':perfil' => $pessoa['perfil'],
        ':fone_1' => $pessoa['fone_1'],
        ':fone_3' => $pessoa['fone_3'],
    ]);
    if ($stmt->rowCount() !== 1) {
        http_response_code(409);
        exit('O cadastro foi alterado. Confira os dados e tente novamente.');
    }
} catch (Throwable $e) {
    http_response_code(500);
    exit('Não foi possível redefinir a senha do EAD.');
}

try {
    log_event($pdo, 'pessoas', 'ALTERACAO', 'Senha do EAD redefinida para WhatsApp. Pessoa ID ' . $id);
} catch (Throwable $e) {
    error_log('Falha ao registrar redefinição de senha do EAD.');
}

$mensagem = 'Olá, ' . $pessoa['nome'] . "! Seguem seus dados de acesso ao EAD do Método Grisa:\n\n"
    . "https://eadmetodogrisa.com.br/\n"
    . 'Login: ' . $pessoa['login'] . "\n"
    . 'Nova senha: ' . $senha . "\n\n"
    . 'Troque a senha após entrar na plataforma.';

header('Location: https://wa.me/' . $telefone . '?text=' . rawurlencode($mensagem), true, 303);
exit;
