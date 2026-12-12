# Campus Clash deployment preparation

This document describes the target hosting setup. The application is still under implementation and is not production-ready. Do not deploy it to accept real registrations until the required feature, security, and integration checks in the project plan have passed.

## 1. Hosting requirements

Use a PHP/MySQL provider with:

- PHP 8.3 or newer
- MySQL 8 or MariaDB 10.11+
- Apache with `mod_rewrite`
- HTTPS/Let's Encrypt
- SSH or file manager access
- Cron support

The public web root must point to `public/`. Keep `.env`, `app/`, `config/`, `database/`, `resources/`, `storage/` and `routes/` outside the public directory when the host permits.

## 2. Domain and DNS

1. Purchase a domain.
2. Point the domain's A/AAAA records to the hosting server.
3. Add the domain in the hosting control panel.
4. Enable automatic HTTPS and redirect all HTTP traffic to HTTPS.

## 3. Database

1. Create `campus_clash`.
2. Create a restricted database user with only required privileges.
3. Import `database/schema.sql`.
4. Import `database/seed.sql`.
5. Verify 40 tables exist.

## 4. Application files

Upload the project contents. Set the document root to `public/`. Run:

```sh
composer install --no-dev --optimize-autoloader
```

Copy `.env.example` to `.env` and set:

- `APP_URL=https://your-domain.example`
- `APP_ENV=production`
- `APP_DEBUG=false`
- `APP_KEY=<random 32-byte secret>`
- Database host, name, user and password
- SMTP host, port, username, password and from address

Never commit `.env`.

## 5. SMTP

Set `MAIL_ENABLED=true` only after SMTP credentials are verified. The application logs a disabled-mail event instead of claiming an email was sent.

## 6. Apache

The `public/.htaccess` file enables front-controller routing. Confirm `mod_rewrite` is enabled and `AllowOverride FileInfo` permits `.htaccess`.

## 7. Production checks

- Open the public homepage over HTTPS.
- Register a student and verify the email link.
- Register an organizer and verify role access.
- Create a tournament.
- Test team creation and invitations.
- Generate fixtures and submit a match result.
- Verify standings and match event history.
- Test login rate limiting and unauthorized routes.
- Confirm upload directories are writable but not executable.
- Schedule database backups.

## 8. Actual deployment status

No provider, domain, or hosting credentials have been selected or supplied. This repository has not been deployed to PHP/MySQL hosting, and no public PHP URL has been verified. Once the application is production-ready, select a provider based on available credentials and requirements, follow these steps, then open and verify the live site and its core workflows.

