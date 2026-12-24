# Entity Relationship Diagram

Update this file in the same commit as any migration. `tests/Feature/DocumentationTest.php` fails when a table or column is missing.

## Accounts and access

```mermaid
erDiagram
    users ||--o{ passkeys : "logs in with"
    users ||--o{ kyc_reviews : "is reviewed in"
    users ||--o{ kyc_reviews : "reviews"
    users ||--o{ login_attempts : "has history"
    users ||--o{ role_user : "is given"
    roles ||--o{ role_user : "is given to"
    users ||--o{ sessions : "is logged in through"
    users ||--o{ social_accounts : "logs in with"
    users ||--o| password_reset_tokens : "resets password with"

    users {
        bigint id PK
        string name
        string email UK "always lowercase"
        timestamp email_verified_at "nullable"
        string password "hashed, null for Google or GitHub users without one"
        string remember_token "nullable"
        timestamp created_at
        timestamp updated_at
        string phone UK "nullable, international format"
        timestamp blocked_at "nullable, set while blocked"
        tinyint kyc_level "0 to 3"
        timestamp phone_verified_at "nullable, an unverified phone cannot log in by SMS"
        text national_code "nullable, encrypted"
        string national_code_hash UK "nullable, keyed hash to find duplicates"
        timestamp national_code_verified_at "nullable, confirmed by Shahkar"
        text two_factor_secret "nullable, encrypted"
        text two_factor_recovery_codes "nullable, encrypted list of hashes"
        bigint two_factor_last_step "stops a code from being used twice"
        timestamp two_factor_confirmed_at "nullable, set while two-factor login is on"
    }
    passkeys {
        bigint id PK
        bigint user_id FK
        string name "device name"
        string credential_id UK
        json credential "public key, never a fingerprint or face"
        timestamp last_used_at "nullable"
        timestamp created_at
        timestamp updated_at
    }
    social_accounts {
        bigint id PK
        bigint user_id FK "unique together with provider"
        string provider "google, github"
        string provider_id "unique together with provider"
        timestamp created_at
        timestamp updated_at
    }
    kyc_reviews {
        bigint id PK
        bigint user_id FK
        bigint reviewer_id FK "null for automatic changes and deleted reviewers"
        tinyint old_level
        tinyint new_level
        string note "reason"
        timestamp created_at
    }
    login_attempts {
        bigint id PK
        bigint user_id FK "null when no account matched"
        string method "password, otp, two_factor, passkey, remember_me, registration, google, github"
        string status "succeeded, failed, blocked"
        string ip_address "IPv4 or IPv6"
        string user_agent "browser, up to 512 characters"
        timestamp created_at "deleted after 90 days"
    }
    roles {
        bigint id PK
        string name UK
        json permissions "list of Permission enum values"
        timestamp created_at
        timestamp updated_at
    }
    role_user {
        bigint user_id PK, FK
        bigint role_id PK, FK
        timestamp created_at
        timestamp updated_at
    }
    sessions {
        string id PK
        bigint user_id "nullable, no foreign key"
        string ip_address "nullable"
        text user_agent "nullable"
        longtext payload
        int last_activity
    }
    password_reset_tokens {
        string email PK "no foreign key"
        string token
        timestamp created_at
    }
```

Deleting a user also deletes their passkeys, social accounts, KYC reviews, login attempts and role assignments. SMS codes live in the cache for 5 minutes, not in a table.

## OAuth2 server

Other applications log users in through these Laravel Passport tables. They have no database foreign keys.

```mermaid
erDiagram
    users ||--o{ oauth_auth_codes : "approves"
    users ||--o{ oauth_access_tokens : "is represented by"
    oauth_clients ||--o{ oauth_auth_codes : "requests"
    oauth_clients ||--o{ oauth_access_tokens : "holds"
    oauth_access_tokens ||--o| oauth_refresh_tokens : "is renewed with"

    oauth_clients {
        uuid id PK
        string owner_type "null for our own applications"
        bigint owner_id "null for our own applications"
        string name
        string secret "hashed, null for mobile and browser apps"
        string provider "nullable"
        text redirect_uris "JSON list"
        text grant_types "JSON list"
        boolean revoked
        timestamp created_at
        timestamp updated_at
    }
    oauth_auth_codes {
        char id PK
        bigint user_id
        uuid client_id
        text scopes "nullable"
        boolean revoked
        datetime expires_at
    }
    oauth_access_tokens {
        char id PK
        bigint user_id "nullable"
        uuid client_id
        string name "nullable"
        text scopes "nullable"
        boolean revoked
        timestamp created_at
        timestamp updated_at
        datetime expires_at "15 minutes"
    }
    oauth_refresh_tokens {
        char id PK
        char access_token_id
        boolean revoked
        datetime expires_at "30 days"
    }
```

## Framework tables

These have no relationships. With Redis in production, `sessions`, `cache`, `cache_locks` and `jobs` stay empty.

```mermaid
erDiagram
    cache {
        string key PK
        mediumtext value
        bigint expiration
    }
    cache_locks {
        string key PK
        string owner
        bigint expiration
    }
    jobs {
        bigint id PK
        string queue
        longtext payload
        smallint attempts
        int reserved_at
        int available_at
        int created_at
    }
    job_batches {
        string id PK
        string name
        int total_jobs
        int pending_jobs
        int failed_jobs
        longtext failed_job_ids
        mediumtext options
        int cancelled_at
        int created_at
        int finished_at
    }
    failed_jobs {
        bigint id PK
        string uuid UK
        string connection
        string queue
        longtext payload
        longtext exception
        timestamp failed_at
    }
    migrations {
        int id PK
        string migration
        int batch
    }
```
