# Technical Architecture Document

Update this file in the same commit as any change to components, permissions, security rules or deployment. The database is described in [ERD.md](ERD.md).

## Purpose

A Laravel application that handles accounts:

- **Authentication** (who are you?): registration, password login, fingerprint or face login, login history, password reset by email or SMS.
- **Authorization** (what may you do?): roles, permissions, user administration and blocking.

Not built yet: email verification, a real SMS provider, and a shared login for other applications (OAuth).

## Overview

```mermaid
flowchart LR
    Browser["Browser or phone"] -->|HTTPS| Proxy["Load balancer"]
    Proxy --> App["Laravel on Octane and FrankenPHP<br>one or more servers"]
    App --> Database[("PostgreSQL or MySQL")]
    App --> Redis[("Redis<br>sessions, cache, rate limits, queue")]
    App -->|checks captcha| Google["Google reCAPTCHA"]
    Redis --> Worker["Queue worker"]
    Worker --> Messages["Email and SMS providers"]
```

This is the production design. Local development uses SQLite for everything.

| Part | Choice |
|---|---|
| Framework | Laravel 13, PHP 8.5 |
| Server | Laravel Octane with FrankenPHP |
| Pages | Blade, Tailwind CSS 4 |
| Fingerprint and face | `laravel/passkeys` (WebAuthn) |
| Tests | Pest |

## Code structure

A request passes through these layers:

| Layer | Location | Job |
|---|---|---|
| Route | `routes/web.php` | URL, middleware and permission |
| Form request | `app/Http/Requests` | Validate input |
| Controller | `app/Http/Controllers` | Connect the request, service and response |
| Service | `app/Service/Auth` | Login, registration, captcha, password, blocking and role logic |
| SMS | `app/Service/Sms` | `SmsSender` interface with one class per provider |
| Notification | `app/Notifications` | Emails and SMS, sent by the queue |
| Policy | `app/Policies` | Rules that depend on a specific record |
| Listener | `app/Listeners` | Save login attempts when Laravel reports them |
| Model | `app/Models` | Database access |

## Password login

```mermaid
sequenceDiagram
    actor User
    participant App
    participant Google
    participant DB as Database
    User->>App: Email or phone, password, captcha
    App->>App: Limit requests per IP
    App->>Google: Is the captcha valid?
    Google-->>App: Yes
    App->>App: Limit attempts per account
    App->>DB: Find the user, check the password
    App->>DB: Save the attempt with its IP address
    App->>User: New session, go to the dashboard
```

## Fingerprint and face login

The device checks the fingerprint, face or PIN and signs a random challenge. The server checks the signature with the stored public key. Biometric data never reaches the server. Adding or removing a device asks for the password first.

## Password reset

- **By email:** a link that works once, for 60 minutes.
- **By phone:** a 6-digit code that works once, for 10 minutes and 5 tries.

Each account can request 3 messages in 15 minutes. Known and unknown accounts get the same answer. Changing or resetting a password logs out every other device and sends an email notice.

Phone numbers are not verified at registration. Someone who enters a wrong number gives its owner the ability to reset the password, so verify numbers before relying on this in production.

To add an SMS provider, create a class that implements `SmsSender` and add it to the `match` in `AppServiceProvider`. The `log` driver refuses to run in production.

## Authorization

A user has roles, and a role has permissions. Code checks permissions, never role names.

| Permission | Allows | `admin` | `support` |
|---|---|---|---|
| `users.view` | List and open users | Yes | Yes |
| `login_attempts.view` | See the login history of other users | Yes | Yes |
| `roles.assign` | Change the roles of other users | Yes | No |
| `users.block` | Block and unblock other users | Yes | No |

Users without a role can only use their own account. Three rules protect access:

1. Nobody can change their own roles.
2. A role can only be given or taken by someone who holds all of its permissions.
3. Nobody can block themselves or someone who has a permission they lack.

A blocked user cannot log in by any method, and open sessions end on the next request.

Changing roles asks for the password and is written to the application log. Blocking is logged too.

To add a permission, add a case to `app/Enums/Permission.php`, protect the route with `->can(Permission::YourCase)`, run the role seeder and update the table above.

## Security rules

| Risk | Protection |
|---|---|
| Password guessing | 5 attempts per account and IP in 5 minutes, 100 per account in an hour |
| Request flooding | 30 login or registration requests per IP each minute, and 30 passkey requests |
| Bots | reCAPTCHA; login is refused if Google cannot confirm it |
| Finding out who has an account | Login gives the same error for an unknown account and a wrong password. Registration does reveal that an email is taken. |
| Session theft through a fixed ID | New session ID after login |
| Forged IP addresses | Forwarded addresses are accepted only from `TRUSTED_PROXIES` |
| Data leaking between requests in Octane | No user data in singletons or static properties |

IP addresses are personal data. They are deleted after 90 days (`LoginAttempt::RETENTION_DAYS`). Failed passkey logins are not recorded yet.

## Deployment

1. Set the production values listed in `.env.example`: HTTPS `APP_URL`, database, Redis, reCAPTCHA keys, mail server, SMS provider and `TRUSTED_PROXIES`.
2. Run `php artisan migrate --force`.
3. Run `php artisan db:seed --class=RoleSeeder --force`. It is safe to repeat.
4. Run `npm run build`, then `php artisan octane:reload`.
5. Run the Laravel scheduler, which deletes old login attempts, and a queue worker (`php artisan queue:work`), which sends email and SMS.
6. Create the first admin once: `php artisan user:assign-role you@example.com admin`.

## Decisions

| Decision | Reason |
|---|---|
| Sessions instead of API tokens | The pages are served by the same application |
| Permissions in code, roles in the database | A permission only matters where code checks it, while roles can differ per installation |
| Own roles code instead of a package | The need is small, and Laravel already provides Gates and Policies |
| Portable migrations | The service must run on both PostgreSQL and MySQL. So far it has only been tested on SQLite. |
