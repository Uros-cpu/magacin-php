<?php
// Zajednicke funkcije: sesija, prijava, uloge, CSRF zastita, poruke i escape izlaza.
session_start();

require_once __DIR__ . '/../dao/KorisnikDAO.php';
require_once __DIR__ . '/../dao/ArtikalDAO.php';
require_once __DIR__ . '/../dao/KretanjeDAO.php';

/** Escape za HTML izlaz - zastita od XSS-a. */
function e($v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}

function trenutni_korisnik(): ?array
{
    return $_SESSION['korisnik'] ?? null;
}

function je_admin(): bool
{
    return (trenutni_korisnik()['uloga'] ?? '') === 'admin';
}

/** Stranice koje zahtevaju prijavu pozivaju ovo na pocetku. */
function zahtevaj_prijavu(): void
{
    if (!trenutni_korisnik()) {
        header('Location: login.php');
        exit;
    }
}

function zahtevaj_admina(): void
{
    zahtevaj_prijavu();
    if (!je_admin()) {
        http_response_code(403);
        exit('Pristup dozvoljen samo administratoru.');
    }
}

/** CSRF token - svaka forma salje token koji se proverava na serveru. */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_polje(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function proveri_csrf(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(400);
        exit('Neispravan zahtev (CSRF). Osvezite stranicu i pokusajte ponovo.');
    }
}

/** Jednokratne poruke koje se prikazu posle preusmeravanja. */
function poruka(string $tekst, string $tip = 'success'): void
{
    $_SESSION['poruke'][] = ['tekst' => $tekst, 'tip' => $tip];
}

function preuzmi_poruke(): array
{
    $p = $_SESSION['poruke'] ?? [];
    unset($_SESSION['poruke']);
    return $p;
}

function preusmeri(string $url): void
{
    header("Location: $url");
    exit;
}
