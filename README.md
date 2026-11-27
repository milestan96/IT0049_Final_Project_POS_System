# Point of Sale Manager

A Laravel 13 point-of-sale application for staff, products, customers, and sales. It includes validated product/avatar uploads, staff authentication, inventory-safe sales, and sales history.

> **Framework note:** The supplied course handout specifies CodeIgniter, while this workspace is a Laravel application. This project remains Laravel and therefore does not meet a requirement that specifically mandates CodeIgniter.

## Requirements

- PHP 8.3 or newer with the SQLite PDO extension (or MySQL support if using MySQL)
- Composer
- Node.js and npm

## Local setup (Windows PowerShell)

From the project directory:

```powershell
Copy-Item .env.example .env
composer install
npm install
php artisan key:generate
if (-not (Test-Path database\database.sqlite)) { New-Item -ItemType File database\database.sqlite }
```

Edit `.env` and set `POS_ADMIN_PASSWORD` to a private password with at least 12 characters. Keep `.env` private; it is ignored by Git. Then run:

```powershell
php artisan migrate --seed
php artisan storage:link
npm run build
php artisan serve
```

Open `http://127.0.0.1:8000` and sign in using the `POS_ADMIN_USERNAME` and `POS_ADMIN_PASSWORD` values in your local `.env`. The seeder refuses its example placeholder password. Uploaded images and avatars are limited to JPEG, PNG, or WebP files up to 2 MB.

## Features

- Staff sign-in/sign-out; all management pages require an authenticated, active staff account.
- Product and customer create/read/update/delete workflows. Products are archived rather than deleted so past sales retain their product reference. A product image is optional.
- Staff CRUD, password hashing, and optional avatar upload. Staff accounts are archived rather than removed so sales history retains staff references.
- Sales with optional customers, payment method, quantity/price calculation, stock locking and deduction, and clear out-of-stock validation.
- Paginated sales history with product, customer, staff member, quantity, total, and date.
- Migrations and a configurable administrator seeder are included.

## Database

The existing schema extends the handout with SKU/category and payment details. `database/migrations` defines the tables and relationships; the latest migration adds archive status columns while preserving existing records. For a fresh install use `php artisan migrate --seed`. Do not use `migrate:fresh` on a database with data you need to keep.

## Tests and build

```powershell
php artisan test
npm run build
```

## Push the project to GitHub

Install **Git for Windows** if `git` is not recognized in PowerShell, then reopen PowerShell in this project folder. Create an empty repository on GitHub (do not initialize it with a README), then:

```powershell
git init -b main
git add .
git status
git commit -m "Complete POS system"
git remote add origin https://github.com/YOUR-USERNAME/YOUR-REPOSITORY.git
git push -u origin main
```

Replace the remote URL with your repository URL. If the project already has a Git remote, check it with `git remote -v` and skip `git init` / `git remote add origin` as appropriate. Never add `.env`, passwords, or database credentials to GitHub.

## Deployment

Choose a host that supports PHP 8.3+, Composer, and Laravel. Configure the production environment variables and a persistent database on that host; set `APP_DEBUG=false`, a generated `APP_KEY`, and a strong `POS_ADMIN_PASSWORD`. Deploy the pushed repository, install production dependencies, build frontend assets, run `php artisan migrate --force`, `php artisan db:seed --force`, and `php artisan storage:link`, then configure the host's document root to `public/`. Set up persistent/public storage for uploaded files. Add the live application URL to your submission after verifying login, image display, and sales on the deployed site.
