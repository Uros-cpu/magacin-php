<?php
// Istorija kretanja robe, sa filterom po artiklu.
require_once __DIR__ . '/lib/auth.php';
zahtevaj_prijavu();

$artikli = (new ArtikalDAO())->getAll();
$artikalId = !empty($_GET['artikal_id']) ? (int) $_GET['artikal_id'] : null;
$poslednja = (new KretanjeDAO())->getIstorija($artikalId, 200);

$naslov = 'Istorija kretanja';
require __DIR__ . '/partials/header.php';
?>
<h1 class="h3 mb-3">Istorija kretanja</h1>
<form class="row g-2 mb-3" method="get">
    <div class="col-md-6">
        <select class="form-select" name="artikal_id" onchange="this.form.submit()">
            <option value="">Svi artikli</option>
            <?php foreach ($artikli as $a): ?>
                <option value="<?= (int) $a['id'] ?>" <?= $a['id'] == $artikalId ? 'selected' : '' ?>>
                    <?= e($a['sifra']) ?> · <?= e($a['naziv']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
</form>
<?php require __DIR__ . '/partials/tabela_kretanja.php'; ?>
<?php require __DIR__ . '/partials/footer.php'; ?>
