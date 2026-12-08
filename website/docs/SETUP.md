# ENVICI PHP and MySQL setup

The site now uses a PHP backend and a MySQL database.

## Hosting requirements

Ask Binary Dynamics to enable PHP 8.1 or newer, MySQL/MariaDB, PDO MySQL, OpenSSL and Fileinfo for the site. The account also needs HTTPS and permission for PHP to write product images to `uploads/products/`.

## Database and application configuration

1. Create a MySQL database and database user in the Binary Dynamics hosting panel. Grant the user access to that database.
2. Import [`database/schema.sql`](../database/schema.sql) using phpMyAdmin or the control panel’s database tool.
3. Copy [`config.example.php`](../config.example.php) to `config.php` and add the database host, database name, user and password.
4. Generate a random 32-byte encryption key with `php -r "echo base64_encode(random_bytes(32)), PHP_EOL;"`. Put its output in `encryption_key` in `config.php`.
5. Keep `config.php` outside the public web folder if the hosting panel supports an application configuration path. Set `ENVICI_CONFIG_PATH` to that file. Otherwise, keep the supplied `.htaccess` protection in place and do not publish `config.php` through Git or a public file share.
6. Keep `secure_cookies` set to `true` on the live HTTPS site. Use `false` only for local HTTP development.

The encryption key is separate from the database. Back it up securely: saved supplier credentials cannot be decrypted if this key is lost or changed.

## Create the first administrator

1. Upload the site and open `login.html` on the hosted domain.
2. Create an account using the email you want to use as the administrator. New accounts are always created as customers.
3. If the host provides SSH access, run `php scripts/promote-admin.php your-email@example.com` from the project root. Otherwise, use phpMyAdmin to run `UPDATE users SET role = 'admin' WHERE email = 'your-email@example.com';` after checking that the account exists.
4. Sign out and sign back in. The administrator workspace is `admin.html`.

The administrator role cannot be assigned from the public sign-up form. Only someone with database access can promote an account.

## Add products and supplier API access

- Add product details and images in the administrator workspace. Draft products stay private; publishing makes their name, category, descriptions and image visible in the storefront. Product prices are not stored or displayed.
- Add a supplier name, provider, HTTPS base URL and API key in **API access**. The server encrypts the credential with AES-256-GCM before saving it. The browser cannot read the saved credential back.
- Saving an API connection does not import products. Each supplier API needs its own integration once its documentation and product fields are available.

The browser sends account changes, products and supplier credentials only to this site’s PHP endpoints. Keep the live site on HTTPS so those requests and the session cookie are protected in transit.
