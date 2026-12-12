<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';

header('Content-Type: application/json; charset=utf-8');
startAppSession();
requireAuth();

function setKv(PDO $pdo, string $k, string $v): void
{
    if ($v === '') {
        $stmt = $pdo->prepare('DELETE FROM kv WHERE k = ?');
        $stmt->execute([$k]);
        return;
    }
    $stmt = $pdo->prepare('INSERT INTO kv (k, v) VALUES (?, ?) ON DUPLICATE KEY UPDATE v = VALUES(v)');
    $stmt->execute([$k, $v]);
}

try {
    $pdo = db();
    $method = $_SERVER['REQUEST_METHOD'];

    if ($method === 'GET' && ($_GET['action'] ?? '') === 'all') {
        $rows = $pdo->query('SELECT k, v FROM kv')->fetchAll(PDO::FETCH_KEY_PAIR);
        echo json_encode($rows, JSON_UNESCAPED_UNICODE | JSON_FORCE_OBJECT);
        exit;
    }

    if ($method === 'POST') {
        $body = json_decode(file_get_contents('php://input'), true);
        if (!is_array($body)) {
            http_response_code(400);
            echo json_encode(['error' => 'invalid body']);
            exit;
        }
        $action = $body['action'] ?? '';

        if ($action === 'set') {
            $k = (string)($body['k'] ?? '');
            if ($k === '') {
                http_response_code(400);
                echo json_encode(['error' => 'missing k']);
                exit;
            }
            setKv($pdo, $k, (string)($body['v'] ?? ''));
            echo json_encode(['ok' => true]);
            exit;
        }

        if ($action === 'bulk') {
            $items = $body['items'] ?? null;
            if (!is_array($items)) {
                http_response_code(400);
                echo json_encode(['error' => 'invalid items']);
                exit;
            }
            $pdo->beginTransaction();
            foreach ($items as $k => $v) {
                setKv($pdo, (string)$k, (string)$v);
            }
            $pdo->commit();
            echo json_encode(['ok' => true]);
            exit;
        }
    }

    http_response_code(400);
    echo json_encode(['error' => 'unknown action']);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
