<?php
/** @var \App\Core\View $this */
/** @var array<string, mixed> $old */
/** @var list<array{id:int, name:string, county:string}> $localities */
$role = ($old['role'] ?? 'customer') === 'farmer' ? 'farmer' : 'customer';
?>
<div class="container section auth-wrapper">
    <div class="auth-card auth-card-wide animate-fade-up">
        <h1 class="page-title-sm text-center">Creează un cont</h1>
        <p class="text-center text-secondary">Alege dacă vrei să cumperi sau să vinzi produse.</p>

        <form action="<?= e($this->url('/inregistrare')) ?>" method="post" novalidate>
            <?= $this->csrfField() ?>

            <fieldset class="role-picker mb-3">
                <legend class="form-label">Tip cont</legend>
                <div class="role-options">
                    <input type="radio" class="btn-check" name="role" id="rol-client" value="customer"<?= $role === 'customer' ? ' checked' : '' ?>>
                    <label class="role-option" for="rol-client"><i class="bi bi-bag-heart" aria-hidden="true"></i> Client<small>Cumpăr produse</small></label>
                    <input type="radio" class="btn-check" name="role" id="rol-fermier" value="farmer"<?= $role === 'farmer' ? ' checked' : '' ?>>
                    <label class="role-option" for="rol-fermier"><i class="bi bi-flower2" aria-hidden="true"></i> Fermier<small>Vând produse</small></label>
                </div>
            </fieldset>

            <div class="row g-3">
                <div class="col-md-6">
                    <label for="name" class="form-label">Nume complet</label>
                    <input id="name" name="name" type="text" class="form-control" required minlength="3" maxlength="120" autocomplete="name" value="<?= e($old['name'] ?? '') ?>">
                </div>
                <div class="col-md-6">
                    <label for="email" class="form-label">Adresă de email</label>
                    <input id="email" name="email" type="email" class="form-control" required maxlength="150" autocomplete="email" value="<?= e($old['email'] ?? '') ?>">
                </div>
                <div class="col-md-6">
                    <label for="password" class="form-label">Parolă</label>
                    <input id="password" name="password" type="password" class="form-control" required minlength="8" maxlength="72" autocomplete="new-password" aria-describedby="ajutor-parola">
                    <div id="ajutor-parola" class="form-text">Minimum 8 caractere, cel puțin o literă și o cifră.</div>
                </div>
                <div class="col-md-6">
                    <label for="password_confirmation" class="form-label">Confirmă parola</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" class="form-control" required autocomplete="new-password">
                </div>
            </div>

            <div id="campuri-fermier" class="farmer-fields<?= $role === 'farmer' ? '' : ' d-none' ?>">
                <div class="row g-3 mt-1">
                    <div class="col-md-6">
                        <label for="farm_name" class="form-label">Numele fermei</label>
                        <input id="farm_name" name="farm_name" type="text" class="form-control" maxlength="120" value="<?= e($old['farm_name'] ?? '') ?>" placeholder="Ex: Ferma Bio Hărman">
                    </div>
                    <div class="col-md-6">
                        <label for="locality_id" class="form-label">Localitate</label>
                        <select id="locality_id" name="locality_id" class="form-select">
                            <option value="">Alege localitatea…</option>
                            <?php foreach ($localities as $locality): ?>
                                <option value="<?= (int) $locality['id'] ?>"<?= (int) ($old['locality_id'] ?? 0) === $locality['id'] ? ' selected' : '' ?>><?= e($locality['name'] . ' (jud. ' . $locality['county'] . ')') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>

            <div class="mt-3">
                <?= $this->renderPartial('partials/captcha') ?>
            </div>

            <button type="submit" class="btn btn-agro w-100 btn-lg">Creează contul</button>
        </form>
        <p class="text-center mt-3 mb-0">Ai deja cont? <a href="<?= e($this->url('/autentificare')) ?>">Autentifică-te în contul existent</a></p>
    </div>
</div>
