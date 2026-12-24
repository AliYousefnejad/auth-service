# Entity Relationship Diagram

Update this file in the same commit as any migration. `tests/Feature/DocumentationTest.php` fails when a table or column is missing.

## Accounts and access

```mermaid
erDiagram
    users ||--o{ passkeys : "logs in with"
    users ||--o{ login_attempts : "has history"
    users ||--o{ role_user : "is given"
    roles ||--o{ role_user : "is given to"
    users ||--o{ sessions : "is logged in through"
    users ||--o| password_reset_tokens : "resets password with"

    users {
        bigint id PK
        string name
        string email UK "always lowercase"
        timestamp email_verified_at "nullable"
        string password "hashed"
        string remember_token "nullable"
        timestamp created_at
        timestamp updated_at
        string phone UK "nullable, international format"
        timestamp blocked_at "nullable, set while blocked"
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
    login_attempts {
        bigint id PK
        bigint user_id FK "null when no account matched"
        string method "password, passkey, remember_me, registration"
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

Deleting a user also deletes their passkeys, login attempts and role assignments. Reset codes sent by SMS live in the cache for 10 minutes, not in a table.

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
