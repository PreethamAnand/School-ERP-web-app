# Execution Runbook — School Attendance ERP

All commands below assume your terminal is in the **project root folder** (the directory containing `artisan`, `composer.json`, `package.json`, and `docker-compose.yml`).

If you cloned the repository, enter the folder first:

```sh
git clone https://github.com/PreethamAnand/School-ERP-web-app.git
cd School-ERP-web-app
```

---

## 1. Prerequisites

- **PHP 8.3+** with extensions: `pdo_mysql`, `mbstring`, `openssl`, `curl`, `intl`, `zip`, `fileinfo`
- **Composer 2**
- **Node.js 20+** and **npm**
- **MySQL 8.0+** (via **Docker** using `docker-compose.yml`, or a local MySQL 8 installation)

Verify tools from the project root:

```sh
php -v
composer -V
node -v
npm -v
```

---

## 2. Start MySQL 8

Choose **either** Docker Compose (recommended) **or** a local MySQL 8 server.

### Option A: Docker Compose (from project root)

```sh
docker compose up -d
```

This starts `mysql:8.0` on `127.0.0.1:3306` and runs `docker/mysql/init.sql` to create both `attendance_erp` and `attendance_erp_test`.

Wait until the container reports healthy:

```sh
docker compose ps
```

### Option B: Local MySQL 8 Server

Ensure MySQL 8 is running on `127.0.0.1:3306`, then create both databases:

```sh
mysql -h 127.0.0.1 -P 3306 -u root -e "CREATE DATABASE IF NOT EXISTS attendance_erp CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; CREATE DATABASE IF NOT EXISTS attendance_erp_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

*(If your local MySQL `root` user requires a password, add `-p` to the command above and set `DB_PASSWORD` in `.env` and `phpunit.xml` accordingly.)*

---

## 3. Install Dependencies & Configure Environment

Run from the project root:

**macOS / Linux / Git Bash:**
```sh
composer install
cp .env.example .env
php artisan key:generate
npm install
npm run build
```

**Windows PowerShell:**
```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
npm install
npm run build
```

Confirm `.env` matches your MySQL connection:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=attendance_erp
DB_USERNAME=root
DB_PASSWORD=
```

---

## 4. Migrate, Seed & Run the Application

Run from the project root:

```sh
php artisan migrate:fresh --seed
php artisan serve
```

Open **http://127.0.0.1:8000** in your browser (redirects to `/login`).

*(Optional)* If editing Blade views or Tailwind CSS locally, run Vite in a second terminal from the project root:

```sh
npm run dev
```

---

## 5. Run the Pest Test Suite (MySQL 8)

`phpunit.xml` forces all tests to run against MySQL (`attendance_erp_test`), not SQLite.

Run from the project root:

```sh
# Full test suite
php artisan test

# Or call Pest directly
php vendor/bin/pest
```

Run individual test files or the true two-process concurrency test:

```sh
php artisan test tests/Feature/AuthorizationAndScopingTest.php
php artisan test tests/Feature/CorrectionRequestWorkflowTest.php
php artisan test tests/Feature/DecisionIntegrityTest.php
php artisan test tests/Feature/ConcurrencyDecisionTest.php

# Filter specifically to the multi-process concurrency test
php artisan test --filter="simultaneous approve and reject"
```

---

## 6. Useful Maintenance & Teardown Commands

Run from the project root:

```sh
# Rebuild production Tailwind CSS & JS assets
npm run build

# Reset database and re-seed demo schools, students, attendance & requests
php artisan migrate:fresh --seed

# Format/check PHP code style with Laravel Pint
php vendor/bin/pint --format agent

# List all routes
php artisan route:list

# Clear cached config, routes, and compiled views
php artisan optimize:clear

# Stop Docker MySQL container (keeps database volume)
docker compose down

# Stop Docker MySQL container and remove database volume
docker compose down -v
```

---

## 7. Sample Login Accounts

All seeded accounts share the password: **`password`**

| School | Role | Name | Email | Assigned Classes / Scope |
|---|---|---|---|---|
| Oakridge Academy | Principal | Evelyn Harper | `principal.oakridge@school.test` | All Oakridge Academy requests |
| Oakridge Academy | Teacher | Marcus Vance | `teacher1.oakridge@school.test` | Grade 5 - Maple |
| Oakridge Academy | Teacher | Priya Nair | `teacher2.oakridge@school.test` | Grade 5 - Birch |
| Riverdale High | Principal | Arthur Pendelton | `principal.riverdale@school.test` | All Riverdale High requests |
| Riverdale High | Teacher | Sofia Morales | `teacher1.riverdale@school.test` | Grade 8 - Cedar |
| Riverdale High | Teacher | David Kim | `teacher2.riverdale@school.test` | Grade 8 - Pine |

The `/login` page also lists these accounts with one-click **Fill** buttons.
