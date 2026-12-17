<?php
declare(strict_types=1);

namespace App\Models;

/**
 * Rolurile utilizatorilor și drepturile asociate (autorizare pe bază de roluri – RBAC).
 */
enum Role: string
{
    case Customer = 'customer';
    case Farmer = 'farmer';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::Customer => 'Client',
            self::Farmer => 'Fermier',
            self::Admin => 'Administrator',
        };
    }

    /** @return list<string> */
    public function permissions(): array
    {
        $customer = ['order.create', 'order.view_own'];
        $farmer = [...$customer, 'product.create', 'product.manage_own'];

        return match ($this) {
            self::Customer => $customer,
            self::Farmer => $farmer,
            self::Admin => [...$farmer, 'product.manage_any', 'order.view_all', 'admin.access', 'user.manage', 'log.view'],
        };
    }

    public function can(string $permission): bool
    {
        return in_array($permission, $this->permissions(), true);
    }
}
