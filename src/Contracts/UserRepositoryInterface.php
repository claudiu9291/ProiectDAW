<?php
declare(strict_types=1);

namespace App\Contracts;

use App\Models\Role;
use App\Models\User;

interface UserRepositoryInterface
{
    public function findById(int $id): ?User;

    public function findByEmail(string $email): ?User;

    public function create(string $name, string $email, string $passwordHash, Role $role): int;

    public function createFarmerProfile(int $userId, string $farmName, ?int $localityId): void;

    public function hasFarmerProfile(int $userId): bool;

    public function updatePasswordHash(int $userId, string $hash): void;

    public function updateRole(int $userId, Role $role): void;

    /** @return list<User> */
    public function all(): array;

    public function count(): int;
}
