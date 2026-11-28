<?php
/**
 * REST API za aplikaciju Magacin (Flight micro-framework).
 * Svi odgovori su u JSON formatu. Prijava: HTTP Basic (korisnicko ime i lozinka iz aplikacije).
 *
 *   GET    /api/artikli                 lista artikala (?q= pretraga)
 *   GET    /api/artikli/@id             jedan artikal
 *   GET    /api/artikli/ispod-minimuma  artikli za narucivanje
 *   POST   /api/artikli                 novi artikal (samo admin)
 *   GET    /api/kretanja                istorija (?artikal_id=, ?limit=)
 *   POST   /api/kretanja                prijem/izdavanje {artikal_id, tip, kolicina, napomena}
 */

// Stara verzija Flight-a daje "deprecated" upozorenja na PHP 8.1+, koja bi pokvarila JSON izlaz.
error_reporting(E_ALL & ~E_DEPRECATED);

require __DIR__ . '/flight/Flight.php';
require_once __DIR__ . '/../dao/KorisnikDAO.php';
require_once __DIR__ . '/../dao/ArtikalDAO.php';
require_once __DIR__ . '/../dao/KretanjeDAO.php';

/** Proverava HTTP Basic podatke i vraca korisnika, ili prekida zahtev sa 401. */
function api_korisnik(): array
{
    $user = $_SERVER['PHP_AUTH_USER'] ?? null;
    $pass = $_SERVER['PHP_AUTH_PW'] ?? null;

    // Rezervna varijanta kad server ne popuni PHP_AUTH_* (CGI/FastCGI).
    $header = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
    if ($user === null && stripos($header, 'Basic ') === 0) {
        [$user, $pass] = array_pad(explode(':', base64_decode(substr($header, 6)), 2), 2, null);
    }

    $k = ($user !== null && $pass !== null) ? (new KorisnikDAO())->proveriPrijavu($user, $pass) : null;
    if (!$k) {
        header('WWW-Authenticate: Basic realm="Magacin API"');
        Flight::halt(401, json_encode(['greska' => 'Potrebna je prijava.']));
    }
    return $k;
}

function api_greska(int $kod, string $poruka): void
{
    Flight::json(['greska' => $poruka], $kod);
}

Flight::map('notFound', function () {
    api_greska(404, 'Ruta ne postoji.');
});

Flight::map('error', function (Throwable $ex) {
    error_log($ex);
    api_greska(500, 'Greska na serveru.');
});

// ---------- Artikli ----------

Flight::route('GET /artikli', function () {
    api_korisnik();
    $q = (string) (Flight::request()->query->q ?? '');
    Flight::json((new ArtikalDAO())->getAll($q));
});

// Mora biti pre rute /artikli/@id da "ispod-minimuma" ne bi bio shvacen kao id.
Flight::route('GET /artikli/ispod-minimuma', function () {
    api_korisnik();
    Flight::json((new ArtikalDAO())->getIspodMinimuma());
});

Flight::route('GET /artikli/@id:[0-9]+', function ($id) {
    api_korisnik();
    $a = (new ArtikalDAO())->getById((int) $id);
    $a ? Flight::json($a) : api_greska(404, 'Artikal ne postoji.');
});

Flight::route('POST /artikli', function () {
    $k = api_korisnik();
    if ($k['uloga'] !== 'admin') {
        api_greska(403, 'Samo administrator moze da dodaje artikle.');
        return;
    }
    $d = Flight::request()->data;
    $sifra = strtoupper(trim((string) $d->sifra));
    $naziv = trim((string) $d->naziv);
    $jm = trim((string) ($d->jedinica_mere ?? 'kom')) ?: 'kom';
    $min = filter_var($d->min_stanje ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);

    if (!preg_match('/^[A-Z0-9-]{2,20}$/', $sifra) || $naziv === '' || $min === false) {
        api_greska(422, 'Neispravni podaci: sifra (2-20, A-Z 0-9 -), naziv i min_stanje (>= 0) su obavezni.');
        return;
    }
    try {
        $dao = new ArtikalDAO();
        $id = $dao->insert($sifra, $naziv, $jm, $min);
        Flight::json($dao->getById($id), 201);
    } catch (PDOException $ex) {
        if ($ex->errorInfo[1] == 1062) {
            api_greska(409, 'Artikal sa tom sifrom vec postoji.');
            return;
        }
        throw $ex;
    }
});

// ---------- Kretanja ----------

Flight::route('GET /kretanja', function () {
    api_korisnik();
    $q = Flight::request()->query;
    $artikalId = !empty($q->artikal_id) ? (int) $q->artikal_id : null;
    $limit = !empty($q->limit) ? (int) $q->limit : 100;
    Flight::json((new KretanjeDAO())->getIstorija($artikalId, $limit));
});

Flight::route('POST /kretanja', function () {
    $k = api_korisnik();
    $d = Flight::request()->data;
    $kolicina = filter_var($d->kolicina, FILTER_VALIDATE_INT);
    try {
        $novo = (new KretanjeDAO())->evidentiraj(
            (int) $d->artikal_id,
            (string) $d->tip,
            $kolicina === false ? 0 : $kolicina,
            $d->napomena !== null ? mb_substr((string) $d->napomena, 0, 255) : null,
            (int) $k['id']
        );
        Flight::json(['artikal_id' => (int) $d->artikal_id, 'novo_stanje' => $novo], 201);
    } catch (InvalidArgumentException $ex) {
        api_greska(422, $ex->getMessage());
    }
});

Flight::start();
