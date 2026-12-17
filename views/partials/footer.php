<?php /** @var \App\Core\View $this */ ?>
<footer class="site-footer">
    <div class="container">
        <div class="row gy-4">
            <div class="col-md-6 col-lg-4">
                <p class="footer-brand">AgroLocal</p>
                <p class="footer-text">Piață online pentru fermierii români: produse bio certificate RO-ECO și produse tradiționale, vândute direct de la producător.</p>
            </div>
            <div class="col-6 col-lg-2">
                <p class="footer-title">Navigare</p>
                <ul class="footer-links">
                    <li><a href="<?= e($this->url('/produse')) ?>">Catalog produse</a></li>
                    <li><a href="<?= e($this->url('/despre')) ?>">Despre AgroLocal</a></li>
                    <li><a href="<?= e($this->url('/inregistrare')) ?>">Devino fermier partener</a></li>
                </ul>
            </div>
            <div class="col-6 col-lg-3">
                <p class="footer-title">Resurse utile</p>
                <ul class="footer-links">
                    <li><a href="https://www.madr.ro/" rel="noopener" target="_blank">Ministerul Agriculturii (MADR)</a></li>
                    <li><a href="https://eur-lex.europa.eu/eli/reg/2018/848/oj" rel="noopener" target="_blank">Regulamentul UE privind producția ecologică</a></li>
                </ul>
            </div>
            <div class="col-lg-3">
                <p class="footer-title">Conturi</p>
                <ul class="footer-badges">
                    <li><i class="bi bi-shield-lock" aria-hidden="true"></i> Parole stocate ca hash bcrypt</li>
                    <li><i class="bi bi-person-badge" aria-hidden="true"></i> Roluri: client, fermier, administrator</li>
                </ul>
            </div>
        </div>
        <p class="footer-copy">&copy; <?= date('Y') ?> AgroLocal – proiect DAW. Toate drepturile rezervate.</p>
    </div>
</footer>
