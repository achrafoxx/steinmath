# SteinMath

SteinMath is a math course platform for Moroccan middle and high school students. It publishes the course documents for each level — from 1AC up to 2BAC SM — as PDF lessons, and gives the site owner a small admin panel for keeping levels, lessons, partners and site settings up to date.

I built it as a single Laravel application: a public site with the course catalogue, and a Filament admin panel at `/admin` where the content is managed. Course PDFs are uploaded to the server's storage directory rather than committed to the repository.

## What the site does

**Course catalogue**
- Levels (`levels`) hold the order and the display name; lessons (`lessons`) belong to a level and carry the PDF path, description and summary.
- Lesson pages render the course details, the curriculum summary, and the related lessons of the same level.
- The lesson PDF can be previewed in the browser or downloaded from `/cours/{slug}/telecharger`. Downloads are rate limited to 20 requests per minute per client.
- Full-text search across lesson titles and descriptions at `/recherche`.

**Public pages**
- Home page with the current levels, latest lessons and partner logos.
- Level pages, an about page, contact page, privacy policy and terms of use.
- Contact form stored in `contact_messages`, rate limited to 5 submissions per minute. Messages are also emailed to the address configured in the site settings.

**Search engine handling**
- `sitemap.xml` generated from the published lessons and levels, and a `robots.txt` route.
- Per-page metadata kept in `page_seos` (title, description, canonical, Open Graph, keywords) and editable from the admin panel.
- Schema.org `Course` JSON-LD on every lesson page.

**Admin panel**
- Filament panel at `/admin` with resources for levels, lessons, partners, page SEO entries and contact messages.
- A site settings page for the contact details, social links and analytics snippets, stored in `site_settings`.

**Content tooling**
- `php artisan steinmath:generate-summaries` builds the short curriculum summaries shown on the level pages.
- `php artisan steinmath:audit-content` writes a CSV audit of lessons that are missing a PDF, a summary or metadata.

## Stack

| Layer | Choice |
| --- | --- |
| Language | PHP 8.3 |
| Framework | Laravel 13 |
| Database | MySQL 8 (utf8mb4) |
| Admin panel | Filament 5 (Livewire) |
| Front end | Blade templates, Tailwind CSS 4, Alpine.js 3 |
| Build tool | Vite 8 (`laravel-vite-plugin`) |
| Tests | PHPUnit 12.5 |

## Repository layout

```
cpanel_deploy/
  laravel_app/        the Laravel application (app code, migrations, seeders, tests)
  public_html/        the web root used by the cPanel deployment (entry point, compiled assets)
```

`public_html/index.php` bootstraps the application from `laravel_app/`. On a cPanel host the document root points at `public_html`, and the Laravel folder sits outside it.

## Local setup

Requirements: PHP 8.3 with `pdo_mysql`, Composer, Node.js 20+ and a MySQL server.

```bash
cd cpanel_deploy/laravel_app

composer install
cp .env.example .env
php artisan key:generate
```

Create an empty database and point `.env` at it:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=steinmath
DB_USERNAME=root
DB_PASSWORD=
```

Then create the schema and load the demo content:

```bash
php artisan migrate --seed
```

The seeders create a demo administrator from `ADMIN_EMAIL` and `ADMIN_PASSWORD` in `.env` (defaults: `admin@steinmath.test` / `password`), thirteen levels and a handful of sample lessons. Change those values before using the panel on a real deployment.

Build the front-end assets and start the development server:

```bash
npm install
npm run build
php artisan serve
```

The site runs at `http://localhost:8000` and the panel at `http://localhost:8000/admin`.

### Course PDFs

The PDF files are not part of this repository. Place them in `laravel_app/storage/app/public/lessons/pdfs/` and link the storage directory, or upload them through the admin panel:

```bash
php artisan storage:link
```

Without the PDFs the catalogue still renders; the download and preview links return a 404 until the files are in place.

## Tests

```bash
cd cpanel_deploy/laravel_app
php artisan test
```

The suite (14 tests) boots the real application against an in-memory SQLite database, runs the migrations, seeds the demo content and checks the home page, level and lesson pages, search, the contact form submission, the Filament login screen, `sitemap.xml` and `robots.txt`.

## Deployment notes

- Set `APP_ENV=production`, `APP_DEBUG=false` and a real `APP_KEY`.
- Run `php artisan migrate --force`, then `php artisan optimize:clear` followed by `php artisan config:cache`, `route:cache` and `view:cache`.
- The document root must be `public_html`; the `laravel_app` folder stays above it.
- Course files go under `storage/app/public/lessons/pdfs/`, and `public_html/storage` must be a link to `laravel_app/storage/app/public`.
- The compiled Filament assets (`public_html/js`, `public_html/css`, `public_html/fonts`) are not tracked here; publish them on the server with `php artisan filament:assets`.

---

Copyright (c) 2026 Achraf Fedjikh. All Rights Reserved.
