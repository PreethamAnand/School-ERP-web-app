# School Attendance Correction Workflow (Shared School ERP)

A focused, server-rendered attendance correction workflow for a multi-school ERP built with Laravel 13, MySQL 8, Blade, Tailwind CSS v4 (Vite), and Pest.

Teachers review submitted attendance for their assigned classes and submit correction requests with a reason. Principals review pending requests within their own school, confirm approvals or rejections, and inspect an append-only audit trail.

---

## Setup Commands

### Prerequisites
- PHP 8.3+ (verified on PHP 8.4.28) with `pdo_mysql`, `mbstring`, `openssl`, `curl`, `intl`, `zip`, `fileinfo`
- Composer 2
- Node.js 20+ and npm
- MySQL 8.0+ (or Docker Desktop / Docker Engine for `docker-compose.yml`)

### 1. Start MySQL 8 (Docker Compose)
```sh
docker compose up -d
```
`docker-compose.yml` starts `mysql:8.0` on port `3306` and runs `docker/mysql/init.sql` to create both `attendance_erp` and `attendance_erp_test`.

If using a local MySQL 8 instance instead of Docker, create the databases manually:
```sql
CREATE DATABASE IF NOT EXISTS attendance_erp CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE IF NOT EXISTS attendance_erp_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### 2. Install Dependencies & Configure Environment
```sh
composer install
cp .env.example .env
php artisan key:generate
```
Ensure `.env` points to your MySQL 8 server:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=attendance_erp
DB_USERNAME=root
DB_PASSWORD=
```

### 3. Migrate, Seed, and Build Frontend Assets
```sh
php artisan migrate:fresh --seed
npm install
npm run build
```

### 4. Run the Application
```sh
php artisan serve
```
Visit `http://127.0.0.1:8000` (redirects to `/login`).

---

## Test Commands

`phpunit.xml` is configured with `force="true"` to run all tests against MySQL 8 (`attendance_erp_test`), never SQLite.

```sh
# Run the full Pest test suite against MySQL 8
php artisan test

# Or invoke Pest directly
./vendor/bin/pest

# Run only the true two-process concurrency test
php artisan test --filter="simultaneous approve and reject"
```

---

## Sample Accounts

All seeded accounts share the password: **`password`**

| School | Role | Name | Email | Assigned Classes / Scope |
|---|---|---|---|---|
| Oakridge Academy | Principal | Evelyn Harper | `principal.oakridge@school.test` | All Oakridge Academy requests |
| Oakridge Academy | Teacher | Marcus Vance | `teacher1.oakridge@school.test` | Grade 5 - Maple |
| Oakridge Academy | Teacher | Priya Nair | `teacher2.oakridge@school.test` | Grade 5 - Birch |
| Riverdale High | Principal | Arthur Pendelton | `principal.riverdale@school.test` | All Riverdale High requests |
| Riverdale High | Teacher | Sofia Morales | `teacher1.riverdale@school.test` | Grade 8 - Cedar |
| Riverdale High | Teacher | David Kim | `teacher2.riverdale@school.test` | Grade 8 - Pine |

The login page lists these accounts with one-click credential fill buttons for quick testing.

---

## Data Model

- `schools (id, name)`
- `users (id, school_id, name, email UNIQUE, password, role: teacher|principal)` — indexed on `(school_id, role)`
- `school_classes (id, school_id, name)` — unique `(school_id, name)`
- `class_teacher (id, school_class_id, user_id)` — unique `(school_class_id, user_id)`
- `students (id, school_id, school_class_id, name, roll_no)` — unique `(school_class_id, roll_no)`, indexed on `(school_id, school_class_id)`
- `attendance_entries (id, school_id, school_class_id, student_id, date, status: present|absent|late|excused, submitted_by, submitted_at)` — unique `(student_id, date)`, indexed on `(school_id, school_class_id, date)`
- `correction_requests (id, school_id, attendance_entry_id, requested_by, original_status, proposed_status, reason, state: pending|approved|rejected, pending_entry_id nullable UNIQUE, requested_at)`
  - `pending_entry_id` equals `attendance_entry_id` while `state = 'pending'` and is set to `NULL` when decided, allowing MySQL 8 to enforce at most one pending request per attendance entry while permitting new requests after a previous request is decided.
- `correction_decisions (id, correction_request_id UNIQUE, decided_by, decision: approved|rejected, note nullable, previous_status, resulting_status, decided_at)`
  - Append-only audit table. `CorrectionDecision` model events block `updating` and `deleting` with `LogicException`.

---

## Permission Checks & Server-Side Rules

All authorization is enforced server-side using Laravel Policies (`SchoolClassPolicy`, `CorrectionRequestPolicy`), Gates (`access-teacher-portal`, `access-principal-portal`), and `school_id`-scoped queries:

- **Cross-school isolation (`404`)**: Every controller resolves parameterized classes, attendance entries, and correction requests with `->where('school_id', $user->school_id)->findOrFail($id)`. Any record belonging to another school returns `404`.
- **Role and class assignment checks (`403`)**:
  - Principals accessing teacher routes or attempting to create a correction request receive `403`.
  - Teachers accessing principal routes or attempting to approve/reject receive `403`.
  - Teachers filtering or requesting corrections for an unassigned class in their own school receive `403`.
- **Untrusted input protection**: FormRequests (`StoreCorrectionRequestRequest`, `DecideCorrectionRequestRequest`) only accept `proposed_status`, `reason` (10–500 chars), and optional `note` (max 500 chars). `school_id`, `class_id`, `requested_by`, and `original_status` are always derived on the server from the authenticated user and locked database row.
- **Decision integrity (`App\Services\CorrectionDecisionService`)**:
  - Runs inside `DB::transaction(..., 3)` (retrying up to 3 times on deadlock).
  - Acquires row locks in consistent order: `correction_requests` (`lockForUpdate`) followed by `attendance_entries` (`lockForUpdate`).
  - If no longer pending, makes no changes and returns `"Already <state> by <name> at <time>"`.
  - If approving and live `attendance_entries.status !== correction_requests.original_status`, blocks approval with a clear stale message and leaves the request pending (the principal can still reject it).
  - Inserts into `correction_decisions`, updates `correction_requests.state`, clears `pending_entry_id` to `NULL`, and updates `attendance_entries.status` only on approval.
  - Any exception rolls back all writes atomically; `UNIQUE(correction_request_id)` serves as the final database safeguard.

---

## Key Trade-Offs

1. **`pending_entry_id` nullable `UNIQUE` column vs. partial index**: MySQL 8 does not support PostgreSQL-style partial unique indexes (`WHERE state = 'pending'`). Using a nullable `pending_entry_id` with a `UNIQUE` constraint exploits MySQL's rule that multiple `NULL`s are allowed while duplicate non-null IDs are rejected, giving database-guaranteed single-pending-request enforcement without triggers.
2. **Synchronous decision transaction vs. background jobs**: Decisions run synchronously inside an InnoDB transaction with pessimistic row locking (`FOR UPDATE`) so a principal gets immediate, exact conflict feedback (`Already approved by ...` or stale status) rather than eventual-consistency surprises.
3. **Server-rendered Blade + progressive enhancement vs. SPA**: Keeps auth, CSRF, authorization, and form validation simple and auditable. Confirmation dialogs use native `<dialog>` with `<a href="...">` fallbacks (`principal.requests.confirm`) so decisions still require explicit confirmation even if JavaScript fails to load.
4. **Separate `DatabaseTruncation` for the concurrency test**: Laravel's `RefreshDatabase` wraps each test in an uncommitted transaction, making rows invisible to separate OS processes. `ConcurrencyDecisionTest` uses `DatabaseTruncation` and cleans up its committed rows in `finally` so two real PHP processes contend on MySQL row locks.

---

## Why This Stack

- **Laravel 13**: Built-in Policies, FormRequests, `DB::transaction(..., $attempts)` deadlock retries, `lockForUpdate()`, session authentication, and Blade components keep the codebase concise without external admin or permission packages.
- **MySQL 8 (InnoDB)**: Provides row-level `SELECT ... FOR UPDATE` locking and strict foreign-key/unique constraints that can be genuinely tested under multi-process concurrency.
- **Blade + Tailwind CSS v4 (Vite)**: Minimal asset pipeline (`vite build`), zero runtime SPA state drift, and clean mobile-card / desktop-table responsive layouts.
- **Pest 4**: Expressive feature and concurrency tests running directly against the MySQL test database.

---

## Unfinished Items (Honest Scope Notes)

- **Daily attendance submission UI**: This app assumes daily attendance rows are already submitted (populated by the seeder/factories); there is no separate UI for teachers to mark initial daily attendance from scratch.
- **School / class / user administration UI**: Schools, classes, `class_teacher` assignments, and user accounts are managed via migrations/seeders rather than an admin CRUD interface.
- **Notifications & exports**: No email/webhook notifications when requests are created or decided, and no CSV/PDF export on the Decision History audit log.
- **Registration & password reset flows**: Uses simple session login/logout only; self-service signup and email password reset links are intentionally omitted for this internal ERP module.
