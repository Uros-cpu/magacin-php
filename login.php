<?php
require_once __DIR__ . '/lib/auth.php';

$dao = new KorisnikDAO();
if ($dao->count() === 0) {
    preusmeri('setup.php');
}
if (trenutni_korisnik()) {
    preusmeri('index.php');
}

$greska = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    proveri_csrf();
    $k = $dao->proveriPrijavu(trim($_POST['username'] ?? ''), $_POST['lozinka'] ?? '');
    if ($k) {
        session_regenerate_id(true); // zastita od session fixation napada
        $_SESSION['korisnik'] = ['id' => (int) $k['id'], 'username' => $k['username'], 'uloga' => $k['uloga']];
        preusmeri('index.php');
    }
    $greska = 'Pogresno korisnicko ime ili lozinka.';
}

$naslov = 'Prijava';
require __DIR__ . '/partials/header.php';
?>
<div class="row justify-content-center">
    <div class="col-md-4">
        <div class="card shadow-sm">
            <div class="card-body">
                <h1 class="h4 mb-3">Prijava</h1>
                <?php if ($greska): ?><div class="alert alert-danger"><?= e($greska) ?></div><?php endif; ?>
                <form method="post">
                    <?= csrf_polje() ?>
                    <div class="mb-3">
                        <label class="form-label">Korisnicko ime</label>
                        <input class="form-control" name="username" required autofocus>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Lozinka</label>
                        <input class="form-control" type="password" name="lozinka" required>
                    </div>
                    <button class="btn btn-primary w-100">Prijavi se</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
