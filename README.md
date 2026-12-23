# CityFix - Urban Issue Reporting System

![CityFix logo](public/images/cityfix-mark.svg)

[![PHP 7.4+](https://img.shields.io/badge/PHP-7.4%2B-777BB4?logo=php&logoColor=white)](https://www.php.net/)
[![MySQL](https://img.shields.io/badge/Database-MySQL%20%2F%20MariaDB-4479A1?logo=mysql&logoColor=white)](https://www.mysql.com/)
[![License: MIT](https://img.shields.io/badge/License-MIT-green.svg)](LICENSE)

**Live app:** [Open CityFix](https://cityfix.infinityfree.me/?i=1)

**Source code:** [GitHub repository](https://github.com/atikurrahman44631627-cpu/cityfix)

## 📋 Overview

CityFix is a PHP and MySQL web application that helps residents report and
follow local issues. It provides separate Citizen, Authority, and Admin roles
for reporting issues and coordinating their review.

## ✨ Key Features

### 👤 For Citizens

- Create an account and submit reports with JPG or PNG photos.
- Follow report status and browse public reports.
- Vote on reviewed or resolved reports.
- Edit or delete your own reports and manage your profile.

### 🏛️ For Authorities

- Review pending reports, reject them, or mark reviewed reports resolved.
- Edit report details and replace report photos.
- Filter reports by status or location and view basic statistics.
- Publish and manage public announcements.

### 🛡️ For Admins

- Manage user accounts and roles.
- Moderate reports and manage announcements.
- Protect the last active Admin from accidental removal or deactivation.
- Create the first Admin through a separate, token-protected setup page.

### Report statuses

Reports move through **Pending**, **Reviewed**, **Resolved**, and **Rejected**.
Authorities can review pending reports or reject them, and mark reviewed
reports resolved. Admins can reopen reports or otherwise override their status.
When a report's content changes, its status returns to Pending and its previous
votes are cleared.

## 🛠️ Technology Stack

- **Backend:** PHP 7.4+, PDO
- **Database:** MySQL or compatible MariaDB
- **Frontend:** HTML, CSS, JavaScript
- **PHP extensions:** PDO MySQL and Fileinfo

## 📁 Project Structure

```text
cityfix/
├── Controller/       Request handling and application rules
├── Model/            Database operations
├── View/             Pages and forms
├── config/           Database configuration and safe example
├── database/         Database schema
├── public/           Styles, scripts, images, fonts, and uploads
├── scripts/          CLI-only sample data seeder
├── .htaccess         Apache security and routing rules
├── helpers.php       Shared utilities and security helpers
└── index.php         Application entry point and router
```

## 🚀 Installation & Setup

### Requirements

- PHP 7.4 or newer
- MySQL or MariaDB
- Apache with URL rewriting enabled
- PDO MySQL and Fileinfo PHP extensions

### Run locally with XAMPP

1. Clone the repository into `C:\xampp\htdocs\cityfix`:

   ```powershell
   git clone https://github.com/atikurrahman44631627-cpu/cityfix.git C:\xampp\htdocs\cityfix
   ```

2. Start Apache and MySQL in the XAMPP Control Panel.
3. Create a database named `cityfix` in phpMyAdmin and import
   `database/schema.sql`.
4. For default XAMPP settings, the database values are `127.0.0.1`, `cityfix`,
   `root`, and an empty password. If needed, copy
   `config/local.example.php` to `config/local.php` and update the local
   settings, or set `DB_HOST`, `DB_NAME`, `DB_USER`, and `DB_PASSWORD`.
   **Never commit `config/local.php`.**
5. Set a private random `admin_setup_token` of at least 32 characters in
   `config/local.php`.
6. Open
   [http://localhost/cityfix/index.php?page=setup-admin](http://localhost/cityfix/index.php?page=setup-admin)
   and create the first Admin. Use a unique password of 12-72 bytes, then
   remove the setup token from the configuration.
7. Register a Citizen account through the app. The Admin can create Authority
   accounts from **Dashboard → Manage users**.

Generate a 64-character setup token locally with PHP:

```powershell
php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
```

### Optional sample data

After creating a Citizen account, run this command from the project folder:

```powershell
php scripts/seed.php
```

The seeder adds sample reports and, when an Admin or Authority exists, a sample
announcement. It does not create accounts or assign roles. Do not run it
against a production database.

For photo uploads up to 4 MB, set `upload_max_filesize` to at least `4M` and
`post_max_size` to at least `5M` in `php.ini`, then restart Apache. PHP must be
able to write to `public/uploads`.

## 🌐 Live App and Source

- **Live app:** [https://cityfix.infinityfree.me/?i=1](https://cityfix.infinityfree.me/?i=1)
- **GitHub source:** [atikurrahman44631627-cpu/cityfix](https://github.com/atikurrahman44631627-cpu/cityfix)

## 🚢 Deployment

CityFix needs a PHP host and a MySQL-compatible database; GitHub hosts the
source code but does not run this PHP application.

1. Create a PHP site and database with your hosting provider.
2. Upload the application files so `index.php` is at the site's document root.
   Keep the `.htaccess` files and do not upload `.git`, local configuration,
   or personal data.
3. Import `database/schema.sql`.
4. Configure database credentials using hosting environment variables or a
   private `config/local.php`.
5. Enable HTTPS. Confirm PDO MySQL and Fileinfo are enabled and PHP can write
   to `public/uploads`.
6. Configure a private setup token, visit
   `https://YOUR-DOMAIN/index.php?page=setup-admin`, and create the first
   Admin. Remove the token immediately afterward.
7. Create Authority accounts from **Dashboard → Manage users**. Public
   registration creates Citizen accounts only.

## 🔒 Security

- CSRF checks, hashed passwords, role checks, prepared SQL statements, and
  escaped output.
- IP/account-scoped login rate limiting.
- JPG/PNG-only issue uploads limited to 4 MB.
- HTTPS deployments use secure cookies, HTTPS redirection, HSTS, and security
  headers.
- Keep database credentials, setup tokens, and `config/local.php` private.
- Do not use real national ID numbers or other sensitive personal information
  on a public demo.

## 📄 License

CityFix is released under the MIT License. See [LICENSE](LICENSE).
