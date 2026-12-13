<?php

require_once __DIR__ . '/security.php';

try {
    /** @var PDO $pdo */
    $pdo = require_once __DIR__ . '/db.php';

    getCsrfToken();

    $searchSku = trim((string)($_GET['sku'] ?? ''));

    if ($searchSku !== '') {
        $stmt = $pdo->prepare('SELECT id, name, price, sku, stock FROM products WHERE sku = :sku ORDER BY id ASC');
        $stmt->execute([':sku' => $searchSku]);
        $products = $stmt->fetchAll();
    } else {
        $products = $pdo->query('SELECT id, name, price, sku, stock FROM products ORDER BY id ASC')->fetchAll();
    }

    $totalRow = $pdo->query('SELECT COALESCE(SUM(price * stock), 0) AS total FROM products')->fetch();
    $totalStockValue = (float)($totalRow['total'] ?? 0);
} catch (Throwable $e) {
    handleServerError($e);
}
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Інтернет-магазин - Каталог товарів (Захищена версія)</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 1000px; margin: 30px auto; padding: 0 15px; line-height: 1.5; }
        .toolbar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; gap: 12px; flex-wrap: wrap; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border: 1px solid #ccc; padding: 8px 10px; text-align: left; }
        th { background-color: #f4f4f4; }
        .inline-form { display: inline-flex; gap: 6px; align-items: center; margin: 0; }
        input[type="text"], input[type="number"] { padding: 6px; }
        button, .btn { padding: 6px 10px; cursor: pointer; text-decoration: none; border: 1px solid #888; background: #f8f8f8; color: #000; border-radius: 4px; font-size: 14px; }
        .btn-danger { border-color: #b00020; color: #b00020; }
        .actions { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }
    </style>
</head>
<body>

<h2>Каталог товарів інтернет-магазину</h2>
<p><strong>Загальна вартість складу:</strong> <?= e(number_format($totalStockValue, 2, '.', ' ')) ?> грн</p>

<div class="toolbar">
    <form method="GET" action="index.php" class="inline-form">
        <label for="sku">Пошук за SKU:</label>
        <input type="text" id="sku" name="sku" value="<?= e($searchSku) ?>" placeholder="Наприклад: LAP-101">
        <button type="submit">Знайти</button>
        <?php if ($searchSku !== ''): ?>
            <a href="index.php" class="btn">Скинути</a>
        <?php endif; ?>
    </form>

    <a href="add.php" class="btn">+ Додати новий товар</a>
</div>

<table>
    <thead>
    <tr>
        <th>ID</th>
        <th>Назва (name)</th>
        <th>Ціна (price)</th>
        <th>Артикул (sku)</th>
        <th>Залишок (stock)</th>
        <th>Поповнити залишок (CSRF)</th>
        <th>Дії</th>
    </tr>
    </thead>
    <tbody>
    <?php if (empty($products)): ?>
        <tr>
            <td colspan="7">Товарів не знайдено.</td>
        </tr>
    <?php else: ?>
        <?php foreach ($products as $product): ?>
            <tr>
                <td><?= e($product['id']) ?></td>
                <td><?= e($product['name']) ?></td>
                <td><?= e(number_format((float)$product['price'], 2, '.', '')) ?> грн</td>
                <td><?= e($product['sku']) ?></td>
                <td><?= e($product['stock']) ?> шт.</td>
                <td>
                    <form method="POST" action="restock.php" class="inline-form">
                        <?= csrfField() ?>
                        <input type="hidden" name="id" value="<?= e($product['id']) ?>">
                        <input type="number" name="quantity" min="1" step="1" value="1" style="width: 65px;" required>
                        <button type="submit">+ Поповнити</button>
                    </form>
                </td>
                <td>
                    <div class="actions">
                        <a href="edit.php?id=<?= e($product['id']) ?>" class="btn">Редагувати</a>
                        <form method="POST" action="delete.php" class="inline-form" onsubmit="return confirm('Видалити товар «<?= e($product['name']) ?>»?');">
                            <?= csrfField() ?>
                            <input type="hidden" name="id" value="<?= e($product['id']) ?>">
                            <button type="submit" class="btn btn-danger">Видалити</button>
                        </form>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
    <?php endif; ?>
    </tbody>
</table>

</body>
</html>