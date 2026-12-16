<?php

require_once __DIR__ . '/../core/HttpException.php';
require_once __DIR__ . '/../core/Logger.php';

/**
 * Customer-facing actions for the logged-in user (cart, checkout, own orders)
 * and the admin dashboard statistics. Every query is scoped to $userId taken
 * from the verified JWT, so a user can never read or change another user's data.
 */
class ShopService
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function getCart(int $userId): array
    {
        $cartId = $this->cartId($userId);
        $statement = $this->pdo->prepare(
            'SELECT ci.product_id, ci.quantity, p.name, p.price, p.image_url,
                    ROUND(p.price * ci.quantity, 2) AS line_total
             FROM cart_items ci JOIN products p ON p.product_id = ci.product_id
             WHERE ci.cart_id = :cart ORDER BY ci.cart_item_id'
        );
        $statement->execute(['cart' => $cartId]);
        $items = $statement->fetchAll();

        $total = 0.0;
        $count = 0;
        foreach ($items as $item) {
            $total += (float) $item['line_total'];
            $count += (int) $item['quantity'];
        }

        return [
            'cart_id' => $cartId,
            'items' => $items,
            'item_count' => $count,
            'total' => number_format($total, 2, '.', ''),
        ];
    }

    public function addToCart(int $userId, array $data): array
    {
        $productId = self::positiveInt($data['product_id'] ?? null, 'Product id');
        $quantity = self::quantity($data['quantity'] ?? 1);
        $this->assertProductExists($productId);

        $statement = $this->pdo->prepare(
            'INSERT INTO cart_items (cart_id, product_id, quantity) VALUES (:cart, :product, :qty)
             ON DUPLICATE KEY UPDATE quantity = LEAST(quantity + VALUES(quantity), 99)'
        );
        $statement->execute(['cart' => $this->cartId($userId), 'product' => $productId, 'qty' => $quantity]);

        return $this->getCart($userId);
    }

    public function setQuantity(int $userId, int $productId, array $data): array
    {
        $quantity = self::quantity($data['quantity'] ?? null);
        $statement = $this->pdo->prepare(
            'UPDATE cart_items SET quantity = :qty WHERE cart_id = :cart AND product_id = :product'
        );
        $statement->execute(['qty' => $quantity, 'cart' => $this->cartId($userId), 'product' => $productId]);
        if ($statement->rowCount() === 0 && !$this->inCart($userId, $productId)) {
            throw new HttpException(404, 'This product is not in your cart.');
        }
        return $this->getCart($userId);
    }

    public function removeFromCart(int $userId, int $productId): array
    {
        $statement = $this->pdo->prepare('DELETE FROM cart_items WHERE cart_id = :cart AND product_id = :product');
        $statement->execute(['cart' => $this->cartId($userId), 'product' => $productId]);
        if ($statement->rowCount() === 0) {
            throw new HttpException(404, 'This product is not in your cart.');
        }
        return $this->getCart($userId);
    }

    /** Turns the cart into an order with items and a (simulated) paid payment, in one transaction. */
    public function checkout(int $userId): array
    {
        $cart = $this->getCart($userId);
        if ($cart['items'] === []) {
            throw new InvalidArgumentException('Your cart is empty.');
        }

        $this->pdo->beginTransaction();
        try {
            $this->pdo->prepare('INSERT INTO orders (user_id, order_date) VALUES (:user, CURDATE())')
                ->execute(['user' => $userId]);
            $orderId = (int) $this->pdo->lastInsertId();

            $insertItem = $this->pdo->prepare(
                'INSERT INTO order_items (order_id, product_id, quantity) VALUES (:order, :product, :qty)'
            );
            foreach ($cart['items'] as $item) {
                $insertItem->execute(['order' => $orderId, 'product' => $item['product_id'], 'qty' => $item['quantity']]);
            }

            $this->pdo->prepare("INSERT INTO payments (order_id, status) VALUES (:order, 'paid')")
                ->execute(['order' => $orderId]);
            $this->pdo->prepare('DELETE FROM cart_items WHERE cart_id = :cart')
                ->execute(['cart' => $cart['cart_id']]);

            $this->pdo->commit();
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }

        Logger::info('Order placed', ['user_id' => $userId, 'order_id' => $orderId, 'total' => $cart['total']]);
        return $this->getOrder($userId, $orderId);
    }

    public function myOrders(int $userId): array
    {
        $statement = $this->pdo->prepare('SELECT order_id FROM orders WHERE user_id = :user ORDER BY order_id DESC');
        $statement->execute(['user' => $userId]);
        return array_map(fn ($row) => $this->getOrder($userId, (int) $row['order_id']), $statement->fetchAll());
    }

    public function getOrder(int $userId, int $orderId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT o.order_id, o.order_date, COALESCE(pay.status, \'pending\') AS payment_status
             FROM orders o LEFT JOIN payments pay ON pay.order_id = o.order_id
             WHERE o.order_id = :order AND o.user_id = :user'
        );
        $statement->execute(['order' => $orderId, 'user' => $userId]);
        $order = $statement->fetch();
        if ($order === false) {
            throw new HttpException(404, 'Order not found.');
        }

        $items = $this->pdo->prepare(
            'SELECT oi.product_id, oi.quantity, p.name, p.price, p.image_url,
                    ROUND(p.price * oi.quantity, 2) AS line_total
             FROM order_items oi JOIN products p ON p.product_id = oi.product_id
             WHERE oi.order_id = :order ORDER BY oi.item_id'
        );
        $items->execute(['order' => $orderId]);
        $order['items'] = $items->fetchAll();
        $order['total'] = number_format(array_sum(array_map(fn ($i) => (float) $i['line_total'], $order['items'])), 2, '.', '');

        return $order;
    }

    public function adminStats(): array
    {
        $counts = [];
        foreach (['users', 'categories', 'products', 'carts', 'cart_items', 'orders', 'payments', 'order_items'] as $table) {
            $counts[$table] = (int) $this->pdo->query('SELECT COUNT(*) FROM ' . $table)->fetchColumn();
        }

        $revenue = $this->pdo->query(
            "SELECT COALESCE(SUM(p.price * oi.quantity), 0)
             FROM order_items oi
             JOIN products p ON p.product_id = oi.product_id
             JOIN payments pay ON pay.order_id = oi.order_id AND pay.status = 'paid'"
        )->fetchColumn();

        $recent = $this->pdo->query(
            "SELECT o.order_id, o.order_date, u.name AS customer, COALESCE(pay.status, 'pending') AS payment_status,
                    ROUND(COALESCE(SUM(p.price * oi.quantity), 0), 2) AS total
             FROM orders o
             JOIN users u ON u.user_id = o.user_id
             LEFT JOIN payments pay ON pay.order_id = o.order_id
             LEFT JOIN order_items oi ON oi.order_id = o.order_id
             LEFT JOIN products p ON p.product_id = oi.product_id
             GROUP BY o.order_id, o.order_date, u.name, pay.status
             ORDER BY o.order_id DESC LIMIT 5"
        )->fetchAll();

        return [
            'counts' => $counts,
            'revenue_paid' => number_format((float) $revenue, 2, '.', ''),
            'recent_orders' => $recent,
        ];
    }

    private function cartId(int $userId): int
    {
        $this->pdo->prepare('INSERT IGNORE INTO carts (user_id) VALUES (:user)')->execute(['user' => $userId]);
        $statement = $this->pdo->prepare('SELECT cart_id FROM carts WHERE user_id = :user');
        $statement->execute(['user' => $userId]);
        return (int) $statement->fetchColumn();
    }

    private function inCart(int $userId, int $productId): bool
    {
        $statement = $this->pdo->prepare('SELECT 1 FROM cart_items WHERE cart_id = :cart AND product_id = :product');
        $statement->execute(['cart' => $this->cartId($userId), 'product' => $productId]);
        return $statement->fetchColumn() !== false;
    }

    private function assertProductExists(int $productId): void
    {
        $statement = $this->pdo->prepare('SELECT 1 FROM products WHERE product_id = :id');
        $statement->execute(['id' => $productId]);
        if ($statement->fetchColumn() === false) {
            throw new HttpException(404, 'Product not found.');
        }
    }

    private static function positiveInt($value, string $label): int
    {
        $validated = filter_var($value, FILTER_VALIDATE_INT);
        if ($validated === false || $validated < 1) {
            throw new InvalidArgumentException($label . ' must be a positive integer.');
        }
        return $validated;
    }

    private static function quantity($value): int
    {
        $validated = filter_var($value, FILTER_VALIDATE_INT);
        if ($validated === false || $validated < 1 || $validated > 99) {
            throw new InvalidArgumentException('Quantity must be an integer between 1 and 99.');
        }
        return $validated;
    }
}
