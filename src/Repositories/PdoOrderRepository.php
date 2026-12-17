<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Contracts\OrderRepositoryInterface;
use App\Models\Order;
use PDO;
use Throwable;

final class PdoOrderRepository implements OrderRepositoryInterface
{
    private const SELECT = 'SELECT o.id, o.user_id, o.status, o.payment_provider, o.payment_reference, o.created_at, o.paid_at,
                                   u.name AS customer_name, u.email AS customer_email
                            FROM orders o INNER JOIN users u ON u.id = o.user_id';

    public function __construct(private readonly PDO $pdo)
    {
    }

    public function create(int $userId, array $items, string $paymentProvider): int
    {
        $this->pdo->beginTransaction();
        try {
            $this->pdo->prepare('INSERT INTO orders (user_id, status, payment_provider, created_at) VALUES (:user, :status, :provider, :created)')
                ->execute([':user' => $userId, ':status' => 'pending', ':provider' => $paymentProvider, ':created' => date('Y-m-d H:i:s')]);
            $orderId = (int) $this->pdo->lastInsertId();

            $insertItem = $this->pdo->prepare(
                'INSERT INTO order_items (order_id, product_id, quantity, unit_price) VALUES (:order, :product, :qty, :price)'
            );
            foreach ($items as $item) {
                $insertItem->execute([
                    ':order' => $orderId,
                    ':product' => $item['product_id'],
                    ':qty' => $item['quantity'],
                    ':price' => number_format($item['unit_price'], 2, '.', ''),
                ]);
            }
            $this->pdo->commit();
            return $orderId;
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function setPaymentReference(int $orderId, string $reference): void
    {
        $this->pdo->prepare('UPDATE orders SET payment_reference = :ref WHERE id = :id')->execute([':ref' => $reference, ':id' => $orderId]);
    }

    public function findById(int $orderId): ?Order
    {
        $stmt = $this->pdo->prepare(self::SELECT . ' WHERE o.id = :id');
        $stmt->execute([':id' => $orderId]);
        $row = $stmt->fetch();
        return $row ? $this->hydrate([$row])[0] : null;
    }

    public function findByReference(string $reference): ?Order
    {
        $stmt = $this->pdo->prepare(self::SELECT . ' WHERE o.payment_reference = :ref');
        $stmt->execute([':ref' => $reference]);
        $row = $stmt->fetch();
        return $row ? $this->hydrate([$row])[0] : null;
    }

    public function markPaid(int $orderId): bool
    {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare("UPDATE orders SET status = 'paid', paid_at = :paid WHERE id = :id AND status = 'pending'");
            $stmt->execute([':paid' => date('Y-m-d H:i:s'), ':id' => $orderId]);

            if ($stmt->rowCount() !== 1) {
                $this->pdo->rollBack();
                return false; // deja procesată (ex: webhook + redirect) – idempotent
            }

            $items = $this->pdo->prepare('SELECT product_id, quantity FROM order_items WHERE order_id = :id');
            $items->execute([':id' => $orderId]);
            $decrement = $this->pdo->prepare(
                'UPDATE products SET stock = CASE WHEN stock >= :qty1 THEN stock - :qty2 ELSE 0 END WHERE id = :product'
            );
            foreach ($items->fetchAll() as $item) {
                $decrement->execute([':qty1' => (int) $item['quantity'], ':qty2' => (int) $item['quantity'], ':product' => (int) $item['product_id']]);
            }

            $this->pdo->commit();
            return true;
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function markCancelled(int $orderId): bool
    {
        $stmt = $this->pdo->prepare("UPDATE orders SET status = 'cancelled' WHERE id = :id AND status = 'pending'");
        $stmt->execute([':id' => $orderId]);
        return $stmt->rowCount() === 1;
    }

    public function findByUser(int $userId): array
    {
        $stmt = $this->pdo->prepare(self::SELECT . ' WHERE o.user_id = :user ORDER BY o.created_at DESC, o.id DESC');
        $stmt->execute([':user' => $userId]);
        return $this->hydrate($stmt->fetchAll());
    }

    public function latest(int $limit = 50): array
    {
        $stmt = $this->pdo->prepare(self::SELECT . ' ORDER BY o.created_at DESC, o.id DESC LIMIT :limit');
        $stmt->bindValue(':limit', max(1, min($limit, 500)), PDO::PARAM_INT);
        $stmt->execute();
        return $this->hydrate($stmt->fetchAll());
    }

    public function count(): int
    {
        return (int) $this->pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
    }

    public function revenue(): float
    {
        $sql = "SELECT COALESCE(SUM(oi.quantity * oi.unit_price), 0)
                FROM order_items oi INNER JOIN orders o ON o.id = oi.order_id
                WHERE o.status = 'paid'";
        return round((float) $this->pdo->query($sql)->fetchColumn(), 2);
    }

    /**
     * Încarcă liniile tuturor comenzilor cu o singură interogare (evită problema N+1).
     *
     * @param list<array<string, mixed>> $rows
     * @return list<Order>
     */
    private function hydrate(array $rows): array
    {
        if ($rows === []) {
            return [];
        }
        $ids = array_map(static fn (array $r): int => (int) $r['id'], $rows);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->pdo->prepare(
            "SELECT oi.order_id, oi.product_id, oi.quantity, oi.unit_price, p.name AS product_name, p.slug
             FROM order_items oi INNER JOIN products p ON p.id = oi.product_id
             WHERE oi.order_id IN ({$placeholders})"
        );
        $stmt->execute($ids);

        $itemsByOrder = [];
        foreach ($stmt->fetchAll() as $item) {
            $itemsByOrder[(int) $item['order_id']][] = [
                'product_id' => (int) $item['product_id'],
                'product_name' => (string) $item['product_name'],
                'slug' => (string) $item['slug'],
                'quantity' => (int) $item['quantity'],
                'unit_price' => (float) $item['unit_price'],
            ];
        }

        return array_map(static fn (array $r): Order => new Order(
            (int) $r['id'],
            (int) $r['user_id'],
            (string) $r['status'],
            (string) $r['payment_provider'],
            $r['payment_reference'] !== null ? (string) $r['payment_reference'] : null,
            (string) $r['created_at'],
            $r['paid_at'] !== null ? (string) $r['paid_at'] : null,
            $itemsByOrder[(int) $r['id']] ?? [],
            (string) $r['customer_name'],
            (string) $r['customer_email']
        ), $rows);
    }
}
