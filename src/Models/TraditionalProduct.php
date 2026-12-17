<?php
declare(strict_types=1);

namespace App\Models;

/**
 * Produs tradițional de la fermier, fără certificare ecologică: se vinde la prețul de bază.
 */
class TraditionalProduct extends AbstractProduct
{
    public function calculateFinalPrice(): float
    {
        return $this->basePrice;
    }

    public function getDiscountPercent(): float
    {
        return 0.0;
    }

    public function getType(): string
    {
        return 'traditional';
    }

    public function getTypeLabel(): string
    {
        return 'Tradițional';
    }
}
