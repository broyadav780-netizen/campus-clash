# Campus Clash

Campus Clash is a PHP/MySQL sports and esports tournament platform for Indian colleges.

## Included

- Responsive dark sports-tech public website
- PDO/MySQL database access with prepared statements
- Student, organizer, referee and admin role routing
- Registration, login, logout, email verification and password reset
- CSRF protection, secure session cookies and login throttling
- Tournament creation and server-side directory filtering
- Team creation, invitations and acceptance/rejection
- Single-elimination, double-elimination, round-robin, league and group-knockout fixture generation
- Transactional match result submission with match event history and standings updates
- AJAX live-match API
- 40-table normalized MySQL schema and seed data
- SMTP-ready PHPMailer integration
- Automated local checks

## Local setup

Requirements:

- PHP 8.3+
- MySQL 8+ (MariaDB 10.11+ is compatible for local testing)
- Apache with `mod_rewrite`, or PHP's built-in server

1. Import the database:

```sh
mysql -u root -p < database/schema.sql
mysql -u root -p < database/seed.sql
```

2. Copy `.env.example` to `.env` and set database credentials.
3. Install Composer dependencies:

```sh
composer install
```

4. Start the local server:

```sh
php -S localhost:8080 -t public public/index.php
```

5. Open `http://localhost:8080`.

## Tests

```sh
php tests/run.php
```

The test runner validates HTML escaping, CSRF generation, password validation, the 40-table schema and seed counts.

## Project structure

```text
app/              Application classes and controllers
config/           Environment-backed configuration
database/         Schema, seed data and database documentation
public/           Public web root, CSS, JavaScript and front controller
resources/views/ Server-rendered templates
routes/           Web and API routes
storage/          Logs and generated certificates
tests/            Automated local checks
```

## Production

See [DEPLOYMENT.md](DEPLOYMENT.md) for hosting, Apache, HTTPS, database, SMTP and backup instructions. A public URL cannot be claimed without domain and hosting credentials.

