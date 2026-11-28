<?php
require_once __DIR__ . '/../db.php';

class KorisnikDAO
{
    private PDO $db;

    public function __construct()
    {
        $this->db = DB::get();
    }

    public function getByUsername(string $username): ?array
    {
        $st = $this->db->prepare('SELECT * FROM korisnici WHERE username = ?');
        $st->execute([$username]);
        return $st->fetch() ?: null;
    }

    public function getAll(): array
    {
        return $this->db->query('SELECT id, username, uloga FROM korisnici ORDER BY username')->fetchAll();
    }

    public function count(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM korisnici')->fetchColumn();
    }

    public function insert(string $username, string $lozinka, string $uloga): void
    {
        $st = $this->db->prepare('INSERT INTO korisnici (username, lozinka_hash, uloga) VALUES (?, ?, ?)');
        $st->execute([$username, password_hash($lozinka, PASSWORD_DEFAULT), $uloga]);
    }

    /** Vraca korisnika ako su podaci ispravni, inace null. */
    public function proveriPrijavu(string $username, string $lozinka): ?array
    {
        $k = $this->getByUsername($username);
        if ($k && password_verify($lozinka, $k['lozinka_hash'])) {
            return $k;
        }
        return null;
    }
}
