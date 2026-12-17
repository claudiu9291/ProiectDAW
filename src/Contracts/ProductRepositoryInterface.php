<?php
declare(strict_types=1);

namespace App\Contracts;

use App\Models\AbstractProduct;

interface ProductRepositoryInterface
{
    /** @return list<AbstractProduct> */
    public function search(?string $query = null, ?int $categoryId = null, int $limit = 48, int $offset = 0): array;

    public function countSearch(?string $query = null, ?int $categoryId = null): int;

    public function findById(int $id, bool $includeInactive = false): ?AbstractProduct;

    public function findBySlug(string $slug): ?AbstractProduct;

    /** @return list<AbstractProduct> */
    public function findByFarmer(?int $farmerId): array;

    public function save(AbstractProduct $product): int;

    public function delete(int $id): bool;

    public function slugExists(string $slug, ?int $exceptId = null): bool;

    public function count(): int;
}
