<?php
declare(strict_types=1);

require __DIR__ . '/config.php';
iniciarSessao();

if (empty($_SESSION['usuario_id'])) {
    header('Location: login.html');
    exit;
}

try {
    $pdo = conectar();

    $stmt = $pdo->prepare('SELECT usuario, email, criado_em FROM usuarios WHERE id = :id');
    $stmt->execute([':id' => $_SESSION['usuario_id']]);
    $user = $stmt->fetch();

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM mensagens WHERE usuario_id = :id');
    $stmt->execute([':id' => $_SESSION['usuario_id']]);
    $total = (int)$stmt->fetchColumn();
} catch (PDOException $ex) {
    resposta(500, 'Ω', 'Erro no servidor', ['Não foi possível carregar o perfil.'], 'home.html', 'Voltar ao início');
}

if (!$user) {
    session_destroy();
    header('Location: login.html');
    exit;
}

$inicial = mb_strtoupper(mb_substr($user['usuario'], 0, 1));
$desde   = date('d/m/Y', strtotime($user['criado_em']));
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Seu Perfil</title>
    <link rel="stylesheet" href="css/base.css">
    <link rel="stylesheet" href="css/style-perfil.css">
</head>
<body>
    <nav>
        <a href="home.html">Início</a>
        <a href="wiki.html">Enciclopédia</a>
        <a href="perfil.php" aria-current="page">Perfil</a>
    </nav>
    <main class="perfil">
        <section class="cartao">
            <span class="avatar" aria-hidden="true"><?= e($inicial) ?></span>
            <h1><?= e($user['usuario']) ?></h1>
            <dl class="perfil-dados">
                <dt>E-mail</dt>
                <dd><?= e($user['email']) ?></dd>
                <dt>Membro desde</dt>
                <dd><?= e($desde) ?></dd>
                <dt>Mensagens no debate</dt>
                <dd><?= $total ?></dd>
            </dl>
            <div class="perfil-acoes">
                <a class="botao" href="wiki.html">Ir à enciclopédia</a>
                <form action="logout.php" method="post">
                    <button class="botao-secundario" type="submit">Sair</button>
                </form>
            </div>
        </section>
    </main>
</body>
</html>
