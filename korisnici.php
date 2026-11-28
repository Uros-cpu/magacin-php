<?php
// Upravljanje korisnicima (samo admin): pregled i dodavanje novih.
require_once __DIR__ . '/lib/auth.php';
zahtevaj_admina();

$dao = new KorisnikDAO();
$greska = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    proveri_csrf();
    $username = trim($_POST['username'] ?? '');
    $lozinka = $_POST['lozinka'] ?? '';
    $uloga = ($_POST['uloga'] ?? '') === 'admin' ? 'admin' : 'magacioner';

    if (!preg_match('/^[a-zA-Z0-9_.]{3,50}$/', $username)) {
        $greska = 'Korisnicko ime: 3-50 karaktera (slova, brojevi, _ i .).';
    } elseif (strlen($lozinka) < 8) {
        $greska = 'Lozinka mora imati bar 8 karaktera.';
    } elseif ($dao->getByUsername($username)) {
        $greska = 'Korisnik sa tim imenom vec postoji.';
    } else {
        $dao->insert($username, $lozinka, $uloga);
        poruka("Korisnik $username je dodat.");
        preusmeri('korisnici.php');
    }
}

$korisnici = $dao->getAll();
$naslov = 'Korisnici';
require __DIR__ . '/partials/header.php';
?>
<h1 class="h3 mb-3">Korisnici</h1>
<div class="row g-4">
    <div class="col-md-6">
        <table class="table bg-white shadow-sm">
            <thead class="table-light"><tr><th>Korisnicko ime</th><th>Uloga</th></tr></thead>
            <tbody>
            <?php foreach ($korisnici as $u): ?>
                <tr><td><?= e($u['username']) ?></td><td><?= e($u['uloga']) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="col-md-6">
        <h2 class="h5">Novi korisnik</h2>
        <?php if ($greska): ?><div class="alert alert-danger"><?= e($greska) ?></div><?php endif; ?>
        <form method="post" class="card card-body shadow-sm">
            <?= csrf_polje() ?>
            <div class="mb-3"><label class="form-label">Korisnicko ime</label>
                <input class="form-control" name="username" required></div>
            <div class="mb-3"><label class="form-label">Lozinka</label>
                <input class="form-control" type="password" name="lozinka" required minlength="8"></div>
            <div class="mb-3"><label class="form-label">Uloga</label>
                <select class="form-select" name="uloga">
                    <option value="magacioner">magacioner</option>
                    <option value="admin">admin</option>
                </select></div>
            <button class="btn btn-primary">Dodaj</button>
        </form>
    </div>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
