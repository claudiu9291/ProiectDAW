<?php
declare(strict_types=1);

namespace Tests\Support;

use App\Contracts\UserRepositoryInterface;
use App\Models\Role;
use App\Models\User;

/**
 * Dublură de test (fake) pentru UserRepositoryInterface – permite testarea AuthService fără bază de date.
 */
final class InMemoryUserRepository implements UserRepositoryInterface
{
    /** @var array<int, User> */
    private array $users = [];
    /** @var array<int, string> */
    private array $farms = [];

    public function findById(int $id): ?User
    {
        return $this->users[$id] ?? null;
    }

    public function findByEmail(string $email): ?User
    {
        foreach ($this->users as $user) {
            if ($user->email === strtolower($email)) {
                return $user;
            }
        }
        return null;
    }

    public function create(string $name, string $email, string $passwordHash, Role $role): int
    {
        $id = count($this->users) + 1;
        $this->users[$id] = new User($id, $name, strtolower($email), $role, $passwordHash);
        return $id;
    }

    public function createFarmerProfile(int $userId, string $farmName, ?int $localityId): void
    {
        $this->farms[$userId] = $farmName;
    }

    public function hasFarmerProfile(int $userId): bool
    {
        return isset($this->farms[$userId]);
    }

    public function updatePasswordHash(int $userId, string $hash): void
    {
        $u = $this->users[$userId];
        $this->users[$userId] = new User($u->id, $u->name, $u->email, $u->role, $hash);
    }

    public function updateRole(int $userId, Role $role): void
    {
        $u = $this->users[$userId];
        $this->users[$userId] = new User($u->id, $u->name, $u->email, $role, $u->passwordHash);
    }

    public function all(): array
    {
        return array_values($this->users);
    }

    public function count(): int
    {
        return count($this->users);
    }
}
