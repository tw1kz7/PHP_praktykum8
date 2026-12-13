<?php

require_once __DIR__ . '/security.php';

$errors = [];

try {
    /** @var PDO $pdo */
    $pdo = require_once __DIR__ . '/db.php';

    $rawId = $_GET['id'] ?? ($_POST['id'] ?? null);
    $id = filter_var($rawId, FILTER_VALIDATE_INT);
    if ($id === false || $id <= 0) {
        http_response_code(400);
        exit('Некоректний ідентифікатор товару.');
    }

    $stmt = $pdo->prepare('SELECT id, name, price, sku, stock FROM products WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $product = $stmt->fetch();

    if (!$product) {
        http_response_code(404);
        exit('Товар не знайдено.');
    }

    $name = (string)$product['name'];
    $price = (string)$product['price'];
    $sku = (string)$product['sku'];
    $stock = (string)$product['stock'];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verifyCsrfToken($_POST['csrf_token'] ?? null);

        $name = trim((string)($_POST['name'] ?? ''));
        $price = trim((string)($_POST['price'] ?? ''));
        $sku = trim((string)($_POST['sku'] ?? ''));
        $stock = trim((string)($_POST['stock'] ?? ''));

        $validation = validateProductData($_POST);
        $errors = $validation['errors'];

        if (empty($errors)) {
            $updateStmt = $pdo->prepare(
                'UPDATE products SET name = :name, price = :price, sku = :sku, stock = :stock WHERE id = :id'
            );
            $updateStmt->execute([
                ':name' => $validation['data']['name'],
                ':price' => $validation['data']['price'],
                ':sku' => $validation['data']['sku'],
                ':stock' => $validation['data']['stock'],
                ':id' => $id,
            ]);

            header('Location: index.php');
            exit;
        }
    }
} catch (Throwable $e) {
    handleServerError($e);
}
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Редагувати товар</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 550px; margin: 30px auto; padding: 0 15px; line-height: 1.5; }
        .field { margin-bottom: 12px; }
        label { display: block; font-weight: bold; margin-bottom: 4px; }
        input { width: 100%; padding: 8px; box-sizing: border-box; }
        .errors { color: #b00020; margin-bottom: 12px; }
        button { padding: 8px 14px; cursor: pointer; }
    </style>
</head>
<body>

<h2>Редагувати товар #<?= e($id) ?></h2>

<?php if (!empty($errors)): ?>
    <ul class="errors">
        <?php foreach ($errors as $error): ?>
            <li><?= e($error) ?></li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<form method="POST" action="edit.php?id=<?= e($id) ?>">
    <?= csrfField() ?>
    <input type="hidden" name="id" value="<?= e($id) ?>">
    <div class="field">
        <label for="name">Назва товару:</label>
        <input type="text" id="name" name="name" value="<?= e($name) ?>" required>
    </div>
    <div class="field">
        <label for="price">Ціна:</label>
        <input type="number" id="price" name="price" step="0.01" min="0.01" value="<?= e($price) ?>" required>
    </div>
    <div class="field">
        <label for="sku">Артикул (SKU):</label>
        <input type="text" id="sku" name="sku" pattern="[A-Za-z]+-[0-9]+" title="Формат: ABC-123" value="<?= e($sku) ?>" required>
    </div>
    <div class="field">
        <label for="stock">Кількість на складі:</label>
        <input type="number" id="stock" name="stock" step="1" min="0" value="<?= e($stock) ?>" required>
    </div>
    <button type="submit">Оновити</button>
    <a href="index.php" style="margin-left: 10px;">Назад до каталогу</a>
</form>

</body>
</html>