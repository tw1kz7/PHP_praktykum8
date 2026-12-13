<?php

require_once __DIR__ . '/security.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Метод не підтримується. Використовуйте POST.');
}

verifyCsrfToken($_POST['csrf_token'] ?? null);

$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
$quantity = filter_var($_POST['quantity'] ?? null, FILTER_VALIDATE_INT);

if ($id === false || $id <= 0 || $quantity === false || $quantity <= 0) {
    http_response_code(400);
    exit('Некоректні дані для поповнення залишку.');
}

try {
    /** @var PDO $pdo */
    $pdo = require_once __DIR__ . '/db.php';

    $stmt = $pdo->prepare('UPDATE products SET stock = stock + :quantity WHERE id = :id');
    $stmt->execute([
        ':quantity' => $quantity,
        ':id' => $id,
    ]);

    header('Location: index.php');
    exit;
} catch (Throwable $e) {
    handleServerError($e);
}