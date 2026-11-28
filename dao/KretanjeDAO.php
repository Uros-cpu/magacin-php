<?php
require_once __DIR__ . '/../db.php';

class KretanjeDAO
{
    private PDO $db;

    public function __construct()
    {
        $this->db = DB::get();
    }

    /**
     * Evidentira prijem (ulaz) ili izdavanje (izlaz) robe i azurira stanje artikla.
     * Sve se radi u jednoj transakciji: ili prodje i upis kretanja i promena stanja, ili nista.
     * SELECT ... FOR UPDATE zakljucava red artikla, pa dva istovremena izdavanja
     * ne mogu da odu u minus.
     *
     * @return int novo stanje artikla
     * @throws InvalidArgumentException ako podaci nisu ispravni ili nema dovoljno robe
     */
    public function evidentiraj(int $artikalId, string $tip, int $kolicina, ?string $napomena, int $korisnikId): int
    {
        if (!in_array($tip, ['ulaz', 'izlaz'], true)) {
            throw new InvalidArgumentException('Tip mora biti "ulaz" ili "izlaz".');
        }
        if ($kolicina <= 0) {
            throw new InvalidArgumentException('Kolicina mora biti veca od nule.');
        }

        $this->db->beginTransaction();
        try {
            $st = $this->db->prepare('SELECT stanje FROM artikli WHERE id = ? FOR UPDATE');
            $st->execute([$artikalId]);
            $stanje = $st->fetchColumn();
            if ($stanje === false) {
                throw new InvalidArgumentException('Artikal ne postoji.');
            }

            $novoStanje = $tip === 'ulaz' ? (int) $stanje + $kolicina : (int) $stanje - $kolicina;
            if ($novoStanje < 0) {
                throw new InvalidArgumentException("Nema dovoljno robe na stanju (trenutno: $stanje).");
            }

            $this->db->prepare('UPDATE artikli SET stanje = ? WHERE id = ?')
                     ->execute([$novoStanje, $artikalId]);

            $this->db->prepare(
                'INSERT INTO kretanja (artikal_id, tip, kolicina, napomena, korisnik_id) VALUES (?, ?, ?, ?, ?)'
            )->execute([$artikalId, $tip, $kolicina, $napomena ?: null, $korisnikId]);

            $this->db->commit();
            return $novoStanje;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /** Istorija kretanja, opciono za jedan artikal. Najnovija prva. */
    public function getIstorija(?int $artikalId = null, int $limit = 100): array
    {
        $sql = 'SELECT k.id, k.tip, k.kolicina, k.napomena, k.vreme,
                       a.id AS artikal_id, a.sifra, a.naziv, a.jedinica_mere, u.username
                FROM kretanja k
                JOIN artikli a ON a.id = k.artikal_id
                JOIN korisnici u ON u.id = k.korisnik_id';
        $params = [];
        if ($artikalId !== null) {
            $sql .= ' WHERE k.artikal_id = ?';
            $params[] = $artikalId;
        }
        $sql .= ' ORDER BY k.vreme DESC, k.id DESC LIMIT ' . max(1, min($limit, 1000));
        $st = $this->db->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    }
}
