<?php

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function e(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function getCsrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(getCsrfToken()) . '">';
}

function verifyCsrfToken(?string $token, bool $isJson = false): void
{
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    if ($sessionToken === '' || !is_string($token) || !hash_equals($sessionToken, $token)) {
        http_response_code(403);
        if ($isJson) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'error' => 'Недійсний CSRF-токен'], JSON_UNESCAPED_UNICODE);
        } else {
            echo 'Недійсний CSRF-токен';
        }
        exit;
    }
}

function validateProductData(array $input): array
{
    $errors = [];

    $name = trim((string)($input['name'] ?? ''));
    $price = trim((string)($input['price'] ?? ''));
    $sku = trim((string)($input['sku'] ?? ''));
    $stock = trim((string)($input['stock'] ?? ''));

    if ($name === '') {
        $errors[] = 'Назва товару є обовʼязковою.';
    }

    if ($price === '' || !is_numeric($price) || (float)$price <= 0) {
        $errors[] = 'Ціна має бути числом більшим за 0.';
    }

    if ($sku === '' || !preg_match('/^[A-Za-z]+-\d+$/', $sku)) {
        $errors[] = 'Артикул (SKU) є обовʼязковим і має відповідати формату ABC-123.';
    }

    if ($stock === '' || filter_var($stock, FILTER_VALIDATE_INT) === false || (int)$stock < 0) {
        $errors[] = 'Залишок на складі має бути цілим невідʼємним числом.';
    }

    return [
        'errors' => $errors,
        'data' => [
            'name' => $name,
            'price' => (float)$price,
            'sku' => $sku,
            'stock' => (int)$stock,
        ],
    ];
}

function handleServerError(Throwable $e, bool $isJson = false): never
{
    error_log('[SecurityAudit Error] ' . $e->getMessage());
    http_response_code(500);

    if ($isJson) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'error' => 'Внутрішня помилка сервера.'], JSON_UNESCAPED_UNICODE);
    } else {
        echo '<p>Виникла внутрішня помилка сервера. Спробуйте пізніше.</p>';
    }
    exit;
}