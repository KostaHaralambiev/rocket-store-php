<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/Bootstrap.php';

$repo = new ProductRepository();
$message = null;
$error = null;

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // CSRF
        if (!verify_csrf($_POST['csrf'] ?? null)) {
            throw new RuntimeException('Невалиден CSRF токен.');
        }

        $action = $_POST['action'] ?? '';
        if ($action === 'add') {
            $name = trim($_POST['name'] ?? '');
            $price = $_POST['price'] ?? '';
            $qty = $_POST['quantity'] ?? '';

            // Валидация
            if (!str_not_empty($name) || !is_valid_price($price) || !is_positive_int($qty)) {
                throw new RuntimeException('Моля, попълнете коректно: име, цена (число) и количество (цяло число > 0).');
            }

            $repo->addOrIncrease($name, (float)$price, (int)$qty);
            $message = "Успешно добавихме/обновихме продукта „" . e($name) . "“.";
        } elseif ($action === 'sell') {
            $name = trim($_POST['name_sell'] ?? '');
            $qty = $_POST['quantity_sell'] ?? '';

            if (!str_not_empty($name) || !is_positive_int($qty)) {
                throw new RuntimeException('Моля, попълнете коректно: име и количество (цяло число > 0).');
            }

            $repo->decreaseStock($name, (int)$qty);
            $message = "Намалихме наличността на „" . e($name) . "“ с " . (int)$qty . ".";
        }
    }
} catch (Throwable $t) {
    $error = $t->getMessage();
}

$products = $repo->all();
$total = $repo->totalInventoryValue();
?>
<!doctype html>
<html lang="bg">
<head>
  <meta charset="utf-8">
  <title>Rocket Store – Products</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <style>
    body{font-family:system-ui,-apple-system,Segoe UI,Roboto,Arial,sans-serif;margin:24px;line-height:1.4}
    .wrap{max-width:980px;margin:0 auto}
    h1{margin:0 0 16px}
    .flash{padding:10px;border-radius:8px;margin:12px 0}
    .flash.ok{background:#e7f7ee;border:1px solid #bfe3cd}
    .flash.err{background:#fdeaea;border:1px solid #f4c7c7}
    table{border-collapse:collapse;width:100%;margin:16px 0}
    th,td{border:1px solid #ddd;padding:8px;text-align:left}
    th{background:#f7f7f7}
    form{border:1px solid #eee;padding:12px;border-radius:10px;margin:16px 0}
    .row{display:flex;gap:12px;flex-wrap:wrap}
    .row .col{flex:1;min-width:200px}
    input[type=text],input[type=number]{width:100%;padding:8px;border:1px solid #ccc;border-radius:8px}
    button{padding:10px 14px;border:0;border-radius:10px;cursor:pointer;background:#111;color:#fff}
    .muted{color:#666}
  </style>
</head>
<body>
<div class="wrap">
  <h1>Rocket Store – Продукти</h1>

  <?php if ($message): ?>
    <div class="flash ok"><?= e($message) ?></div>
  <?php endif; ?>
  <?php if ($error): ?>
    <div class="flash err"><?= e($error) ?></div>
  <?php endif; ?>

  <p class="muted">Обща стойност на наличната стока: <strong><?= number_format($total, 2, '.', ' ') ?> лв.</strong></p>

  <table>
    <thead>
      <tr><th>ID</th><th>Име</th><th>Цена</th><th>Наличност</th></tr>
    </thead>
    <tbody>
    <?php foreach ($products as $p): ?>
      <tr>
        <td><?= (int)$p['id'] ?></td>
        <td><?= e($p['name']) ?></td>
        <td><?= number_format((float)$p['price'], 2, '.', ' ') ?> лв.</td>
        <td><?= (int)$p['quantity'] ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>

  <h2>Добавяне / обновяване на продукт</h2>
  <form method="post" id="form-add">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="action" value="add">
    <div class="row">
      <div class="col">
        <label>Име</label>
        <input type="text" name="name" required>
      </div>
      <div class="col">
        <label>Цена (лв.)</label>
        <input type="number" name="price" step="0.01" min="0.01" required>
      </div>
      <div class="col">
        <label>Количество</label>
        <input type="number" name="quantity" step="1" min="1" required>
      </div>
    </div>
    <button type="submit">Запази</button>
  </form>

  <h2>Намаляване на наличност</h2>
  <form method="post" id="form-sell">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="action" value="sell">
    <div class="row">
      <div class="col">
        <label>Име</label>
        <input type="text" name="name_sell" required>
      </div>
      <div class="col">
        <label>Количество</label>
        <input type="number" name="quantity_sell" step="1" min="1" required>
      </div>
    </div>
    <button type="submit">Намали</button>
  </form>
</div>

<script>
// Малка фронтенд валидация
document.getElementById('form-add').addEventListener('submit', function(e){
  const price = parseFloat(this.price.value);
  const qty = parseInt(this.quantity.value, 10);
  if (isNaN(price) || price < 0.01 || isNaN(qty) || qty <= 0) {
    e.preventDefault();
    alert('Провери цена и количество.');
  }
});
document.getElementById('form-sell').addEventListener('submit', function(e){
  const qty = parseInt(this.quantity_sell.value, 10);
  if (isNaN(qty) || qty <= 0) {
    e.preventDefault();
    alert('Въведи коректно количество.');
  }
});
</script>
</body>
</html>
