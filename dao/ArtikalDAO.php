<?php
require_once __DIR__ . '/../db.php';

class ArtikalDAO
{
    private PDO $db;

    public function __construct()
    {
        $this->db = DB::get();
    }

    public function getAll(string $pretraga = ''): array
    {
        // Sa pravim pripremljenim upitima (EMULATE_PREPARES = false) isti imenovani
        // parametar ne sme da se koristi dva puta, zato :q1 i :q2.
        $st = $this->db->prepare(
            'SELECT * FROM artikli WHERE sifra LIKE :q1 OR naziv LIKE :q2 ORDER BY naziv'
        );
        $q = '%' . $pretraga . '%';
        $st->execute([':q1' => $q, ':q2' => $q]);
        return $st->fetchAll();
    }

    public function getById(int $id): ?array
    {
        $st = $this->db->prepare('SELECT * FROM artikli WHERE id = ?');
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    /** Artikli cije je stanje palo na minimum ili ispod - treba ih naruciti. */
    public function getIspodMinimuma(): array
    {
        return $this->db->query(
            'SELECT *, (min_stanje - stanje) AS nedostaje FROM artikli
             WHERE stanje <= min_stanje ORDER BY nedostaje DESC'
        )->fetchAll();
    }

    public function insert(string $sifra, string $naziv, string $jm, int $minStanje): int
    {
        $st = $this->db->prepare(
            'INSERT INTO artikli (sifra, naziv, jedinica_mere, min_stanje) VALUES (?, ?, ?, ?)'
        );
        $st->execute([$sifra, $naziv, $jm, $minStanje]);
        return (int) $this->db->lastInsertId();
    }

    /** Stanje se ne menja ovde - menja se iskljucivo kroz prijem/izdavanje (KretanjeDAO). */
    public function update(int $id, string $sifra, string $naziv, string $jm, int $minStanje): void
    {
        $st = $this->db->prepare(
            'UPDATE artikli SET sifra = ?, naziv = ?, jedinica_mere = ?, min_stanje = ? WHERE id = ?'
        );
        $st->execute([$sifra, $naziv, $jm, $minStanje, $id]);
    }

    /** Brisanje je dozvoljeno samo za artikle bez istorije kretanja. */
    public function delete(int $id): bool
    {
        $st = $this->db->prepare('SELECT COUNT(*) FROM kretanja WHERE artikal_id = ?');
        $st->execute([$id]);
        if ((int) $st->fetchColumn() > 0) {
            return false;
        }
        $this->db->prepare('DELETE FROM artikli WHERE id = ?')->execute([$id]);
        return true;
    }

    public function statistika(): array
    {
        return $this->db->query(
            'SELECT COUNT(*) AS broj_artikala,
                    COALESCE(SUM(stanje), 0) AS ukupno_komada,
                    COALESCE(SUM(stanje <= min_stanje), 0) AS ispod_minimuma
             FROM artikli'
        )->fetch();
    }
}
