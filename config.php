<?php
declare(strict_types=1);

function conectar(): PDO
{
    return new PDO(
        'mysql:host=localhost;dbname=meu_site;charset=utf8mb4',
        'root',
        '',
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
}

function iniciarSessao(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
        session_start();
    }
}

function e(string $valor): string
{
    return htmlspecialchars($valor, ENT_QUOTES, 'UTF-8');
}

function resposta(int $status, string $emblema, string $titulo, array $linhas, string $href, string $rotulo): void
{
    http_response_code($status);
    echo '<!DOCTYPE html><html lang="pt-BR"><head><meta charset="UTF-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1.0">';
    echo '<title>' . e($titulo) . '</title>';
    echo '<link rel="stylesheet" href="css/base.css">';
    echo '<link rel="stylesheet" href="css/style-login.css"></head><body>';
    echo '<main class="auth-painel"><header><span class="emblema" aria-hidden="true">' . e($emblema) . '</span>';
    echo '<h1>' . e($titulo) . '</h1></header><div class="cartao">';
    foreach ($linhas as $linha) {
        echo '<p>' . e($linha) . '</p>';
    }
    echo '<a class="botao" href="' . e($href) . '">' . e($rotulo) . '</a>';
    echo '</div></main></body></html>';
    exit;
}
