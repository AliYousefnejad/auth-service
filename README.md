# Auth Service

[![Tests](https://github.com/AliYousefnejad/auth-service/actions/workflows/tests.yml/badge.svg)](https://github.com/AliYousefnejad/auth-service/actions/workflows/tests.yml)

An authentication and authorization service built with Laravel 13 and Octane. It handles accounts for its own pages and works as an OAuth2 login server for other applications.

## Features

- Login with a password or an SMS code, protected by reCAPTCHA and rate limits
- Two-factor login with an authenticator app and recovery codes
- Email and phone verification
- Fingerprint and face login with passkeys (WebAuthn)
- Google and GitHub login
- OAuth2 server with PKCE for web and mobile applications
- Password reset by email link or SMS code
- Login history with IP address, browser and method
- Roles and permissions, with admin pages to manage and block users
- KYC levels with a review history, and a Shahkar check of the national code and phone

## Requirements

- PHP 8.5 and Composer
- Node.js and npm
- SQLite for development, PostgreSQL or MySQL with Redis for production

## Installation

```bash
git clone https://github.com/AliYousefnejad/auth-service.git
cd auth-service
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan passport:keys
touch database/database.sqlite
php artisan migrate
php artisan db:seed --class=RoleSeeder
npm run build
```

Start the server and the queue worker in two terminals:

```bash
php artisan octane:start
php artisan queue:work
```

Open `http://localhost:8000/register`. Use `localhost` instead of `127.0.0.1`, because passkeys are tied to the domain in `APP_URL`.

Create the first admin after registering:

```bash
php artisan user:assign-role you@example.com admin
```

During development, emails and SMS messages are written to `storage/logs/laravel.log`, and reCAPTCHA uses Google's public test keys.

## Current user

| Client | Request | Not logged in |
|---|---|---|
| Same domain, session cookie | `GET /session` | `"authenticated": false` |
| Other application, access token | `GET /api/v1/user` | `401` |

Both return the account status. The other fields are described in the [architecture document](docs/TAD.md#current-user-for-frontends).

## Connect an application

```bash
php artisan passport:client            # Web application with a server
php artisan passport:client --public   # Mobile or browser application
```

| Endpoint | Purpose |
|---|---|
| `GET /oauth/authorize` | Send the user here to log in |
| `POST /oauth/token` | Exchange the code or refresh token |
| `GET /api/v1/user` | Read the user |

Available scopes: `profile`, `email`, `phone` and `kyc`.

## Tests

```bash
php artisan test
vendor/bin/pint
```

GitHub Actions runs the tests on SQLite, MySQL 8.4 and PostgreSQL 18 after every push.

## Documentation

- [Technical architecture](docs/TAD.md): design, security rules, permissions and deployment
- [Entity relationship diagram](docs/ERD.md): database tables

Read the [deployment steps](docs/TAD.md#deployment) before going to production. Kavenegar needs an API key and an approved template, and a real Shahkar provider must be added first.
