# Project Flow & ER Diagram — TaskNova

## 1. High-Level User Flow

```
                         ┌─────────────────┐
                         │   Landing Page   │
                         └────────┬─────────┘
                                  │
                 ┌────────────────┴────────────────┐
                 ▼                                  ▼
          ┌─────────────┐                    ┌─────────────┐
          │   Register   │                    │    Login     │
          └──────┬──────┘                    └──────┬──────┘
                 ▼                                   │
        ┌─────────────────┐                          │
        │  Verify OTP      │                          │
        │  (email code)    │                          │
        └────────┬────────┘                          │
                 ▼                                   ▼
                 └───────────────┬───────────────────┘
                                 ▼
                        ┌─────────────────┐
                        │    Dashboard     │◄────────────────┐
                        │ (stats + charts) │                 │
                        └────────┬────────┘                  │
                 ┌───────────────┼────────────────┐          │
                 ▼               ▼                ▼          │
         ┌──────────────┐ ┌─────────────┐  ┌─────────────┐   │
         │   Projects    │ │    Tasks    │  │   Profile   │   │
         │ (AJAX CRUD)   │ │ (AJAX CRUD, │  │ (avatar,    │   │
         │               │ │ search,     │  │  password)  │   │
         │               │ │ filter,     │  │             │   │
         │               │ │ pagination, │  │             │   │
         │               │ │ CSV export) │  │             │   │
         └──────────────┘ └─────────────┘  └─────────────┘   │
                                 │                             │
                                 └─────────────────────────────┘
                                 ▼ (admin role only)
                        ┌─────────────────┐
                        │   Admin Panel    │
                        │ (user & role mgmt)│
                        └─────────────────┘
```

## 2. Authentication Sequence (OTP)

```
User            Browser (JS)         PHP (auth/register.php)      MySQL          Mailer
 │  fill form  →     │                        │                     │              │
 │                   │──── POST form ────────▶│                     │              │
 │                   │                        │── validate + hash ─▶│              │
 │                   │                        │── INSERT user ─────▶│              │
 │                   │                        │── INSERT otp_code ─▶│              │
 │                   │                        │──── send OTP email ──────────────▶│
 │                   │◀─── redirect ──────────│                     │              │
 │                   │   to verify_otp.php    │                     │              │
 │  enter 6-digit    │                        │                     │              │
 │  code             │──── POST otp ─────────▶│                     │              │
 │                   │                        │── SELECT + compare─▶│              │
 │                   │                        │── UPDATE verified ─▶│              │
 │                   │◀─── success, link to login ──────────────────│              │
```

## 3. Entity-Relationship Diagram

```mermaid
erDiagram
    ROLES ||--o{ USERS : has
    USERS ||--o{ OTP_VERIFICATIONS : requests
    USERS ||--o{ PASSWORD_RESETS : requests
    USERS ||--o{ USER_SESSIONS : opens
    USERS ||--o{ PROJECTS : owns
    USERS ||--o{ PROJECT_MEMBERS : joins
    PROJECTS ||--o{ PROJECT_MEMBERS : includes
    PROJECTS ||--o{ TASKS : contains
    USERS ||--o{ TASKS : "assigned to"
    USERS ||--o{ TASKS : creates
    USERS ||--o{ NOTIFICATIONS : receives
    USERS ||--o{ ACTIVITY_LOGS : performs

    ROLES {
        int role_id PK
        varchar role_name
    }
    USERS {
        int user_id PK
        varchar full_name
        varchar email UK
        varchar password_hash
        int role_id FK
        varchar avatar
        tinyint is_verified
        enum status
        enum theme_pref
        datetime created_at
    }
    OTP_VERIFICATIONS {
        int otp_id PK
        int user_id FK
        varchar otp_code
        enum purpose
        datetime expires_at
        tinyint is_used
    }
    PASSWORD_RESETS {
        int reset_id PK
        int user_id FK
        varchar token_hash
        datetime expires_at
        tinyint used
    }
    USER_SESSIONS {
        varchar session_id PK
        int user_id FK
        varchar ip_address
        datetime last_active
    }
    PROJECTS {
        int project_id PK
        varchar project_name
        text description
        int owner_id FK
        enum status
        date start_date
        date due_date
    }
    PROJECT_MEMBERS {
        int project_id PK,FK
        int user_id PK,FK
        datetime added_at
    }
    TASKS {
        int task_id PK
        int project_id FK
        varchar title
        text description
        int assigned_to FK
        int created_by FK
        enum priority
        enum status
        date due_date
        varchar attachment
    }
    NOTIFICATIONS {
        int notification_id PK
        int user_id FK
        varchar title
        varchar message
        tinyint is_read
    }
    ACTIVITY_LOGS {
        int log_id PK
        int user_id FK
        varchar action
        varchar details
        varchar ip_address
    }
```

> Paste the block above into [mermaid.live](https://mermaid.live) or view it directly on GitHub (native Mermaid rendering) to see the rendered diagram.

## 4. AJAX CRUD Request Flow (Tasks example)

```
[Tasks Page]
   │
   ├─ on load / search input / filter change ──▶ GET  /api/tasks_list.php   (search, filter, paginate)
   ├─ New Task submit ────────────────────────▶ POST /api/task_crud.php    action=create
   ├─ Edit icon click ─────────────────────────▶ GET  /api/task_crud.php    action=get
   ├─ Edit submit ─────────────────────────────▶ POST /api/task_crud.php    action=update
   ├─ Delete icon click ───────────────────────▶ POST /api/task_crud.php    action=delete
   └─ Export CSV click ────────────────────────▶ GET  /api/export_csv.php   (file download)

All POST requests carry a CSRF token (from <meta name="csrf-token">) and are
validated server-side with hash_equals() before any database write.
```
