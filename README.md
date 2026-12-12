# Campus Clash

Campus Clash is a responsive college sports and esports tournament platform. The PHP application in this repository is the active implementation target; the root `index.html` and `assets/` files preserve the earlier static concept while the PHP platform is built out.

## Technology

- PHP 8.3+ with Composer and PDO
- MySQL 8+ with InnoDB, foreign keys, indexes, and migrations
- Bootstrap 5, Bootstrap Icons, vanilla JavaScript, and Chart.js

## Run the PHP application

1. Install PHP 8.3+ with `pdo_mysql`, `mbstring`, `fileinfo`, `openssl`, and `json` extensions, Composer, and MySQL 8+.
2. Install dependencies with `composer install`.
3. Create the database from `database/schema.sql`, then load reference data with `database/seed.sql`.
4. Copy `.env.example` to `.env`, set a random `APP_KEY`, and configure the restricted MySQL user. Leave `MAIL_ENABLED=false` until SMTP is configured.
5. Set Apache's document root to the `public/` directory and enable rewrite rules, or use PHP's development server for local work:

```sh
php -S 127.0.0.1:8000 -t public
```

Open `http://127.0.0.1:8000`. The PHP web root is `public/`; `app/`, `config/`, `database/`, `resources/`, and `storage/` must not be directly web-accessible.

## Current repository state

The current main branch's original landing page is static HTML. The PHP/MySQL implementation lives under `app/`, `config/`, `database/`, `public/`, `resources/`, and `routes/`. The PHP app uses actual database records where available and empty states otherwise. Development seed data includes roles, sports, esports, and settings only; no fake tournaments or scores are included.

The implementation is being completed in phases. Authentication and public data access are the first functional slice; the student, organizer, referee, and admin pages must not be mistaken for complete features until their backend workflows and authorization checks are implemented and tested. See `DEPLOYMENT.md` for configuration and hosting preparation.

## Test status

The test runner in `tests/` needs to use a disposable test database. Do not run destructive integration tests against the configured production database. PHP/MySQL execution must be verified in an environment with PHP 8.3+, PDO MySQL, and MySQL 8+.

## Deployment

GitHub Pages can serve only the static reference site; it cannot run this PHP application or MySQL. Deploy the PHP app on Apache-compatible PHP/MySQL hosting with HTTPS, with `public/` as document root. Do not call deployment complete until the live URL is opened and the major flows are verified.
