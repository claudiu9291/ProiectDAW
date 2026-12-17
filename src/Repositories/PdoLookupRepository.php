<?php
declare(strict_types=1);

namespace App\Repositories;

use PDO;

/**
 * Date de referință: categorii, județe și localități.
 */
final class PdoLookupRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /** @return list<array{id:int, name:string, slug:string, products:int}> */
    public function categories(): array
    {
        $rows = $this->pdo->query(
            'SELECT c.id, c.name, c.slug, COUNT(p.id) AS products
             FROM categories c LEFT JOIN products p ON p.category_id = c.id AND p.is_active = 1
             GROUP BY c.id, c.name, c.slug ORDER BY c.name'
        )->fetchAll();

        return array_map(static fn (array $r): array => [
            'id' => (int) $r['id'],
            'name' => (string) $r['name'],
            'slug' => (string) $r['slug'],
            'products' => (int) $r['products'],
        ], $rows);
    }

    /** @return array{id:int, name:string, slug:string}|null */
    public function categoryBySlug(string $slug): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id, name, slug FROM categories WHERE slug = :slug');
        $stmt->execute([':slug' => $slug]);
        $row = $stmt->fetch();
        return $row ? ['id' => (int) $row['id'], 'name' => (string) $row['name'], 'slug' => (string) $row['slug']] : null;
    }

    public function categoryExists(int $id): bool
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM categories WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return (int) $stmt->fetchColumn() > 0;
    }

    /** @return list<array{id:int, name:string, county:string}> */
    public function localities(): array
    {
        $rows = $this->pdo->query(
            'SELECT l.id, l.name, c.name AS county FROM localities l INNER JOIN counties c ON c.id = l.county_id ORDER BY c.name, l.name'
        )->fetchAll();

        return array_map(static fn (array $r): array => [
            'id' => (int) $r['id'],
            'name' => (string) $r['name'],
            'county' => (string) $r['county'],
        ], $rows);
    }

    public function localityExists(int $id): bool
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM localities WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return (int) $stmt->fetchColumn() > 0;
    }
}
