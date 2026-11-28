<?php
require_once __DIR__ . '/lib/auth.php';
zahtevaj_admina();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    preusmeri('artikli.php');
}
proveri_csrf();

$id = (int) ($_POST['id'] ?? 0);
if ((new ArtikalDAO())->delete($id)) {
    poruka('Artikal je obrisan.');
} else {
    poruka('Artikal ima istoriju kretanja i ne moze se obrisati.', 'warning');
}
preusmeri('artikli.php');
