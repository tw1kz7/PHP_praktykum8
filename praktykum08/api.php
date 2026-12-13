<?php

require_once __DIR__ . '/security.php';
header('Content-Type: application/json; charset=utf-8');

function sendJson(int $code, array $payload): never
{
    http_response_code($code);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function readApiBody(): array
{
    if (!empty($_POST)) {
        return $_POST;
    }
    $raw = file_get_contents('php://input');
    if ($raw !== false && trim($raw) !== '') {
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            return $decoded;
        }
    }
    return [];
}

try {
    /** @var PDO $pdo */
    $pdo = require_once __DIR__ . '/db.php';

    $method = $_SERVER['REQUEST_METHOD'];
    $resource = $_GET['resource'] ?? null;
    $action = $_GET['action'] ?? null;
    $id = $_GET['id'] ?? null;
    $sku = $_GET['sku'] ?? null;

    if ($resource !== 'products') {
        sendJson(404, ['success' => false, 'error' => 'Невідомий ресурс']);
    }

    if ($method === 'GET') {
        if ($action === 'csrf') {
            sendJson(200, ['success' => true, 'data' => ['csrf_token' => getCsrfToken()]]);
        }

        if ($sku !== null) {
            $sku = trim((string)$sku);
            if ($sku === '') {
                sendJson(400, ['success' => false, 'error' => 'Параметр sku не може бути порожнім']);
            }
            // Крок 1: підготовлений запит для пошуку за sku
            $stmt = $pdo->prepare('SELECT id, name, price, sku, stock FROM products WHERE sku = :sku');
            $stmt->execute([':sku' => $sku]);
            $product = $stmt->fetch();
            if (!$product) {
                sendJson(404, ['success' => false, 'error' => 'Товар із вказаним sku не знайдено']);
            }
            sendJson(200, ['success' => true, 'data' => $product]);
        }

        if ($id !== null) {
            $validId = filter_var($id, FILTER_VALIDATE_INT);
            if ($validId === false || $validId <= 0) {
                sendJson(400, ['success' => false, 'error' => 'Некоректний id']);
            }
            $stmt = $pdo->prepare('SELECT id, name, price, sku, stock FROM products WHERE id = :id');
            $stmt->execute([':id' => $validId]);
            $product = $stmt->fetch();
            if (!$product) {
                sendJson(404, ['success' => false, 'error' => 'Товар не знайдено']);
            }
            sendJson(200, ['success' => true, 'data' => $product]);
        }

        $products = $pdo->query('SELECT id, name, price, sku, stock FROM products ORDER BY id ASC')->fetchAll();
        sendJson(200, ['success' => true, 'data' => $products]);
    } elseif ($method === 'POST') {
        $data = readApiBody();
        $providedToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($data['csrf_token'] ?? null);
        verifyCsrfToken(is_string($providedToken) ? $providedToken : null, true);

        if ($action === null) {
            $validation = validateProductData($data);
            if (!empty($validation['errors'])) {
                sendJson(400, ['success' => false, 'error' => implode(' ', $validation['errors'])]);
            }

            $stmt = $pdo->prepare(
                'INSERT INTO products (name, price, sku, stock) VALUES (:name, :price, :sku, :stock)'
            );
            $stmt->execute([
                ':name' => $validation['data']['name'],
                ':price' => $validation['data']['price'],
                ':sku' => $validation['data']['sku'],
                ':stock' => $validation['data']['stock'],
            ]);

            $newId = (int)$pdo->lastInsertId();
            $select = $pdo->prepare('SELECT id, name, price, sku, stock FROM products WHERE id = :id');
            $select->execute([':id' => $newId]);
            sendJson(201, ['success' => true, 'data' => $select->fetch()]);
        } elseif ($action === 'restock') {
            $validId = filter_var($_GET['id'] ?? ($data['id'] ?? null), FILTER_VALIDATE_INT);
            $quantity = filter_var($data['quantity'] ?? null, FILTER_VALIDATE_INT);

            if ($validId === false || $validId <= 0 || $quantity === false || $quantity <= 0) {
                sendJson(400, ['success' => false, 'error' => 'Поля id та quantity мають бути цілими додатними числами']);
            }

            $check = $pdo->prepare('SELECT id FROM products WHERE id = :id');
            $check->execute([':id' => $validId]);
            if (!$check->fetch()) {
                sendJson(404, ['success' => false, 'error' => 'Товар не знайдено']);
            }

            $update = $pdo->prepare('UPDATE products SET stock = stock + :quantity WHERE id = :id');
            $update->execute([':quantity' => $quantity, ':id' => $validId]);

            $select = $pdo->prepare('SELECT id, name, price, sku, stock FROM products WHERE id = :id');
            $select->execute([':id' => $validId]);
            sendJson(200, ['success' => true, 'data' => $select->fetch()]);
        } else {
            sendJson(400, ['success' => false, 'error' => 'Невідомий параметр action']);
        }
    } else {
        sendJson(405, ['success' => false, 'error' => 'Метод не підтримується']);
    }
} catch (Throwable $e) {
    handleServerError($e, true);
}