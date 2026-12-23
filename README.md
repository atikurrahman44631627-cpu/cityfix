# CityFix - Urban Issue Reporting System

<img src="public/images/cityfix-mark.svg" width="112" alt="CityFix logo">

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

- Register as a Citizen with a name, email, password, and optional profile
  details and photo.
- Submit local issue reports with a title, description, location, and optional
  JPG/PNG photo.
- Track, edit, or delete your own reports.
- Browse reviewed and resolved community reports, search by text or location,
  and sort by date or vote totals.
- Upvote or downvote reviewed or resolved reports submitted by other Citizens.
- Read public announcements, update your profile, and change your password.
- Choose to keep a session signed in on the device for up to seven days.

### 🏛️ For Authorities

- Review pending reports, reject them, or mark reviewed reports resolved.
- Edit report details and replace report photos. Content edits return a report
  to Pending and clear its votes for a fresh review.
- Filter reports by status or location and view report statistics.
- Publish public announcements.

### 🛡️ For Admins

- View system-wide user, account-status, report, and announcement statistics.
- Create, edit, block, unblock, and delete accounts; assign Citizen, Authority,
  or Admin roles.
- Manage all report statuses, delete reports, and manage announcements.
- Protect the last active Admin from accidental removal, blocking, or
  deactivation.
- Create the first Admin through a separate, one-time, token-protected setup
  page.

### Report statuses

Reports move through **Pending**, **Reviewed**, **Resolved**, and **Rejected**.
Authorities can review pending reports or reject them, and mark reviewed
reports resolved. Admins can reopen reports or otherwise override their status.
When a report's content changes, its status returns to Pending and its previous
votes are cleared.

### JavaScript interactions

The app uses plain JavaScript for:

- Showing and hiding password fields.
- Updating the role description on the login page.
- Confirming destructive actions and preventing repeated vote submissions.
- Smooth scrolling through recent reports on the home page.
- Automatically dismissing temporary status messages.

## 🛠️ Technology Stack

- **PHP 7.4+:** Server-side routing, MVC-style controllers/models, sessions,
  and database access through PDO.
- **HTML5:** Page structure, forms, and accessible controls.
- **CSS3:** Responsive layouts, theme styling, and reduced-motion support.
- **JavaScript (vanilla):** Small browser interactions; no JavaScript framework.
- **SQL:** MySQL/MariaDB schema and data operations.
- **SVG:** Scalable CityFix brand mark.
- **Bundled font:** Bricolage Grotesque, licensed under the Open Font License
  (see `public/fonts/OFL.txt`).
- **PHP extensions:** PDO MySQL and Fileinfo.
- **Web server:** Apache with `mod_rewrite` for the `.htaccess` security and
  HTTPS rules.

There is no Composer or npm install step; the repository has no Composer or
Node dependency manifest.

## 🗃️ Database

Import `database/schema.sql` to create these five tables:

- `users` - Citizen, Authority, and Admin accounts.
- `issues` - Reports, their owner, status, location, and optional image.
- `votes` - One upvote or downvote per Citizen per report.
- `announcements` - Public updates and their author.
- `auth_rate_limits` - Login-attempt cooldown records.

## 📁 Project Structure

```text
cityfix/
├── Controller/                 Authentication, reports, votes, announcements, admin
├── Model/                      User, report, vote, and announcement data access
├── View/                       Home, auth pages, and role-based dashboard
├── config/
│   ├── database.php            PDO connection and environment/local settings
│   └── local.example.php       Safe local configuration template
├── database/schema.sql         MySQL/MariaDB tables and indexes
├── public/
│   ├── css/style.css           Responsive interface styles
│   ├── js/app.js               Browser interactions
│   ├── images/                 SVG CityFix mark
│   ├── demo-images/            Sample report imagery
│   ├── fonts/                  Bundled font and its license
│   └── uploads/                Runtime report and profile photos
├── scripts/seed.php            CLI-only sample data seeder
├── .htaccess                   Apache routing and security rules
├── helpers.php                 Shared security and utility functions
└── index.php                   Application entry point and router
```

## 🚀 Installation & Setup

### Requirements

- PHP 7.4 or newer
- MySQL or MariaDB
- Apache with `mod_rewrite` (when using Apache)
- PHP extensions: `pdo_mysql` and `fileinfo`
- XAMPP is a convenient Windows option because it includes Apache, PHP, and
  MySQL/MariaDB.

### Run locally on Windows with XAMPP

1. Install XAMPP, then clone the project into its web folder:

   ```powershell
   git clone https://github.com/atikurrahman44631627-cpu/cityfix.git C:\xampp\htdocs\cityfix
   ```

   If you already have the project, copy it into `C:\xampp\htdocs\cityfix`
   instead of cloning it again.

2. Open the XAMPP Control Panel and start **Apache** and **MySQL**.
3. Open [http://localhost/phpmyadmin](http://localhost/phpmyadmin), create a
   database named `cityfix`, select it, and import `database/schema.sql`.
4. In a terminal at the project root, create a private local configuration:

   ```powershell
   Copy-Item config\local.example.php config\local.php
   ```

   Open `config\local.php`. The example defaults match a standard XAMPP
   installation (`127.0.0.1`, database `cityfix`, user `root`, empty password).
   Change them if your local MySQL settings differ. This file is ignored by
   Git; **do not commit it**.

5. Generate a private 64-character Admin setup token:

   ```powershell
   C:\xampp\php\php.exe -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
   ```

   Put the generated value in the `admin_setup_token` entry in
   `config\local.php`. Keep it private.

6. Visit [http://localhost/cityfix/](http://localhost/cityfix/), then open the
   first-admin setup page:
   [http://localhost/cityfix/index.php?page=setup-admin](http://localhost/cityfix/index.php?page=setup-admin).
   Create an Admin with a unique password between 12 and 72 bytes. The setup
   page is disabled once an Admin exists.
7. Remove the setup token from `config\local.php` after creating the Admin.
   Register a Citizen account from the app; the Admin can create Authority
   accounts in **Dashboard → Manage users**.

For issue and profile photos up to 4 MB, set `upload_max_filesize` to at least
`4M` and `post_max_size` to at least `5M` in the active `php.ini`, then restart
Apache. PHP must be able to write to `public\uploads`.

### Alternative: PHP's local development server

If MySQL is running, you can run the app from the project root without copying
it into `htdocs`:

```powershell
C:\xampp\php\php.exe -S 127.0.0.1:8000
```

Open [http://127.0.0.1:8000/](http://127.0.0.1:8000/). The built-in PHP server
is for local development only; it does not read Apache `.htaccess` rules.
If PHP is on your `PATH`, you can use `php -S 127.0.0.1:8000` instead. Keep
the terminal open while using the app, and press `Ctrl+C` to stop the server.

### Optional sample data

After the Admin has been created and you have registered a Citizen account,
run this command from the project root:

```powershell
C:\xampp\php\php.exe scripts\seed.php
```

It creates sample reports and, when an Admin or Authority exists, a sample
announcement. It does not create accounts or assign roles. Do not run the
seeder against a production database.

If PHP is on your `PATH`, you can use `php` instead of
`C:\xampp\php\php.exe`.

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

- CSRF checks, hashed passwords, role-based access checks, prepared SQL
  statements, and escaped output.
- Ten failed login attempts in a 15-minute window trigger a 15-minute
  IP/account-scoped cooldown.
- Uploaded photos are checked by MIME type, limited to JPG/PNG and 4 MB, and
  stored under randomly generated names. Apache blocks PHP execution in
  `public/uploads`.
- Apache deployments redirect to HTTPS and set secure session cookies, HSTS,
  and security headers.
- Keep database credentials, setup tokens, and `config/local.php` private.
- Do not use real national ID numbers or other sensitive personal information
  on a public demo.

## 📄 License

CityFix is released under the MIT License. See [LICENSE](LICENSE).
