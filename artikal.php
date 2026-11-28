<?php
// Dodavanje novog artikla (bez ?id) ili izmena postojeceg (?id=...). Samo admin.
require_once __DIR__ . '/lib/auth.php';
zahtevaj_admina();

$dao = new ArtikalDAO();
$id = isset($_GET['id']) ? (int) $_GET['id'] : null;
$artikal = ['sifra' => '', 'naziv' => '', 'jedinica_mere' => 'kom', 'min_stanje' => 0];

if ($id) {
    $artikal = $dao->getById($id) ?? preusmeri('artikli.php');
}

$greske = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    proveri_csrf();
    $artikal['sifra'] = strtoupper(trim($_POST['sifra'] ?? ''));
    $artikal['naziv'] = trim($_POST['naziv'] ?? '');
    $artikal['jedinica_mere'] = trim($_POST['jedinica_mere'] ?? '');
    $minStanje = filter_var($_POST['min_stanje'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
    $artikal['min_stanje'] = $_POST['min_stanje'] ?? '';

    // Validacija na serveru (HTML validacija u browseru se moze zaobici).
    if (!preg_match('/^[A-Z0-9-]{2,20}$/', $artikal['sifra'])) $greske[] = 'Sifra: 2-20 karaktera, samo slova, brojevi i crtica.';
    if ($artikal['naziv'] === '' || mb_strlen($artikal['naziv']) > 100) $greske[] = 'Naziv je obavezan (do 100 karaktera).';
    if ($artikal['jedinica_mere'] === '' || mb_strlen($artikal['jedinica_mere']) > 10) $greske[] = 'Jedinica mere je obavezna (do 10 karaktera).';
    if ($minStanje === false) $greske[] = 'Minimalno stanje mora biti ceo broj, 0 ili veci.';

    if (!$greske) {
        try {
            if ($id) {
                $dao->update($id, $artikal['sifra'], $artikal['naziv'], $artikal['jedinica_mere'], $minStanje);
                poruka("Artikal {$artikal['sifra']} je izmenjen.");
            } else {
                $dao->insert($artikal['sifra'], $artikal['naziv'], $artikal['jedinica_mere'], $minStanje);
                poruka("Artikal {$artikal['sifra']} je dodat.");
            }
            preusmeri('artikli.php');
        } catch (PDOException $ex) {
            if ($ex->errorInfo[1] == 1062) { // duplikat UNIQUE kljuca
                $greske[] = 'Artikal sa tom sifrom vec postoji.';
            } else {
                throw $ex;
            }
        }
    }
}

$naslov = $id ? 'Izmena artikla' : 'Novi artikal';
require __DIR__ . '/partials/header.php';
?>
<div class="row justify-content-center">
    <div class="col-md-6">
        <h1 class="h3 mb-3"><?= e($naslov) ?></h1>
        <?php foreach ($greske as $g): ?><div class="alert alert-danger py-2"><?= e($g) ?></div><?php endforeach; ?>
        <form method="post" class="card card-body shadow-sm">
            <?= csrf_polje() ?>
            <div class="mb-3">
                <label class="form-label">Sifra</label>
                <input class="form-control" name="sifra" value="<?= e($artikal['sifra']) ?>" required maxlength="20">
            </div>
            <div class="mb-3">
                <label class="form-label">Naziv</label>
                <input class="form-control" name="naziv" value="<?= e($artikal['naziv']) ?>" required maxlength="100">
            </div>
            <div class="row">
                <div class="col mb-3">
                    <label class="form-label">Jedinica mere</label>
                    <input class="form-control" name="jedinica_mere" value="<?= e($artikal['jedinica_mere']) ?>" required maxlength="10">
                </div>
                <div class="col mb-3">
                    <label class="form-label">Minimalno stanje</label>
                    <input class="form-control" type="number" min="0" name="min_stanje" value="<?= e($artikal['min_stanje']) ?>" required>
                </div>
            </div>
            <?php if ($id): ?>
                <p class="text-muted small">Trenutno stanje (<?= e($artikal['stanje'] ?? 0) ?>) se menja samo kroz prijem i izdavanje robe.</p>
            <?php endif; ?>
            <div class="d-flex gap-2">
                <button class="btn btn-primary">Sacuvaj</button>
                <a class="btn btn-outline-secondary" href="artikli.php">Odustani</a>
            </div>
        </form>
    </div>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
