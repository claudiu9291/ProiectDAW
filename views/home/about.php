<?php
/** @var \App\Core\View $this */
/** @var list<array{product:string, season:string, region:string, type:string}> $seasons */
?>
<div class="page-hero">
    <div class="container">
        <h1 class="page-title animate-fade-up">Despre AgroLocal</h1>
        <p class="page-lead animate-fade-up delay-1">O piață digitală care scurtează drumul dintre grădina fermierului și masa ta.</p>
    </div>
</div>

<div class="container section">
    <div class="row g-5 align-items-center">
        <div class="col-lg-6">
            <h2 class="section-title">Misiunea noastră</h2>
            <p>AgroLocal a pornit de la o idee simplă: fermierii mici din România produc alimente excelente, dar ajung greu la clienți. Pe platformă, fiecare fermier își creează profilul, își publică produsele și vinde direct clienților.</p>
            <p>Produsele cu certificat ecologic <strong>RO-ECO</strong> primesc automat o reducere de 5%, finanțată din comisionul platformei, pentru a încuraja agricultura sustenabilă. Produsele tradiționale, fără certificare, sunt vândute la prețul stabilit de fermier.</p>
            <p>Vrei să afli mai multe despre agricultura ecologică? Consultă <a href="https://www.madr.ro/" rel="noopener" target="_blank">site-ul Ministerului Agriculturii și Dezvoltării Rurale</a> sau <a href="https://eur-lex.europa.eu/eli/reg/2018/848/oj" rel="noopener" target="_blank">Regulamentul (UE) 2018/848 privind producția ecologică</a>.</p>
        </div>
        <div class="col-lg-6">
            <figure class="about-figure reveal">
                <img src="<?= e($this->url('assets/img/carousel/ferma.svg')) ?>" alt="Ilustrație: fermă românească cu livadă, stupi și solarii" width="1200" height="600" loading="lazy" class="img-fluid rounded-4">
                <figcaption>Fermele partenere: din Țara Bârsei până în bazinul pomicol Voinești.</figcaption>
            </figure>
        </div>
    </div>
</div>

<div class="container section">
    <h2 class="section-title">Calendarul recoltelor</h2>
    <p>Disponibilitatea orientativă a produselor de pe platformă, în funcție de sezon și regiune:</p>
    <div class="table-responsive table-card reveal">
        <table class="table table-agro align-middle mb-0">
            <caption>Sezonul de recoltă pentru produsele principale</caption>
            <thead>
                <tr>
                    <th scope="col">Produs</th>
                    <th scope="col">Sezon</th>
                    <th scope="col">Regiune</th>
                    <th scope="col">Tip</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($seasons as $row): ?>
                    <tr>
                        <th scope="row"><?= e($row['product']) ?></th>
                        <td><?= e($row['season']) ?></td>
                        <td><?= e($row['region']) ?></td>
                        <td><span class="badge <?= $row['type'] === 'Bio certificat' ? 'text-bg-success' : 'text-bg-warning' ?>"><?= e($row['type']) ?></span></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="container section">
    <h2 class="section-title">Tipuri de produse și reguli de preț</h2>
    <div class="table-responsive table-card reveal">
        <table class="table table-agro align-middle mb-0">
            <caption>Comparație între produsele bio și cele tradiționale</caption>
            <thead>
                <tr>
                    <th scope="col">Caracteristică</th>
                    <th scope="col">Produs bio certificat</th>
                    <th scope="col">Produs tradițional</th>
                </tr>
            </thead>
            <tbody>
                <tr><th scope="row">Certificat necesar</th><td>Da, format RO-ECO-123</td><td>Nu</td></tr>
                <tr><th scope="row">Reducere automată</th><td>5% din prețul de bază</td><td>0%</td></tr>
                <tr><th scope="row">Clasa PHP</th><td><code>BioProduct</code></td><td><code>TraditionalProduct</code></td></tr>
                <tr><th scope="row">Exemplu (preț de bază 100 RON)</th><td>95,00 RON</td><td>100,00 RON</td></tr>
            </tbody>
        </table>
    </div>
</div>

<div class="container section">
    <h2 class="section-title">Siguranța datelor tale</h2>
    <ul class="check-list">
        <li>Parolele sunt stocate doar ca hash bcrypt (funcția <code>password_hash</code>).</li>
        <li>Fiecare cont are un rol (client, fermier, administrator), iar fermierii își pot modifica doar propriile produse.</li>
    </ul>
    <a class="btn btn-agro" href="<?= e($this->url('/produse')) ?>">Începe cumpărăturile în catalog</a>
</div>
