-- Baza podataka za aplikaciju "Magacin"
-- Pokrenuti u phpMyAdmin-u (kartica SQL) ili: mysql -u root < database/schema.sql

CREATE DATABASE IF NOT EXISTS magacin CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE magacin;

-- Korisnici aplikacije. Lozinke se cuvaju kao hes (password_hash), nikad kao cist tekst.
CREATE TABLE IF NOT EXISTS korisnici (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  lozinka_hash VARCHAR(255) NOT NULL,
  uloga ENUM('admin','magacioner') NOT NULL DEFAULT 'magacioner'
);

-- Artikli (roba) i njihovo trenutno stanje na zalihama.
CREATE TABLE IF NOT EXISTS artikli (
  id INT AUTO_INCREMENT PRIMARY KEY,
  sifra VARCHAR(20) NOT NULL UNIQUE,
  naziv VARCHAR(100) NOT NULL,
  jedinica_mere VARCHAR(10) NOT NULL DEFAULT 'kom',
  min_stanje INT NOT NULL DEFAULT 0,
  stanje INT NOT NULL DEFAULT 0 CHECK (stanje >= 0)
);

-- Istorija svakog prijema (ulaz) i izdavanja (izlaz) robe.
CREATE TABLE IF NOT EXISTS kretanja (
  id INT AUTO_INCREMENT PRIMARY KEY,
  artikal_id INT NOT NULL,
  tip ENUM('ulaz','izlaz') NOT NULL,
  kolicina INT NOT NULL CHECK (kolicina > 0),
  napomena VARCHAR(255),
  korisnik_id INT NOT NULL,
  vreme DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (artikal_id) REFERENCES artikli(id),
  FOREIGN KEY (korisnik_id) REFERENCES korisnici(id)
);

-- Primer podataka (opciono) - artikli bez pocetnog stanja; stanje se puni kroz prijem robe.
INSERT IGNORE INTO artikli (sifra, naziv, jedinica_mere, min_stanje) VALUES
  ('KUT-001', 'Kartonska kutija 40x30x30', 'kom', 50),
  ('FOL-002', 'Stretch folija 50cm', 'rol', 10),
  ('PAL-003', 'Euro paleta', 'kom', 20),
  ('TRK-004', 'Selotejp traka 48mm', 'kom', 30);
