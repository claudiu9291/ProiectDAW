<?php
declare(strict_types=1);

namespace App\Models;

/**
 * Factory: construiește tipul corect de produs (Bio / Tradițional) din date brute.
 */
final class ProductFactory
{
    /**
     * Creează un produs nou din datele unui formular (fără id).
     */
    public static function create(string $name, float $basePrice, int $stock, ?string $ecoCertificate): AbstractProduct
    {
        $ecoCertificate = $ecoCertificate !== null ? trim($ecoCertificate) : '';
        return $ecoCertificate !== ''
            ? new BioProduct($name, $basePrice, $stock, $ecoCertificate)
            : new TraditionalProduct($name, $basePrice, $stock);
    }

    /**
     * Hidratează un produs dintr-un rând returnat de baza de date.
     *
     * @param array<string, mixed> $row
     */
    public static function fromRow(array $row): AbstractProduct
    {
        $product = self::create(
            (string) $row['name'],
            (float) $row['base_price'],
            (int) $row['stock'],
            isset($row['eco_code']) ? (string) $row['eco_code'] : null
        );

        $product->setId((int) $row['id']);
        $product->setSlug((string) $row['slug']);
        $product->setDescription((string) ($row['description'] ?? ''));
        $product->setUnit((string) ($row['unit'] ?? 'buc'));
        $product->setImageFilename((string) $row['image_filename']);
        $product->setFarmer(
            (int) $row['farmer_id'],
            isset($row['farm_name']) ? (string) $row['farm_name'] : null,
            isset($row['locality']) ? trim((string) $row['locality'] . (isset($row['county']) ? ', jud. ' . $row['county'] : '')) : null
        );
        $product->setCategory(
            (int) $row['category_id'],
            isset($row['category_name']) ? (string) $row['category_name'] : null,
            isset($row['category_slug']) ? (string) $row['category_slug'] : null
        );
        $product->setCreatedAt(isset($row['created_at']) ? (string) $row['created_at'] : null);
        $product->setActive((bool) ($row['is_active'] ?? true));

        return $product;
    }
}
