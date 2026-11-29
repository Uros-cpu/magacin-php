# Magacin – Warehouse Management Web App (PHP + MySQL)

A small warehouse management system: items, stock receipts and issues, full movement history, low-stock alerts and a JSON REST API.
The UI is in Serbian.

## Features

- **Items (artikli)** – create, edit, search and delete items (code, name, unit of measure, minimum stock).
- **Stock receipts and issues (prijem / izdavanje)** – every movement updates stock in a single **database transaction**. The item row is locked with `SELECT ... FOR UPDATE`, so two simultaneous issues can never push stock below zero.
- **Movement history** – who moved what, when, and how much; can be filtered by item.
- **Dashboard** – totals, items at or below minimum stock (reorder list), latest movements.
- **Users and roles** – `admin` manages items and users; `magacioner` (warehouse clerk) records receipts and issues.
- **REST API** – JSON endpoints protected with HTTP Basic auth.

## Screenshots

**Dashboard** – totals, reorder list and latest stock movements

![Dashboard](screenshots/dashboard.png)

**Items** – items at or below minimum stock are highlighted

![Items](screenshots/items.png)

**Stock issue**

![Stock issue](screenshots/stock-issue.png)

**Movement history**

![Movement history](screenshots/history.png)

**Users and roles**

![Users](screenshots/users.png)

## Security

- PDO with real prepared statements (no SQL injection).
- Passwords stored with `password_hash` / `password_verify`.
- CSRF token on every form; output escaped with `htmlspecialchars` (XSS).
- `session_regenerate_id` on login; role checks on the server side.
- Server-side validation of all input.

## Tech stack

PHP 8 (no framework for the web part, [Flight](https://flightphp.com) micro-framework for the API), MySQL/MariaDB, Bootstrap 5.

## Structure

```
config.php            DB settings
db.php                PDO connection (singleton)
dao/                  data access layer (ArtikalDAO, KretanjeDAO, KorisnikDAO)
lib/auth.php          session, roles, CSRF, helpers
partials/             shared layout
*.php                 pages (dashboard, items, receipts/issues, history, users)
api/                  REST API (Flight)
database/schema.sql   database schema + sample items
```
## Automated tests

[![Tests](https://github.com/Uros-cpu/magacin-tests/actions/workflows/tests.yml/badge.svg)](https://github.com/Uros-cpu/magacin-tests/actions/workflows/tests.yml)

UI tests (Selenium) and REST API tests (REST Assured) for this app are in a separate repository: **[magacin-tests](https://github.com/Uros-cpu/magacin-tests)** – 58 tests that run on every push with GitHub Actions.

## Running locally (XAMPP)

1. Copy the project to `C:\xampp\htdocs\magacin`.
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Import `database/schema.sql` in phpMyAdmin (SQL tab).
4. Open `http://localhost/magacin` – on first run you will be asked to create the admin account.

## REST API

All endpoints require HTTP Basic auth (an application user).

| Method | Endpoint | Description |
|---|---|---|
| GET | `/api/artikli?q=` | list / search items |
| GET | `/api/artikli/{id}` | single item |
| GET | `/api/artikli/ispod-minimuma` | items to reorder |
| POST | `/api/artikli` | create item (admin) |
| GET | `/api/kretanja?artikal_id=&limit=` | movement history |
| POST | `/api/kretanja` | record receipt/issue |

Example:

```bash
curl -u admin:password -H "Content-Type: application/json" \
     -d '{"artikal_id":1,"tip":"ulaz","kolicina":100,"napomena":"Otpremnica 123"}' \
     http://localhost/magacin/api/kretanja
# {"artikal_id":1,"novo_stanje":100}
```

Errors are returned as JSON with a matching HTTP status: `401`, `403`, `404`, `409` (duplicate code), `422` (validation, e.g. not enough stock).
