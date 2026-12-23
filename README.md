# CityFix

CityFix is a PHP and MySQL web application for reporting and following local
urban issues. It uses a straightforward Model-View-Controller (MVC) structure
and supports separate Citizen, Authority, and Admin accounts.

## What is included

- Citizens can register, submit and edit their reports with JPG or PNG images,
  follow report progress, vote on reviewed or resolved reports, and manage their
  profile. Citizens can delete their own reports.
- Authorities can review pending reports, reject them, or mark reviewed reports
  resolved. They can edit report details and replace report photos, filter by
  status or location, see basic statistics, and publish announcements.
- Admins can manage users and roles, moderate reports, manage announcements,
  and protect the last active Admin from accidental removal or deactivation.
- A one-time, token-protected setup page creates the first Admin as a separate
  account. It does not promote or change a Citizen account.
- Login protections include CSRF checks, hashed passwords, role checks,
  prepared SQL statements, escaped output, and IP/account-scoped rate limiting.
- Citizen passwords and password changes are limited to 6-72 bytes to avoid
  silent truncation by bcrypt on supported PHP versions. Initial Admin
  passwords must be 12-72 bytes.
- HTTPS deployments use secure session and remember-me cookies, HTTPS
  redirection, HSTS, and basic security headers.
- Issue image uploads are limited to JPG/PNG and 4 MB.

Reports use the statuses **Pending**, **Reviewed**, **Resolved**, and
**Rejected**. Authorities can move pending reports to Reviewed or Rejected and
reviewed reports to Resolved; only Admins can reopen or otherwise override
report statuses. Admins and Authorities can edit report details and replace
photos. When a citizen or staff member changes report content, it returns to
Pending and its previous votes are cleared so the updated report can be reviewed
again. Only Admins can manage user accounts or delete any report; Citizens can
delete their own reports. The database
schema defines five tables: `users`, `issues`,
`votes`, `announcements`, and `auth_rate_limits`.

## Technology and project layout

- PHP 7.4 or newer
- MySQL or a compatible MariaDB server
- HTML, CSS, and JavaScript
- PHP PDO MySQL and Fileinfo extensions

```text
Controller/     Handles requests and application rules
Model/          Reads and writes database records
View/           Renders pages and forms
config/         Database configuration and safe example
database/       Database schema
public/         Styles, scripts, images, fonts, and uploads
scripts/        CLI-only sample data seeder
index.php       Application entry point and router
helpers.php     Shared security and utility functions
```

## Run locally with XAMPP

1. Copy the project to `C:\xampp\htdocs\cityfix`.
2. Start Apache and MySQL in the XAMPP Control Panel.
3. Create a database named `cityfix` in phpMyAdmin and import
   `database/schema.sql`.
4. Configure the database. For the default XAMPP setup, the values are
   `127.0.0.1`, `cityfix`, `root`, and an empty password. If your settings are
   different, set `DB_HOST`, `DB_NAME`, `DB_USER`, and `DB_PASSWORD`, or copy
   `config/local.example.php` to `config/local.php` and edit the local copy.
   Never commit `config/local.php`.
5. Add a private random value of at least 32 characters as
   `admin_setup_token` in `config/local.php`.
6. Visit `http://localhost/cityfix/index.php?page=setup-admin` and create the
   first Admin with an email you control and a unique password. The initial
   Admin password must be 12-72 bytes. Remove `admin_setup_token` from
   the configuration after setup.
7. Register a Citizen account through the app. Sign in as Admin and use
   **Dashboard → Manage users** to create separate Authority accounts.

To generate a 64-character token locally with PHP, run:

```text
php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
```

### Optional sample data

After creating a Citizen account, run the CLI-only seeder from the project
folder:

```text
php scripts/seed.php
```

It creates sample reports and, when an Admin or Authority exists, a sample
announcement. It does not create user accounts or assign roles. Do not run
sample-data scripts against a production database.

### PHP upload settings

For image uploads up to 4 MB, set `upload_max_filesize` to at least `4M` and
`post_max_size` to at least `5M` in `php.ini`, then restart Apache. Ensure PHP
can write to `public/uploads`.

## Deploy to a PHP host

CityFix requires a PHP host and MySQL-compatible database; it is not a
traditional PHP deployment for Vercel or Netlify.

1. Create a PHP site and database with your hosting provider.
2. Upload the application files so `index.php` is at the site's document root.
   Keep the `.htaccess` files. Do not upload `.git`, local configuration, or
   personal data.
3. Import `database/schema.sql` into the selected database. When updating an
   existing installation, the `CREATE TABLE IF NOT EXISTS` statements preserve
   existing rows while adding any missing tables.
4. Set the database connection values using hosting environment variables or
   the host-only `config/local.php`. Keep that file private.
5. Enable HTTPS and check that PHP has PDO MySQL and Fileinfo enabled and can
   write to `public/uploads`.
6. Set a private `admin_setup_token` in the host's `config/local.php`, then
   visit `https://YOUR-DOMAIN/index.php?page=setup-admin` and create the first
   Admin. Remove the token immediately afterward.
7. Have the Admin create Authority accounts through **Dashboard → Manage
   users**. Public registration creates Citizen accounts only.

The login limiter allows up to 10 failed attempts for each IP/account
combination during a 15-minute window, then applies a 15-minute cooldown. Its
fingerprints are HMACed and expired entries are pruned. Limits on free hosting
vary; review the provider's current terms before deployment.

## Security notes

- Use unique passwords and never publish real database passwords, setup tokens,
  or account credentials.
- Keep `config/local.php` and environment files out of Git.
- Do not use real national ID numbers or other sensitive personal information
  on a public demo site.
- The setup token is intended only for first-Admin creation; remove it from the
  server configuration after setup.

## License

This project is released under the MIT License. See [LICENSE](./LICENSE).
