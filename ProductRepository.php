<?php
declare(strict_types=1);

final class ProductRepository {
    public function all(): array {
        $sql = "SELECT id, name, price, quantity FROM products ORDER BY id DESC";
        return Database::pdo()->query($sql)->fetchAll();
    }

    public function findByName(string $name): ?array {
        $stmt = Database::pdo()->prepare("SELECT * FROM products WHERE name = ?");
        $stmt->execute([$name]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    // Ако продуктът съществува -> увеличава quantity; ако не -> създава
    public function addOrIncrease(string $name, float $price, int $quantity): void {
    $sql = "
        INSERT INTO products (name, price, quantity)
        VALUES (?, ?, ?)
        ON DUPLICATE KEY UPDATE
            price = VALUES(price),
            quantity = quantity + VALUES(quantity)
    ";
    $stmt = Database::pdo()->prepare($sql);
    $stmt->execute([$name, $price, $quantity]);
    }


    // Намалява наличността със проверка
    public function decreaseStock(string $name, int $qty): void {
        Database::pdo()->beginTransaction();
        try {
            $product = $this->findByName($name);
            if (!$product) {
                throw new \RuntimeException('Продуктът не е намерен.');
            }
            if ((int)$product['quantity'] < $qty) {
                throw new \RuntimeException('Няма достатъчно наличност.');
            }
            $stmt = Database::pdo()->prepare(
                "UPDATE products SET quantity = quantity - ? WHERE id = ?"
            );
            $stmt->execute([$qty, $product['id']]);
            Database::pdo()->commit();
        } catch (\Throwable $e) {
            Database::pdo()->rollBack();
            throw $e;
        }
    }

    // Бонус: обща стойност на наличната стока
    public function totalInventoryValue(): float {
        $sql = "SELECT SUM(price * quantity) AS total FROM products";
        $row = Database::pdo()->query($sql)->fetch();
        return (float)($row['total'] ?? 0.0);
    }
}
