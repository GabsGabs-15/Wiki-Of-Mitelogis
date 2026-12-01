<?php
declare(strict_types=1);

require __DIR__ . '/config.php';
iniciarSessao();

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function responderJson(int $status, array $dados): void
{
    http_response_code($status);
    echo json_encode($dados, JSON_UNESCAPED_UNICODE);
    exit;
}

function salaValida(string $sala): bool
{
    return $sala !== '' && mb_strlen($sala) <= 100;
}

try {
    $pdo = conectar();

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $sala  = trim((string)($_GET['sala'] ?? ''));
        $desde = max(0, (int)($_GET['desde'] ?? 0));

        if (!salaValida($sala)) {
            responderJson(400, ['erro' => 'Sala inválida.']);
        }

        if ($desde === 0) {
            $stmt = $pdo->prepare(
                'SELECT id, usuario, texto, criado_em FROM (
                    SELECT m.id, u.usuario, m.texto, m.criado_em
                    FROM mensagens m
                    JOIN usuarios u ON u.id = m.usuario_id
                    WHERE m.sala = :sala
                    ORDER BY m.id DESC
                    LIMIT 50
                 ) recentes
                 ORDER BY id ASC'
            );
            $stmt->bindValue(':sala', $sala);
        } else {
            $stmt = $pdo->prepare(
                'SELECT m.id, u.usuario, m.texto, m.criado_em
                 FROM mensagens m
                 JOIN usuarios u ON u.id = m.usuario_id
                 WHERE m.sala = :sala AND m.id > :desde
                 ORDER BY m.id ASC
                 LIMIT 100'
            );
            $stmt->bindValue(':sala', $sala);
            $stmt->bindValue(':desde', $desde, PDO::PARAM_INT);
        }

        $stmt->execute();

        $mensagens = array_map(
            fn(array $m): array => [
                'id'        => (int)$m['id'],
                'usuario'   => $m['usuario'],
                'texto'     => $m['texto'],
                'criado_em' => $m['criado_em'],
            ],
            $stmt->fetchAll()
        );

        responderJson(200, $mensagens);
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (empty($_SESSION['usuario_id'])) {
            responderJson(401, ['erro' => 'Faça login para participar do debate.']);
        }

        $sala  = trim((string)($_POST['sala'] ?? ''));
        $texto = trim((string)($_POST['texto'] ?? ''));

        if (!salaValida($sala) || $texto === '' || mb_strlen($texto) > 500) {
            responderJson(400, ['erro' => 'Mensagem inválida.']);
        }

        $stmt = $pdo->prepare('INSERT INTO mensagens (sala, usuario_id, texto) VALUES (:sala, :usuario_id, :texto)');
        $stmt->execute([
            ':sala'       => $sala,
            ':usuario_id' => $_SESSION['usuario_id'],
            ':texto'      => $texto,
        ]);

        responderJson(201, ['ok' => true]);
    }

    responderJson(405, ['erro' => 'Método não permitido.']);
} catch (PDOException $ex) {
    responderJson(500, ['erro' => 'Erro no servidor.']);
}
