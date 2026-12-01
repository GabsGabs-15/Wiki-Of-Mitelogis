<?php
declare(strict_types=1);

require __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: cadastro.html');
    exit;
}

$usuario     = trim((string)($_POST['usuario'] ?? ''));
$email       = mb_strtolower(trim((string)($_POST['email'] ?? '')));
$senha       = (string)($_POST['senha'] ?? '');
$repitasenha = (string)($_POST['repitasenha'] ?? '');

$erros = [];

if (mb_strlen($usuario) < 3 || mb_strlen($usuario) > 50) {
    $erros[] = 'O usuário deve ter entre 3 e 50 caracteres.';
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) {
    $erros[] = 'E-mail inválido.';
}

if (strlen($senha) < 8) {
    $erros[] = 'A senha deve ter pelo menos 8 caracteres.';
}

if (strlen($senha) > 72) {
    $erros[] = 'A senha deve ter no máximo 72 caracteres.';
}

if ($senha !== $repitasenha) {
    $erros[] = 'As senhas não conferem.';
}

if ($erros) {
    resposta(400, 'Α', 'Corrija os erros', $erros, 'cadastro.html', 'Voltar ao cadastro');
}

try {
    $pdo = conectar();

    $stmt = $pdo->prepare(
        'INSERT INTO usuarios (usuario, email, senha_hash)
         VALUES (:usuario, :email, :senha_hash)'
    );

    $stmt->execute([
        ':usuario'    => $usuario,
        ':email'      => $email,
        ':senha_hash' => password_hash($senha, PASSWORD_DEFAULT),
    ]);
} catch (PDOException $ex) {
    if ($ex->getCode() === '23000') {
        resposta(409, 'Α', 'Cadastro não concluído', ['Usuário ou e-mail já cadastrado.'], 'cadastro.html', 'Voltar ao cadastro');
    }
    resposta(500, 'Α', 'Cadastro não concluído', ['Não foi possível criar a conta. Tente novamente.'], 'cadastro.html', 'Voltar ao cadastro');
}

resposta(201, 'Α', 'Conta criada!', ['Bem-vindo(a), ' . $usuario . '!'], 'login.html', 'Entrar');
