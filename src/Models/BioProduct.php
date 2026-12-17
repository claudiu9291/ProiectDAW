<?php
declare(strict_types=1);

namespace App\Models;

use InvalidArgumentException;

/**
 * Produs ecologic certificat RO-ECO: primește automat o reducere de 5%.
 */
class BioProduct extends AbstractProduct
{
    public const ECO_DISCOUNT = 0.05;
    public const CERTIFICATE_PATTERN = '/^RO-ECO-\d{3,6}$/';

    private string $certificatEco;

    public function __construct(string $name, float $basePrice, int $stock, string $certificatEco)
    {
        parent::__construct($name, $basePrice, $stock);
        $this->setCertificatEco($certificatEco);
    }

    public function setCertificatEco(string $certificatEco): void
    {
        $certificatEco = strtoupper(trim($certificatEco));
        if (!preg_match(self::CERTIFICATE_PATTERN, $certificatEco)) {
            throw new InvalidArgumentException('Format certificat BIO invalid (ex: RO-ECO-123).');
        }
        $this->certificatEco = $certificatEco;
    }

    public function calculateFinalPrice(): float
    {
        return round($this->basePrice * (1 - self::ECO_DISCOUNT), 2);
    }

    public function getDiscountPercent(): float
    {
        return self::ECO_DISCOUNT * 100;
    }

    public function getType(): string
    {
        return 'bio';
    }

    public function getTypeLabel(): string
    {
        return 'Bio certificat';
    }

    public function getCertificatEco(): string
    {
        return $this->certificatEco;
    }
}
