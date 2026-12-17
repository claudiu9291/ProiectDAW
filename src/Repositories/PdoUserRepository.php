<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Contracts\UserRepositoryInterface;
use App\Models\Role;
use App\Models\User;
use PDO;

final class PdoUserRepository implements UserRepositoryInterface
{
    private const SELECT = 'SELECT u.id, u.name, u.email, u.password_hash, u.role, u.created_at, f.farm_name
                            FROM users u LEFT JOIN farmers f ON f.user_id = u.id';

    public function __construct(private readonly PDO $pdo)
    {
    }

    public function findById(int $id): ?User
    {
        $stmt = $this->pdo->prepare(self::SELECT . ' WHERE u.id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ? User::fromRow($row) : null;
    }

    public function findByEmail(string $email): ?User
    {
        $stmt = $this->pdo->prepare(self::SELECT . ' WHERE u.email = :email');
        $stmt->execute([':email' => strtolower(trim($email))]);
        $row = $stmt->fetch();
        return $row ? User::fromRow($row) : null;
    }

    public function create(string $name, string $email, string $passwordHash, Role $role): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO users (name, email, password_hash, role, created_at) VALUES (:name, :email, :hash, :role, :created)'
        );
        $stmt->execute([
            ':name' => $name,
            ':email' => strtolower(trim($email)),
            ':hash' => $passwordHash,
            ':role' => $role->value,
            ':created' => date('Y-m-d H:i:s'),
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function createFarmerProfile(int $userId, string $farmName, ?int $localityId): void
    {
        $stmt = $this->pdo->prepare('INSERT INTO farmers (user_id, farm_name, locality_id) VALUES (:user, :farm, :locality)');
        $stmt->bindValue(':user', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':farm', $farmName);
        $stmt->bindValue(':locality', $localityId, $localityId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->execute();
    }

    public function hasFarmerProfile(int $userId): bool
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM farmers WHERE user_id = :id');
        $stmt->execute([':id' => $userId]);
        return (int) $stmt->fetchColumn() > 0;
    }

    public function updatePasswordHash(int $userId, string $hash): void
    {
        $this->pdo->prepare('UPDATE users SET password_hash = :hash WHERE id = :id')->execute([':hash' => $hash, ':id' => $userId]);
    }

    public function updateRole(int $userId, Role $role): void
    {
        $this->pdo->prepare('UPDATE users SET role = :role WHERE id = :id')->execute([':role' => $role->value, ':id' => $userId]);
    }

    public function all(): array
    {
        $rows = $this->pdo->query(self::SELECT . ' ORDER BY u.id ASC')->fetchAll();
        return array_map([User::class, 'fromRow'], $rows);
    }

    public function count(): int
    {
        return (int) $this->pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    }
}
