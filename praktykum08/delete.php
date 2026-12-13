<?php

require_once __DIR__ . '/security.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Метод не підтримується. Видалення дозволено лише через POST-форму.');
}

verifyCsrfToken($_POST['csrf_token'] ?? null);

$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
if ($id === false || $id <= 0) {
    http_response_code(400);
    exit('Некоректний ідентифікатор товару.');
}

try {
    /** @var PDO $pdo */
    $pdo = require_once __DIR__ . '/db.php';

    $stmt = $pdo->prepare('DELETE FROM products WHERE id = :id');
    $stmt->execute([':id' => $id]);

    header('Location: index.php');
    exit;
} catch (Throwable $e) {
    handleServerError($e);
}