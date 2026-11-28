<?php
// Prvo pokretanje: kreiranje administratorskog naloga.
// Radi samo dok u bazi nema nijednog korisnika, posle toga je zakljucano.
require_once __DIR__ . '/lib/auth.php';

$dao = new KorisnikDAO();
if ($dao->count() > 0) {
    preusmeri('login.php');
}

$greska = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    proveri_csrf();
    $username = trim($_POST['username'] ?? '');
    $lozinka = $_POST['lozinka'] ?? '';
    if (strlen($username) < 3 || strlen($lozinka) < 8) {
        $greska = 'Korisnicko ime mora imati bar 3, a lozinka bar 8 karaktera.';
    } else {
        $dao->insert($username, $lozinka, 'admin');
        poruka('Administrator je kreiran. Prijavite se.');
        preusmeri('login.php');
    }
}

$naslov = 'Podesavanje';
require __DIR__ . '/partials/header.php';
?>
<div class="row justify-content-center">
    <div class="col-md-5">
        <div class="card shadow-sm">
            <div class="card-body">
                <h1 class="h4">Prvo pokretanje</h1>
                <p class="text-muted">Kreirajte administratorski nalog.</p>
                <?php if ($greska): ?><div class="alert alert-danger"><?= e($greska) ?></div><?php endif; ?>
                <form method="post">
                    <?= csrf_polje() ?>
                    <div class="mb-3">
                        <label class="form-label">Korisnicko ime</label>
                        <input class="form-control" name="username" required minlength="3">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Lozinka (min. 8 karaktera)</label>
                        <input class="form-control" type="password" name="lozinka" required minlength="8">
                    </div>
                    <button class="btn btn-primary w-100">Kreiraj administratora</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
