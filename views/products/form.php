<?php
/** @var \App\Core\View $this */
/** @var \App\Models\AbstractProduct|null $product */
/** @var list<array{id:int, name:string, slug:string, products:int}> $categories */
/** @var list<string> $units */
/** @var string $ecoCertificate */
/** @var int $maxUploadBytes */
/** @var list<string> $allowedExtensions */
/** @var array<string, mixed> $old */
$isEdit = $product !== null;
$value = static function (string $key, mixed $fallback) use ($old): string {
    return (string) ($old[$key] ?? $fallback);
};
$action = $isEdit ? '/produse/' . $product->getId() . '/editare' : '/produse/adauga';
$selectedCategory = (int) $value('category_id', $product?->getCategoryId() ?? 0);
$selectedUnit = $value('unit', $product?->getUnit() ?? 'kg');
?>
<div class="container section narrow">
    <h1 class="page-title-sm"><?= $isEdit ? 'Editează produsul' : 'Adaugă un produs nou' ?></h1>
    <p class="text-secondary">Completează datele produsului. Dacă introduci un certificat RO-ECO, produsul devine <strong>bio</strong> și primește automat 5% reducere.</p>

    <form class="form-card" action="<?= e($this->url($action)) ?>" method="post" enctype="multipart/form-data" novalidate>
        <?= $this->csrfField() ?>
        <!-- Limita de 12 MB este verificată de browser (JavaScript), de PHP, de Apache și de aplicație -->
        <input type="hidden" name="MAX_FILE_SIZE" value="<?= (int) $maxUploadBytes ?>">
        <div class="row g-3">
            <div class="col-12">
                <label for="name" class="form-label">Denumire produs</label>
                <input id="name" name="name" type="text" class="form-control" required minlength="3" maxlength="100"
                       value="<?= e($value('name', $product?->getName() ?? '')) ?>" placeholder="Ex: Mere Ionatan de Voinești">
            </div>

            <div class="col-md-6">
                <label for="category_id" class="form-label">Categorie</label>
                <select id="category_id" name="category_id" class="form-select" required>
                    <option value="">Alege categoria…</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= (int) $category['id'] ?>"<?= $selectedCategory === $category['id'] ? ' selected' : '' ?>><?= e($category['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-6">
                <label for="unit" class="form-label">Unitate de măsură</label>
                <select id="unit" name="unit" class="form-select">
                    <?php foreach ($units as $unit): ?>
                        <option value="<?= e($unit) ?>"<?= $selectedUnit === $unit ? ' selected' : '' ?>><?= e($unit) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-4">
                <label for="base_price" class="form-label">Preț de bază (RON)</label>
                <input id="base_price" name="base_price" type="number" step="0.01" min="0.01" max="100000" class="form-control" required
                       value="<?= e($value('base_price', $product !== null ? number_format($product->getBasePrice(), 2, '.', '') : '')) ?>">
            </div>

            <div class="col-md-4">
                <label for="stock" class="form-label">Stoc disponibil</label>
                <input id="stock" name="stock" type="number" step="1" min="0" class="form-control" required
                       value="<?= e($value('stock', $product?->getStock() ?? '')) ?>">
            </div>

            <div class="col-md-4">
                <label for="eco_certificate" class="form-label">Certificat RO-ECO <span class="text-secondary">(opțional)</span></label>
                <input id="eco_certificate" name="eco_certificate" type="text" class="form-control" pattern="^RO-ECO-\d{3,6}$" maxlength="13"
                       value="<?= e($value('eco_certificate', $ecoCertificate)) ?>" placeholder="RO-ECO-123">
            </div>

            <div class="col-12">
                <div class="price-preview" id="previzualizare-pret" aria-live="polite">Prețul final va fi afișat aici.</div>
            </div>

            <div class="col-12">
                <label for="description" class="form-label">Descriere</label>
                <textarea id="description" name="description" class="form-control" rows="4" maxlength="2000" placeholder="Cum este cultivat, gust, mod de păstrare…"><?= e($value('description', $product?->getDescription() ?? '')) ?></textarea>
            </div>

            <div class="col-12">
                <label for="image" class="form-label">Fotografie produs <span class="text-secondary">(<?= $isEdit ? 'lasă gol pentru a păstra fotografia actuală' : 'opțional' ?>)</span></label>
                <input id="image" name="image" type="file" class="form-control"
                       accept=".jpg,.jpeg,.png,image/jpeg,image/png"
                       data-max-bytes="<?= (int) $maxUploadBytes ?>" data-extensions="<?= e(implode(',', $allowedExtensions)) ?>">
                <div class="form-text">Doar <strong>.jpg, .jpeg, .png</strong>, maximum <strong>12 MB</strong>. Fotografia este verificată și salvată din nou, fără metadate și fără conținut ascuns.</div>
                <div class="upload-feedback" id="upload-feedback" aria-live="polite"></div>
                <?php if ($isEdit): ?>
                    <img src="<?= e($this->url($product->getImagePath())) ?>" alt="Fotografia actuală a produsului <?= e($product->getName()) ?>" class="current-image" width="160" height="120">
                <?php endif; ?>
                <img id="image-preview" class="current-image d-none" alt="Previzualizarea fotografiei alese" width="160" height="120">
            </div>
        </div>

        <div class="form-actions">
            <a class="btn btn-light" href="<?= e($this->url($isEdit ? '/produs/' . $product->getSlug() : '/fermier/produse')) ?>">Renunță</a>
            <button type="submit" class="btn btn-agro"><i class="bi bi-check2-circle" aria-hidden="true"></i> <?= $isEdit ? 'Salvează modificările' : 'Publică produsul' ?></button>
        </div>
    </form>
</div>
