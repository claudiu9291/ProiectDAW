<?php
/** @var \App\Core\View $this */
/** @var list<array<string, mixed>> $entries */
/** @var array{action:string, user:string, level:string} $filters */
/** @var list<string> $levels */
/** @var bool $showPageViews */
/** @var string $fileName */
/** @var int $fileSize */
$levelClass = ['DEBUG' => 'text-bg-light', 'INFO' => 'text-bg-success', 'WARNING' => 'text-bg-warning', 'ERROR' => 'text-bg-danger'];
?>
<div class="container section">
    <div class="section-head">
        <h1 class="page-title-sm">Jurnal de activitate</h1>
        <div class="d-flex gap-2 flex-wrap">
            <a class="btn btn-outline-agro" href="<?= e($this->url('/admin')) ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i> Înapoi la panou</a>
            <a class="btn btn-agro" href="<?= e($this->url('/admin/jurnal/descarca')) ?>"><i class="bi bi-download" aria-hidden="true"></i> Descarcă fișierul</a>
        </div>
    </div>

    <p class="text-secondary">
        Fișier: <code><?= e($fileName) ?></code> (<?= e(number_format($fileSize / 1024, 1, ',', '.')) ?> KB).
        Fiecare linie este o acțiune în format JSON; parolele nu sunt înregistrate.
    </p>

    <form class="form-card mb-4" action="<?= e($this->url('/admin/jurnal')) ?>" method="get">
        <div class="row g-3 align-items-end">
            <div class="col-md-3">
                <label for="actiune" class="form-label">Acțiune</label>
                <input id="actiune" name="actiune" type="text" class="form-control" value="<?= e($filters['action']) ?>" placeholder="ex: LOGIN">
            </div>
            <div class="col-md-3">
                <label for="utilizator" class="form-label">Utilizator</label>
                <input id="utilizator" name="utilizator" type="text" class="form-control" value="<?= e($filters['user']) ?>" placeholder="email">
            </div>
            <div class="col-md-2">
                <label for="nivel" class="form-label">Nivel</label>
                <select id="nivel" name="nivel" class="form-select">
                    <option value="">Toate</option>
                    <?php foreach ($levels as $level): ?>
                        <option value="<?= e($level) ?>"<?= $filters['level'] === $level ? ' selected' : '' ?>><?= e($level) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <div class="form-check">
                    <input id="vizualizari" name="vizualizari" type="checkbox" value="1" class="form-check-input"<?= $showPageViews ? ' checked' : '' ?>>
                    <label for="vizualizari" class="form-check-label">Arată vizualizările de pagini</label>
                </div>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-agro w-100"><i class="bi bi-funnel" aria-hidden="true"></i> Filtrează</button>
            </div>
        </div>
    </form>

    <?php if ($entries === []): ?>
        <div class="alert alert-secondary">Nu există intrări pentru filtrele alese.</div>
    <?php else: ?>
        <div class="table-responsive table-card">
            <table class="table table-agro table-sm align-middle mb-0">
                <caption>Ultimele <?= count($entries) ?> intrări, de la cea mai recentă</caption>
                <thead>
                    <tr>
                        <th scope="col">Data</th>
                        <th scope="col">Nivel</th>
                        <th scope="col">Acțiune</th>
                        <th scope="col">Utilizator</th>
                        <th scope="col">IP</th>
                        <th scope="col">Cerere</th>
                        <th scope="col">Detalii</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($entries as $entry): ?>
                        <?php $level = (string) ($entry['level'] ?? 'INFO'); ?>
                        <tr>
                            <td class="text-nowrap"><?= e(date('d.m.Y H:i:s', (int) strtotime((string) ($entry['time'] ?? '')))) ?></td>
                            <td><span class="badge <?= $levelClass[$level] ?? 'text-bg-light' ?>"><?= e($level) ?></span></td>
                            <th scope="row"><?= e((string) ($entry['action'] ?? '')) ?></th>
                            <td><?= e((string) ($entry['user'] ?? '')) ?></td>
                            <td><?= e((string) ($entry['ip'] ?? '')) ?></td>
                            <td><code><?= e(($entry['method'] ?? '') . ' ' . ($entry['url'] ?? '')) ?></code></td>
                            <td><?php if (!empty($entry['details'])): ?><code class="small"><?= e((string) json_encode($entry['details'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?></code><?php endif; ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
