<?php
// Lista artikala sa pretragom. Admin vidi i dugmad za izmenu i brisanje.
require_once __DIR__ . '/lib/auth.php';
zahtevaj_prijavu();

$q = trim($_GET['q'] ?? '');
$artikli = (new ArtikalDAO())->getAll($q);

$naslov = 'Artikli';
require __DIR__ . '/partials/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Artikli</h1>
    <?php if (je_admin()): ?><a class="btn btn-primary" href="artikal.php">+ Novi artikal</a><?php endif; ?>
</div>

<form class="mb-3" method="get">
    <div class="input-group">
        <input class="form-control" name="q" value="<?= e($q) ?>" placeholder="Pretraga po sifri ili nazivu">
        <button class="btn btn-outline-secondary">Trazi</button>
    </div>
</form>

<table class="table table-hover bg-white shadow-sm">
    <thead class="table-light">
        <tr><th>Sifra</th><th>Naziv</th><th class="text-end">Stanje</th><th class="text-end">Minimum</th><th></th></tr>
    </thead>
    <tbody>
    <?php foreach ($artikli as $a): $nisko = $a['stanje'] <= $a['min_stanje']; ?>
        <tr class="<?= $nisko ? 'table-danger' : '' ?>">
            <td><?= e($a['sifra']) ?></td>
            <td><?= e($a['naziv']) ?></td>
            <td class="text-end fw-bold"><?= e($a['stanje']) ?> <?= e($a['jedinica_mere']) ?></td>
            <td class="text-end"><?= e($a['min_stanje']) ?></td>
            <td class="text-end text-nowrap">
                <a class="btn btn-sm btn-outline-success" href="kretanje.php?tip=ulaz&artikal_id=<?= (int) $a['id'] ?>">Prijem</a>
                <a class="btn btn-sm btn-outline-warning" href="kretanje.php?tip=izlaz&artikal_id=<?= (int) $a['id'] ?>">Izdavanje</a>
                <a class="btn btn-sm btn-outline-secondary" href="istorija.php?artikal_id=<?= (int) $a['id'] ?>">Istorija</a>
                <?php if (je_admin()): ?>
                <a class="btn btn-sm btn-outline-primary" href="artikal.php?id=<?= (int) $a['id'] ?>">Izmeni</a>
                <form method="post" action="artikal_obrisi.php" class="d-inline"
                      onsubmit="return confirm('Obrisati artikal <?= e($a['sifra']) ?>?');">
                    <?= csrf_polje() ?>
                    <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                    <button class="btn btn-sm btn-outline-danger">Obrisi</button>
                </form>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$artikli): ?>
        <tr><td colspan="5" class="text-center text-muted">Nema artikala.</td></tr>
    <?php endif; ?>
    </tbody>
</table>
<?php require __DIR__ . '/partials/footer.php'; ?>
