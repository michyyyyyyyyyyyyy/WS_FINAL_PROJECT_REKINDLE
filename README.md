# REKINDLE local setup

The React app talks to a PHP API, and the PHP API connects to MySQL. The browser
does not connect directly to MySQL or phpMyAdmin.

## Requirements

- XAMPP with Apache, MySQL, PHP, and the `pdo_mysql` PHP extension enabled
- Node.js and npm

## Create the database

1. Open the XAMPP Control Panel and start **Apache** and **MySQL**.
2. Open `http://localhost/phpmyadmin`.
3. Select **Import** and run the numbered migrations in order:
   `database/migrations/001_item_management.sql`, then
   `database/migrations/002_item_requests.sql`, then
   `database/migrations/003_item_contact_details.sql`.
   They create the `rekindle` database, item/request tables, relationships, categories,
   and per-listing owner contact fields.
   Alternatively, from the project directory run
   `C:\xampp\php\php.exe database\migrate.php` to apply all migrations.

The default database settings in `config/database.php` match a local XAMPP
installation (`127.0.0.1:3306`, database `rekindle`, user `root`, empty password).
If your MySQL settings differ, set `REKINDLE_DB_HOST`, `REKINDLE_DB_PORT`,
`REKINDLE_DB_NAME`, `REKINDLE_DB_USER`, and `REKINDLE_DB_PASS` in the
environment used to start PHP.

Each new item listing requires a meeting place and contact number; its owner's
name comes from their account, and a Facebook profile link is optional. Contact
details are visible to users who are allowed to view that listing.

## Run the application

Open two terminals in the project directory.

Terminal 1 — PHP API:

```powershell
C:\xampp\php\php.exe -S 127.0.0.1:8000 scripts/dev-router.php
```

Terminal 2 — React/Vite:

```powershell
npm install
npm run dev
```

Open the Vite URL (normally `http://localhost:5173`). Register an account in
the app, then log in. Accounts using an `@hcdc.edu.ph` email are classified as
students; other valid email addresses are community accounts. Item listings,
photos, and user accounts are stored through the PHP API in MySQL.
After signing in, use **My Profile** to update your name, email, or password.
Changing an email or password requires the current password, and profile
updates cannot change the account type assigned at registration. Authentication
uses an HTTP-only PHP session cookie and hashed passwords.

To use a different API URL, set `VITE_API_BASE_URL` before starting Vite. Its
default uses the same hostname as the Vite page on port `8000`, allowing
`localhost` and `127.0.0.1` to work consistently with session cookies.

## Load the sample Browse Items listings

After applying the migration, run this once from the project directory:

```powershell
C:\xampp\php\php.exe scripts\seed_dummy_items.php
```

This adds the eight sample listings and their images. It is safe to rerun; it
skips listings that have already been added. HCDC-only samples are visible to
student accounts, while community samples are visible to everyone.

## Donation and exchange requests

Open an available item to send a **Donation** or **Exchange** request. Users can
review sent requests and item owners can review incoming requests from the
dashboard. Owners can accept or reject pending requests; accepting reserves the
item and rejects other pending requests for it. Either participant can mark an
accepted request completed, which makes the item unavailable.

Run the request/database relationship checks with:

```powershell
C:\xampp\php\php.exe scripts\verify_requests.php
```
