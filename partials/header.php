<?php $k = trenutni_korisnik(); ?>
<!DOCTYPE html>
<html lang="sr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($naslov ?? 'Magacin') ?> · Magacin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
    <div class="container">
        <a class="navbar-brand" href="index.php">📦 Magacin</a>
        <?php if ($k): ?>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#meni">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="meni">
            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a class="nav-link" href="artikli.php">Artikli</a></li>
                <li class="nav-item"><a class="nav-link" href="kretanje.php?tip=ulaz">Prijem</a></li>
                <li class="nav-item"><a class="nav-link" href="kretanje.php?tip=izlaz">Izdavanje</a></li>
                <li class="nav-item"><a class="nav-link" href="istorija.php">Istorija</a></li>
                <?php if (je_admin()): ?>
                <li class="nav-item"><a class="nav-link" href="korisnici.php">Korisnici</a></li>
                <?php endif; ?>
            </ul>
            <span class="navbar-text me-3"><?= e($k['username']) ?> (<?= e($k['uloga']) ?>)</span>
            <a class="btn btn-outline-light btn-sm" href="logout.php">Odjava</a>
        </div>
        <?php endif; ?>
    </div>
</nav>
<main class="container">
<?php foreach (preuzmi_poruke() as $p): ?>
    <div class="alert alert-<?= e($p['tip']) ?>"><?= e($p['tekst']) ?></div>
<?php endforeach; ?>
