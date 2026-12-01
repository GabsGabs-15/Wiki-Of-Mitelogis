<?php
declare(strict_types=1);

require __DIR__ . '/config.php';
iniciarSessao();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.html');
    exit;
}

$email = mb_strtolower(trim((string)($_POST['email'] ?? '')));
$senha = (string)($_POST['senha'] ?? '');

if ($email === '' || $senha === '') {
    resposta(400, 'Ω', 'Preencha todos os campos', ['Informe e-mail e senha.'], 'login.html', 'Voltar');
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    resposta(400, 'Ω', 'E-mail inválido', ['Confira o e-mail digitado.'], 'login.html', 'Voltar');
}

try {
    $pdo  = conectar();
    $stmt = $pdo->prepare('SELECT id, usuario, senha_hash FROM usuarios WHERE email = :email LIMIT 1');
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch();
} catch (PDOException $ex) {
    resposta(500, 'Ω', 'Erro no servidor', ['Não foi possível acessar o banco de dados.'], 'login.html', 'Voltar');
}

if ($user && password_verify($senha, $user['senha_hash'])) {
    session_regenerate_id(true);
    $_SESSION['usuario_id']   = (int)$user['id'];
    $_SESSION['usuario_nome'] = $user['usuario'];
    header('Location: perfil.php');
    exit;
}

resposta(401, 'Ω', 'Não foi possível entrar', ['E-mail ou senha incorretos.'], 'login.html', 'Tentar de novo');
