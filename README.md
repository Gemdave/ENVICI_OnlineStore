# ENVICI Online Store

The ENVICI quoting website: customers browse items and request quotes, employees price them, customers accept and pay by EFT,
and paid orders are placed with the suppliers. Built with Laravel (PHP 8.3+, MySQL/MariaDB or SQLite).

This repository holds ENVICI's own files. The Laravel framework itself is downloaded around them by a one-time setup script,
and ENVICI's files always take priority over the framework's defaults.

## 1. What you need installed

- PHP 8.3 or newer with the extensions `pdo_mysql` (or `pdo_sqlite`), `mbstring`, `fileinfo`, `openssl`, `xml`, `ctype`, `json`, `tokenizer`
- Composer (https://getcomposer.org)
- MySQL or MariaDB (XAMPP and Laragon include both), or just SQLite
- For the automated tests: the `pdo_sqlite` PHP extension

## 2. Set up (once)

From the repository folder.

Windows (PowerShell):
```
powershell -ExecutionPolicy Bypass -File scripts\bootstrap-laravel.ps1
```

macOS / Linux:
```
bash scripts/bootstrap-laravel.sh
```

The script downloads the Laravel skeleton, adds only the files this repository does not already have, installs the packages,
creates `.env` and generates the app key. It is safe to run again. On an older PHP, `-Version '^12.0'` (PowerShell) or
`LARAVEL_VERSION='^12.0'` (bash) selects an older Laravel; Laravel 11 and 12 need PHP 8.2.

Then choose a database in `.env`. SQLite works straight away. For MySQL, create an empty database called `envici` and set:
```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=envici
DB_USERNAME=root
DB_PASSWORD=
```
Build the tables, load the demo data and start the site:
```
php artisan migrate --seed
php artisan serve
```
Open http://127.0.0.1:8000.

**Optional, recommended:** once the setup script has run, commit the Laravel files it added so that the repository is a complete,
self-contained project (`.env`, `vendor/` and local database files are ignored by `.gitignore`).

## 3. Demo accounts (password for all: `password`)

| Role | Email | Notes |
|---|---|---|
| Admin | admin@envici.test | Items, staff, customers, flags, settings, audit log |
| Employee (commission) | commission@envici.test | Types a commission % on each quote; 5% admin fee |
| Employee (non-commission) | staff@envici.test | Fixed 12% commission, locked; 5% admin fee |
| Customer | customer1@envici.test | Unallocated: any employee can quote |
| Customer | customer2@envici.test | Allocated to the commission employee |

The catalogue includes a hidden "Pull-up banner (retired)" with two substitutes, for demonstrating the unavailable-item flow
(add it to a request through the admin by hiding an item that is already in a customer's cart or request).

## 4. A suggested demo script

1. Log in as `customer1`, open an item, add it to the cart (optionally with a PNG design) and **Request a quote**.
2. Log in as `commission@envici.test` → **Requested quotes → Unallocated** → open the request → **Start quoting**.
   Enter a commission %, watch the live total, and **Send quote**.
3. As the customer, open **My quotes**: the quote is itemized (no base prices or commission). Try **Change my order and re-request**
   and **Decline** to see the popups, or **Accept quote**.
4. Pay details and proof upload appear on the order page. Upload any PNG/JPG/PDF as proof.
5. As an employee: **Payments to verify → Confirm payment**, then **Ready to place → Mark as placed**.
6. As the admin: **Flags** (try a commission over 50% or an overridden price), **Items** (hide an item, add substitutes), **Settings**.

## 5. Email on the local demo

Emails are written to `storage/logs/laravel.log` (the default `MAIL_MAILER=log`). New customers need the verification link
from that file. The demo accounts are already verified. For a real mail server, set the `MAIL_*` values in `.env`.

## 6. Uploads

Files are stored privately in `storage/app/private` (or `storage/app`, depending on the Laravel version) and are only served
through the site to people allowed to see them. Raise PHP's limits in `php.ini` if you want 10 MB uploads:
`upload_max_filesize = 10M` and `post_max_size = 12M`, then restart the server.
The accepted design file types are an admin setting (Settings → Design uploads). Only PNG is on by default.

## 7. Automated tests

```
php artisan test
```
These cover the pricing maths, hidden base prices, role access, quote locking and immutability, re-request and decline rules,
commission and override flags, the unavailable-item flow, and the whole cart-to-placed-order journey.
They use an in-memory SQLite database, so your demo data is never touched.

## 8. Where things live

| Folder | What is in it |
|---|---|
| `routes/web.php` | Every page, grouped by role |
| `app/Http/Controllers/{Customer,Employee,Staff,Admin}` | One controller per area |
| `app/Support/PricingCalculator.php` | The quote pricing rules (commission, admin fee, VAT) |
| `app/Support/Money.php` | Money and percentage helpers (money is stored as whole cents; percentages as basis points, 15% = 1500) |
| `app/Models` | Database models; `Quote` and `QuoteLine` refuse edits after they are sent |
| `database/migrations` | The database design |
| `resources/views` | Pages, grouped by role |
| `public/css/envici.css`, `public/js/envici.js` | Styling, the confirmation popups and the live quote total |

Every block of code has a one-line comment stating its purpose.

## 9. Before this goes anywhere near a live server

- Change every demo password and delete the demo accounts; set the real EFT bank details in Settings.
- Set `APP_ENV=production`, `APP_DEBUG=false`, a real `APP_URL` and real mail settings in `.env`.
- Ask the hosting provider which PHP version, database and email options they offer, and point the web root at `public/`.

## 10. The earlier version of this repository

The previous static site, PHP endpoints and Node demo server were replaced by this build. Everything that was committed is still
in Git history (for example `git show f8a2098:website/README.md`, or `git checkout f8a2098` to browse that version).
The ENVICI logo was kept and is now `public/images/envici-logo.png`.

Not carried over, because the new workflow does not use them yet: product category, summary and image upload, and the encrypted
supplier API connection settings. Supplier ordering is manual for now ("Ready to place" list). Both can be added if wanted.

Hosting note: the earlier setup notes asked the host for PHP 8.1. Laravel 13 needs PHP 8.3 (Laravel 11 and 12 need 8.2),
so confirm the PHP version Binary Dynamics offers before planning a deployment.
