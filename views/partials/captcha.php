<?php /** @var \App\Core\View $this */ ?>
<div class="mb-3 captcha-box">
    <label for="captcha" class="form-label">Cod de verificare</label>
    <div class="captcha-row">
        <img id="captcha-image" src="<?= e($this->url('/captcha.png')) ?>" alt="Cod de verificare CAPTCHA din 5 caractere" width="180" height="60" class="captcha-img">
        <button type="button" class="btn btn-outline-secondary" data-captcha-refresh="captcha-image" aria-label="Arată alt cod de verificare">
            <i class="bi bi-arrow-clockwise" aria-hidden="true"></i>
        </button>
    </div>
    <input id="captcha" name="captcha" type="text" class="form-control mt-2" required maxlength="5" autocomplete="off" autocapitalize="characters" spellcheck="false" placeholder="Scrie cele 5 caractere din imagine">
</div>
