<?php
// Kontrolna tabla: statistika, artikli za narucivanje i poslednja kretanja.
require_once __DIR__ . '/lib/auth.php';
zahtevaj_prijavu();

$artikalDAO = new ArtikalDAO();
$stat = $artikalDAO->statistika();
$ispodMin = $artikalDAO->getIspodMinimuma();
$poslednja = (new KretanjeDAO())->getIstorija(null, 10);

$naslov = 'Pocetna';
require __DIR__ . '/partials/header.php';
?>
<h1 class="h3 mb-4">Kontrolna tabla</h1>

<div class="row g-3 mb-4">
    <div class="col-md-4"><div class="card shadow-sm"><div class="card-body">
        <div class="text-muted">Artikala</div><div class="display-6"><?= e($stat['broj_artikala']) ?></div>
    </div></div></div>
    <div class="col-md-4"><div class="card shadow-sm"><div class="card-body">
        <div class="text-muted">Ukupno na stanju</div><div class="display-6"><?= e($stat['ukupno_komada']) ?></div>
    </div></div></div>
    <div class="col-md-4"><div class="card shadow-sm <?= $stat['ispod_minimuma'] > 0 ? 'border-danger' : '' ?>"><div class="card-body">
        <div class="text-muted">Ispod minimalnog stanja</div>
        <div class="display-6 <?= $stat['ispod_minimuma'] > 0 ? 'text-danger' : '' ?>"><?= e($stat['ispod_minimuma']) ?></div>
    </div></div></div>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <h2 class="h5">Za narucivanje</h2>
        <?php if (!$ispodMin): ?>
            <p class="text-muted">Svi artikli su iznad minimalnog stanja.</p>
        <?php else: ?>
        <table class="table table-sm table-striped bg-white">
            <thead><tr><th>Sifra</th><th>Naziv</th><th class="text-end">Stanje</th><th class="text-end">Minimum</th></tr></thead>
            <tbody>
            <?php foreach ($ispodMin as $a): ?>
                <tr>
                    <td><?= e($a['sifra']) ?></td>
                    <td><?= e($a['naziv']) ?></td>
                    <td class="text-end text-danger fw-bold"><?= e($a['stanje']) ?> <?= e($a['jedinica_mere']) ?></td>
                    <td class="text-end"><?= e($a['min_stanje']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
    <div class="col-lg-6">
        <h2 class="h5">Poslednja kretanja</h2>
        <?php require __DIR__ . '/partials/tabela_kretanja.php'; ?>
    </div>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
