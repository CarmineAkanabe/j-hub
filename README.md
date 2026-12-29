# J-Hub

![CI](https://github.com/CarmineAkanabe/j-hub/actions/workflows/ci.yml/badge.svg)
![Version v0.1.0](https://img.shields.io/badge/version-v0.1.0-blue)
![PHP 8.3+](https://img.shields.io/badge/PHP-8.3%2B-777BB4?logo=php&logoColor=white)
![Laravel 13](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)
![PostgreSQL](https://img.shields.io/badge/PostgreSQL-supported-4169E1?logo=postgresql&logoColor=white)
![MIT License](https://img.shields.io/badge/license-MIT-green)

**J-Hub is a class-project job portal built with Laravel.** It connects job seekers, employers, and administrators in one web application.

> **Version:** v0.1.0 focuses on stabilizing the existing portal. PDF CV uploads, AI-powered CV feedback, and editable AI-assisted cover letters are planned for v0.2.0.

## Features

### Visitors

- Browse open jobs and view job details
- Search listings by keyword and location
- Register as a job seeker or employer

### Job seekers

- Apply to open jobs and follow application status
- Post, edit, and delete comments on job posts
- Receive notifications about application decisions
- Edit profile details and resume text

### Employers

- Create, edit, and manage job listings
- Review applicants and their current resume text
- Accept or refuse pending applications
- Receive application and comment notifications

### Administrators

- View platform totals, users, and activity logs
- View user details and delete user accounts (except their own)
- Manage their profile

## Screenshot

![J-Hub application interface](screenshots/ui.png)

## Tech stack

| Area | Technology |
|---|---|
| Backend | PHP 8.3+, Laravel 13 |
| Views | Blade |
| Database | PostgreSQL |
| Frontend | Tailwind CSS v4, Alpine.js, Vite |
| Tests | PHPUnit, Laravel feature tests |

## Getting started

### Requirements

- PHP 8.3 or newer with the PostgreSQL PDO extension
- Composer
- PostgreSQL
- Node.js and npm

### Install

```bash
git clone https://github.com/CarmineAkanabe/j-hub.git
cd j-hub
composer install
npm ci
```

Create a PostgreSQL database (for example, with `psql -U postgres -c "CREATE DATABASE jhub;"`), then copy the example environment file and generate an application key:

```bash
cp .env.example .env
php artisan key:generate
```

On PowerShell, use `Copy-Item .env.example .env` in place of `cp`.

Set the PostgreSQL database name, username, and password in `.env`:

```env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=jhub
DB_USERNAME=postgres
DB_PASSWORD=
```

Run migrations and seed the local demo data:

```bash
php artisan migrate --seed
```

> `php artisan migrate:fresh --seed` drops all existing tables before rebuilding them. Use it only when you intend to reset the database.
>
> When upgrading an existing database, check for duplicate applications for the same job seeker and job before migrating; v0.1.0 adds a database constraint that prevents them.

### Run the app

Start Laravel and Vite in separate terminals:

```bash
php artisan serve
npm run dev
```

Open <http://localhost:8000>.

Build frontend assets for production:

```bash
npm run build
```

## Tests and CI

Run the test suite locally with:

```bash
php artisan test
```

The local PHPUnit configuration uses an in-memory SQLite database. GitHub Actions runs the same tests against PostgreSQL and builds the frontend assets on pushes and pull requests.

## Demo account

The database seeder creates an admin account:

```text
Email: admin@jhub.com
Password: password
```

This account is for local demos only. Do not use the seeded credentials in a deployed environment.

## Project structure

```text
app/                 Controllers, requests, models, policies, and domain enums
database/            Migrations, factories, and demo seeders
resources/views/     Blade templates and reusable components
resources/css/       Tailwind styles
resources/js/        Alpine.js entry point
routes/web.php       Public, authentication, and role-protected routes
tests/               PHPUnit unit and feature tests
.github/workflows/   GitHub Actions CI
```

## Project team

| Name | Role | GitHub |
|---|---|---|
| Abanda Ambrouise | Product Owner | [@AmbroiseAB](https://github.com/AmbroiseAB) |
| Serge Manju | Backend & Platform | [@CarmineAkanabe](https://github.com/CarmineAkanabe) |
| Christine | UI & Content | [@Krystyna21](https://github.com/Krystyna21) |
| Herbet | QA & Support | [@NkengH](https://github.com/NkengH) |
| Samuel | Operations | [@Nsan-237](https://github.com/Nsan-237) |
| Mecula | Infrastructure | [@Dankun3](https://github.com/Dankun3) |

## License

J-Hub is released under the [MIT License](LICENSE).
