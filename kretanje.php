<?php
// Forma za prijem (ulaz) ili izdavanje (izlaz) robe.
require_once __DIR__ . '/lib/auth.php';
zahtevaj_prijavu();

$tip = ($_GET['tip'] ?? $_POST['tip'] ?? 'ulaz') === 'izlaz' ? 'izlaz' : 'ulaz';
$artikli = (new ArtikalDAO())->getAll();
$izabran = (int) ($_GET['artikal_id'] ?? $_POST['artikal_id'] ?? 0);
$greska = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    proveri_csrf();
    $kolicina = filter_var($_POST['kolicina'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $napomena = mb_substr(trim($_POST['napomena'] ?? ''), 0, 255);

    if ($kolicina === false) {
        $greska = 'Kolicina mora biti ceo broj veci od nule.';
    } else {
        try {
            $novo = (new KretanjeDAO())->evidentiraj($izabran, $tip, $kolicina, $napomena, trenutni_korisnik()['id']);
            poruka(($tip === 'ulaz' ? 'Prijem' : 'Izdavanje') . " evidentirano. Novo stanje: $novo.");
            preusmeri('artikli.php');
        } catch (InvalidArgumentException $ex) {
            $greska = $ex->getMessage();
        }
    }
}

$naslov = $tip === 'ulaz' ? 'Prijem robe' : 'Izdavanje robe';
require __DIR__ . '/partials/header.php';
?>
<div class="row justify-content-center">
    <div class="col-md-6">
        <h1 class="h3 mb-3"><?= e($naslov) ?></h1>
        <?php if ($greska): ?><div class="alert alert-danger"><?= e($greska) ?></div><?php endif; ?>
        <form method="post" class="card card-body shadow-sm">
            <?= csrf_polje() ?>
            <input type="hidden" name="tip" value="<?= e($tip) ?>">
            <div class="mb-3">
                <label class="form-label">Artikal</label>
                <select class="form-select" name="artikal_id" required>
                    <option value="">-- izaberite --</option>
                    <?php foreach ($artikli as $a): ?>
                        <option value="<?= (int) $a['id'] ?>" <?= $a['id'] == $izabran ? 'selected' : '' ?>>
                            <?= e($a['sifra']) ?> · <?= e($a['naziv']) ?> (stanje: <?= e($a['stanje']) ?> <?= e($a['jedinica_mere']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label">Kolicina</label>
                <input class="form-control" type="number" name="kolicina" min="1" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Napomena <span class="text-muted">(npr. broj otpremnice)</span></label>
                <input class="form-control" name="napomena" maxlength="255">
            </div>
            <button class="btn btn-<?= $tip === 'ulaz' ? 'success' : 'warning' ?>">
                <?= $tip === 'ulaz' ? 'Evidentiraj prijem' : 'Evidentiraj izdavanje' ?>
            </button>
        </form>
    </div>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
