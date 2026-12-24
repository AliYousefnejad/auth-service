# Technical Architecture Document

Update this file in the same commit as any change to components, permissions, security rules or deployment. The database is described in [ERD.md](ERD.md).

## Purpose

A Laravel application that handles accounts:

- **Authentication** (who are you?): registration, login with a password, SMS code, fingerprint or face, two-factor login, email and phone verification, login history, password reset by email or SMS, Google and GitHub login.
- **Login server** (OAuth2): other applications send their users here to log in.
- **Authorization** (what may you do?): roles, permissions, user administration and blocking.

Not built yet: a real Shahkar provider and uploading KYC documents.

## Overview

```mermaid
flowchart LR
    Browser["Browser or phone"] -->|HTTPS| Proxy["Load balancer"]
    Clients["Other applications"] -->|OAuth2| Proxy
    Proxy --> App["Laravel on Octane and FrankenPHP<br>one or more servers"]
    App --> Database[("PostgreSQL or MySQL")]
    App --> Redis[("Redis<br>sessions, cache, rate limits, queue")]
    App -->|checks captcha| Google["Google reCAPTCHA"]
    Redis --> Worker["Queue worker"]
    Worker --> Messages["Email server and Kavenegar"]
    App -->|checks national code| Shahkar["Shahkar provider"]
```

This is the production design. Local development uses SQLite for everything.

| Part | Choice |
|---|---|
| Framework | Laravel 13, PHP 8.5 |
| Server | Laravel Octane with FrankenPHP |
| Pages | Blade, Tailwind CSS 4 |
| Fingerprint and face | `laravel/passkeys` (WebAuthn) |
| OAuth2 server | `laravel/passport` |
| Google and GitHub login | `laravel/socialite` |
| Two-factor login | `pragmarx/google2fa`, `bacon/bacon-qr-code` |
| SMS | Kavenegar |
| Tests | Pest |

## Code structure

A request passes through these layers:

| Layer | Location | Job |
|---|---|---|
| Route | `routes/web.php`, `routes/api.php` | URL, middleware and permission |
| Form request | `app/Http/Requests` | Validate input |
| Controller | `app/Http/Controllers` | Connect the request, service and response |
| Service | `app/Service/Auth` | Login, registration, captcha, password, blocking and role logic |
| SMS | `app/Service/Sms` | `SmsSender` interface with one class per provider |
| Shahkar | `app/Service/Shahkar` | `ShahkarVerifier` interface with one class per provider |
| Job | `app/Jobs` | Send SMS codes from the queue |
| Notification | `app/Notifications` | Emails, sent by the queue |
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

## SMS codes (OTP)

One service, `OtpService`, handles the codes for login, phone verification and password reset.

- A code has 6 digits and works once, for 5 minutes and 5 tries, and only for the purpose it was sent for.
- A number can get 3 codes in 15 minutes and 10 a day, across all purposes.
- Only verified numbers can log in or reset a password. Other numbers get the same answer but no message.
- Forms for guests require the captcha, because every SMS costs money.

`SMS_DRIVER` chooses the provider:

| Driver | Use |
|---|---|
| `log` | Development. Writes codes to the log and refuses to run in production. |
| `kavenegar` | Production. Needs `KAVENEGAR_API_KEY` and an approved template with `%token` in `KAVENEGAR_TEMPLATE`. Separate templates are possible with `KAVENEGAR_TEMPLATE_LOGIN`, `_VERIFY_PHONE` and `_RESET_PASSWORD`. |

To add a provider, create a class that implements `SmsSender` and add it to the `match` in `AppServiceProvider`.

## Email and phone verification

- **Email:** a signed link is sent after registration. The admin pages need a verified email. Other applications receive `email_verified` and decide for themselves.
- **Phone:** a number is saved only after its code is confirmed. A verified number belongs to one account.

Phone numbers are stored in the international format. `09121234567` and Persian digits are accepted.

## Two-factor login

After a password, SMS code, Google or GitHub login, the user also enters a code from an authenticator app. Fingerprint and face login skip this step, because they already need the device and its owner.

- The secret is encrypted. Each app code works once.
- 8 recovery codes are shown once and stored as hashes.
- 5 tries in 15 minutes per user. Starting the login again does not reset this.
- A person with `two_factor.reset` can turn it off for a user who lost everything. This asks for the password, is logged, and sends the user an email. The same limits as for blocking apply.

## Password reset

- **By email:** a link that works once, for 60 minutes.
- **By phone:** an SMS code to a verified number.

Each account can request 3 links in 15 minutes. Known and unknown accounts get the same answer. Changing or resetting a password logs out every other device, ends the access of other applications and sends an email notice.

A reset does not turn off two-factor login.

## Login server (OAuth2)

```mermaid
sequenceDiagram
    actor User
    participant Shop as Other application
    participant Auth as This service
    User->>Shop: Log in
    Shop->>Auth: GET /oauth/authorize with a PKCE challenge
    Auth->>User: Login page, if there is no session yet
    Auth->>Shop: Redirect with a code that works once
    Shop->>Auth: POST /oauth/token with the code and verifier
    Auth-->>Shop: Access token and refresh token
    Shop->>Auth: GET /api/v1/user
    Auth-->>Shop: The user details covered by the scopes
```

| Scope | Shares |
|---|---|
| none | ID and status |
| `profile` | Name |
| `email` | Email and whether it is verified |
| `phone` | Phone number and whether it is verified |
| `kyc` | KYC level |

Register an application with `php artisan passport:client`. Add `--public` for mobile and browser apps, which cannot keep a secret and must use PKCE.

- Our own applications with a secret skip the consent page. Public clients and clients with an owner always show it.
- Clients created on the command line have no owner, so they count as our own. Set `owner_type` and `owner_id` for a third party.
- Access tokens last 15 minutes and refresh tokens 30 days. Each refresh token works once.
- The password, implicit and device grants are off.
- Logging out here does not log the user out of the other applications. Each one has its own session.

## Current user for frontends

| Frontend | Request | Not logged in |
|---|---|---|
| On this domain (session cookie) | `GET /session` | `200` with `"authenticated": false` |
| Other domain or mobile app (access token) | `GET /api/v1/user` | `401` |

```json
{
  "authenticated": true,
  "user": {
    "id": "1",
    "name": "Sam",
    "email": "sam@example.com",
    "email_verified": true,
    "phone": "+989121234567",
    "phone_verified": true,
    "two_factor_enabled": false,
    "status": "active",
    "kyc_level": 2,
    "permissions": ["users.view"]
  }
}
```

`/api/v1/user` puts the fields allowed by the scopes inside `data`, without `permissions`. When a user is blocked, `GET /session` answers once with `403` and `"status": "blocked"`, and then as for a guest. Access tokens of a blocked user get `401`.

Frontends use these values to choose what to show. The server must still check every action.

## KYC levels

| Level | Meaning |
|---|---|
| 0 | Not verified |
| 1 | Phone and national code belong to the same person (Shahkar) |
| 2 | Identity document checked |
| 3 | Identity and address checked |

**Level 1 is automatic.** The user verifies an Iranian mobile number and enters a national code. The control digit is checked first, then Shahkar is asked.

- 3 checks a day per user. Outages do not count.
- One account per national code, and one national code per account.
- The national code is stored encrypted and is never sent to frontends or other applications.
- A new phone number sets the level back to 0.

`SHAHKAR_DRIVER=fake` gives a fixed answer and refuses to run in production. To connect the real service, create a class that implements `ShahkarVerifier` and add it to the `match` in `AppServiceProvider`.

**Levels 2 and 3 are set by hand.** A person with `kyc.update` chooses the level and gives a reason. Nobody can change their own level. Every change is kept in `kyc_reviews`.

## Google and GitHub login

A button appears once the provider has a client ID. A first login creates a user, but only with a verified email address. If that email already has an account, the user must log in and connect the provider on the account page. Connecting by email alone would let someone register with an address they do not own and wait for its real owner.

## Authorization

A user has roles, and a role has permissions. Code checks permissions, never role names.

| Permission | Allows | `admin` | `support` |
|---|---|---|---|
| `users.view` | List and open users | Yes | Yes |
| `login_attempts.view` | See the login history of other users | Yes | Yes |
| `roles.assign` | Change the roles of other users | Yes | No |
| `users.block` | Block and unblock other users | Yes | No |
| `kyc.update` | Change the KYC level of other users | Yes | No |
| `two_factor.reset` | Turn off two-factor login for other users | Yes | No |

Users without a role can only use their own account. Three rules protect access:

1. Nobody can change their own roles.
2. A role can only be given or taken by someone who holds all of its permissions.
3. Nobody can block themselves or someone who has a permission they lack.

A blocked user cannot log in by any method, and open sessions end on the next request, and other applications lose access.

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
| Stolen password | Two-factor login |
| SMS costs and spam | Captcha, 3 codes in 15 minutes and 10 a day per number |
| Stolen database | National codes and two-factor secrets are encrypted with `APP_KEY` |
| Data leaking between requests in Octane | No user data in singletons or static properties |

IP addresses are personal data. They are deleted after 90 days (`LoginAttempt::RETENTION_DAYS`). Failed passkey logins are not recorded yet.

## Deployment

1. Set the production values listed in `.env.example`: HTTPS `APP_URL`, database, Redis, reCAPTCHA keys, mail server, Kavenegar, Shahkar and `TRUSTED_PROXIES`. Keep `APP_KEY` safe and unchanged: without it, national codes and two-factor secrets cannot be read.
2. Run `php artisan passport:keys` once and use the same two keys on every server. Then run `php artisan migrate --force`.
3. Run `php artisan db:seed --class=RoleSeeder --force`. It is safe to repeat.
4. Run `npm run build`, then `php artisan octane:reload`.
5. Run the Laravel scheduler, which deletes old login attempts and tokens, and a queue worker (`php artisan queue:work`), which sends email and SMS.
6. Create the first admin once: `php artisan user:assign-role you@example.com admin`.

## Decisions

| Decision | Reason |
|---|---|
| Sessions for our own pages, OAuth2 for other applications | A session can be ended at any time and its cookie is hidden from JavaScript. Tokens are for applications on other domains and mobile apps. |
| Permissions in code, roles in the database | A permission only matters where code checks it, while roles can differ per installation |
| Own roles code instead of a package | The need is small, and Laravel already provides Gates and Policies |
| Portable migrations | The service must run on both PostgreSQL and MySQL. GitHub Actions runs every test on both, and on SQLite, after each push. |
