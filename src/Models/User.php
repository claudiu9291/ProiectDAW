<?php
declare(strict_types=1);

namespace App\Models;

/**
 * Utilizator autentificat (client, fermier sau administrator).
 */
final class User
{
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly string $email,
        public readonly Role $role,
        public readonly string $passwordHash = '',
        public readonly ?string $farmName = null,
        public readonly ?string $createdAt = null
    ) {
    }

    /** @param array<string, mixed> $row */
    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id'],
            (string) $row['name'],
            (string) $row['email'],
            Role::from((string) $row['role']),
            (string) ($row['password_hash'] ?? ''),
            isset($row['farm_name']) ? (string) $row['farm_name'] : null,
            isset($row['created_at']) ? (string) $row['created_at'] : null
        );
    }

    public function can(string $permission): bool
    {
        return $this->role->can($permission);
    }

    public function hasRole(Role ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function isAdmin(): bool
    {
        return $this->role === Role::Admin;
    }

    public function isFarmer(): bool
    {
        return $this->role === Role::Farmer;
    }

    /** Fermierul își poate gestiona doar propriile produse; administratorul le poate gestiona pe toate. */
    public function canManageProduct(AbstractProduct $product): bool
    {
        if ($this->can('product.manage_any')) {
            return true;
        }
        return $this->can('product.manage_own') && $product->getFarmerId() === $this->id;
    }
}
