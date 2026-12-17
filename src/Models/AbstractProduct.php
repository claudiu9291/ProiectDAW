<?php
declare(strict_types=1);

namespace App\Models;

use App\Security\InputSanitizer;
use InvalidArgumentException;

/**
 * Clasa abstractă de bază pentru produse (moștenită de BioProduct și TraditionalProduct).
 * Conține validările comune; prețul final este calculat polimorfic de fiecare subclasă.
 */
abstract class AbstractProduct
{
    public const UNITS = ['kg', 'g', 'buc', 'litru', 'borcan', 'legătură'];
    public const MAX_PRICE = 100000.0;

    protected ?int $id = null;
    protected string $name;
    protected string $slug = '';
    protected string $description = '';
    protected float $basePrice;
    protected int $stock;
    protected string $unit = 'buc';
    protected ?int $farmerId = null;
    protected ?string $farmName = null;
    protected ?int $categoryId = null;
    protected ?string $categoryName = null;
    protected ?string $categorySlug = null;
    protected ?string $locality = null;
    protected string $imageFilename = 'default_honey.jpg';
    protected ?string $createdAt = null;
    protected bool $active = true;

    public function __construct(string $name, float $basePrice, int $stock)
    {
        $this->setName($name);
        $this->setBasePrice($basePrice);
        $this->setStock($stock);
    }

    /** Prețul plătit de client (fiecare tip de produs aplică propria regulă). */
    abstract public function calculateFinalPrice(): float;

    abstract public function getDiscountPercent(): float;

    /** 'bio' sau 'traditional' */
    abstract public function getType(): string;

    abstract public function getTypeLabel(): string;

    public function setName(string $name): void
    {
        // Fără tag-uri HTML la intrare (protecție XSS); escaping-ul se face oricum la afișare.
        $clean = InputSanitizer::singleLine($name);
        $length = mb_strlen($clean);
        if ($length < 3 || $length > 100) {
            throw new InvalidArgumentException('Numele produsului trebuie să aibă între 3 și 100 de caractere.');
        }
        $this->name = $clean;
    }

    public function setDescription(string $description): void
    {
        $clean = InputSanitizer::plainText($description);
        if (mb_strlen($clean) > 2000) {
            throw new InvalidArgumentException('Descrierea poate avea maximum 2000 de caractere.');
        }
        $this->description = $clean;
    }

    public function setBasePrice(float $price): void
    {
        if (!is_finite($price) || $price <= 0) {
            throw new InvalidArgumentException('Prețul trebuie să fie strict pozitiv.');
        }
        if ($price > self::MAX_PRICE) {
            throw new InvalidArgumentException('Prețul depășește valoarea maximă permisă.');
        }
        $this->basePrice = round($price, 2);
    }

    public function setStock(int $stock): void
    {
        if ($stock < 0) {
            throw new InvalidArgumentException('Stocul nu poate fi negativ.');
        }
        if ($stock > 1000000) {
            throw new InvalidArgumentException('Stocul depășește valoarea maximă permisă.');
        }
        $this->stock = $stock;
    }

    public function setUnit(string $unit): void
    {
        if (!in_array($unit, self::UNITS, true)) {
            throw new InvalidArgumentException('Unitate de măsură invalidă.');
        }
        $this->unit = $unit;
    }

    public function setSlug(string $slug): void
    {
        if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)) {
            throw new InvalidArgumentException('Slug invalid.');
        }
        $this->slug = $slug;
    }

    public function setImageFilename(string $filename): void
    {
        if (str_contains($filename, '..') || !preg_match('#^[A-Za-z0-9_\-]+(?:/[A-Za-z0-9_\-]+)*\.(jpe?g|png|svg)$#', $filename)) {
            throw new InvalidArgumentException('Nume de fișier imagine invalid.');
        }
        $this->imageFilename = $filename;
    }

    public function setId(int $id): void
    {
        $this->id = $id;
    }

    public function setFarmer(int $farmerId, ?string $farmName = null, ?string $locality = null): void
    {
        $this->farmerId = $farmerId;
        $this->farmName = $farmName;
        $this->locality = $locality;
    }

    public function setCategory(int $categoryId, ?string $categoryName = null, ?string $categorySlug = null): void
    {
        $this->categoryId = $categoryId;
        $this->categoryName = $categoryName;
        $this->categorySlug = $categorySlug;
    }

    public function setCreatedAt(?string $createdAt): void
    {
        $this->createdAt = $createdAt;
    }

    public function setActive(bool $active): void
    {
        $this->active = $active;
    }

    /** Transformă un nume într-un slug SEO-friendly (cu transliterarea diacriticelor românești). */
    public static function slugify(string $text): string
    {
        $map = [
            'ă' => 'a', 'â' => 'a', 'î' => 'i', 'ș' => 's', 'ş' => 's', 'ț' => 't', 'ţ' => 't',
            'Ă' => 'a', 'Â' => 'a', 'Î' => 'i', 'Ș' => 's', 'Ş' => 's', 'Ț' => 't', 'Ţ' => 't',
        ];
        $text = strtolower(strtr($text, $map));
        $text = (string) preg_replace('/[^a-z0-9]+/', '-', $text);
        $text = trim(substr($text, 0, 120), '-');
        return $text !== '' ? $text : 'produs';
    }

    public function getImagePath(): string
    {
        // Imaginile încărcate stau în /uploads; ilustrațiile demo au o cale relativă proprie.
        return str_contains($this->imageFilename, '/') ? $this->imageFilename : 'uploads/' . $this->imageFilename;
    }

    public function isUploadedImage(): bool
    {
        return (bool) preg_match('/^[a-f0-9]{32}\.jpg$/', $this->imageFilename);
    }

    public function isInStock(): bool
    {
        return $this->stock > 0;
    }

    public function getId(): ?int { return $this->id; }
    public function getName(): string { return $this->name; }
    public function getSlug(): string { return $this->slug !== '' ? $this->slug : self::slugify($this->name); }
    public function getDescription(): string { return $this->description; }
    public function getBasePrice(): float { return $this->basePrice; }
    public function getStock(): int { return $this->stock; }
    public function getUnit(): string { return $this->unit; }
    public function getFarmerId(): ?int { return $this->farmerId; }
    public function getFarmName(): ?string { return $this->farmName; }
    public function getLocality(): ?string { return $this->locality; }
    public function getCategoryId(): ?int { return $this->categoryId; }
    public function getCategoryName(): ?string { return $this->categoryName; }
    public function getCategorySlug(): ?string { return $this->categorySlug; }
    public function getImageFilename(): string { return $this->imageFilename; }
    public function getCreatedAt(): ?string { return $this->createdAt; }
    public function isActive(): bool { return $this->active; }
}
