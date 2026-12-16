# Execution Runbook — School Attendance ERP

Complete commands to set up, run, seed, test, and troubleshoot the project.

---

## 1. Quick Start on This Windows Machine (Already Configured)

Open **PowerShell** and move into the project directory:

```powershell
cd C:\Users\preet\Downloads\new_project
```

If `php` is not recognized in your current PowerShell session, either open a new terminal or add PHP 8.4 for this session:

```powershell
$env:PATH = "C:\Users\preet\AppData\Local\Microsoft\WinGet\Packages\PHP.PHP.8.4_Microsoft.Winget.Source_8wekyb3d8bbwe;$env:PATH"
```

### Start MySQL 8 (if not already running on port 3306)

Run this in a separate PowerShell window and keep it open:

```powershell
& "C:\Users\preet\tools\mysql-8.0.46-winx64\bin\mysqld.exe" `
  --basedir="C:\Users\preet\tools\mysql-8.0.46-winx64" `
  --datadir="C:\Users\preet\tools\mysql8-data" `
  --port=3306 --bind-address=127.0.0.1 --console
```

### Start the Laravel Application

In your main PowerShell window:

```powershell
cd C:\Users\preet\Downloads\new_project
php artisan serve
```

Open **http://127.0.0.1:8000** in your browser.

*(Optional) If you want Vite live-reload while editing Blade/CSS/JS, run `npm run dev` in a third terminal alongside `php artisan serve`.*

---

## 2. Fresh Setup on Any Machine (Docker Compose + Local PHP)

### Prerequisites
- PHP 8.3+ (`pdo_mysql`, `mbstring`, `openssl`, `curl`, `intl`, `zip`, `fileinfo`)
- Composer 2
- Node.js 20+ and npm
- Docker (or local MySQL 8.0+)

### Step 1: Clone & Enter Directory
```sh
git clone https://github.com/PreethamAnand/School-ERP-web-app.git
cd School-ERP-web-app
```

### Step 2: Start MySQL 8 via Docker Compose
```sh
docker compose up -d
```
This starts `mysql:8.0` on `127.0.0.1:3306` and runs `docker/mysql/init.sql` to create both `attendance_erp` and `attendance_erp_test`.

*(If using a local MySQL 8 server instead of Docker, create the databases manually:)*
```sql
CREATE DATABASE IF NOT EXISTS attendance_erp CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE IF NOT EXISTS attendance_erp_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### Step 3: Install Dependencies & Configure Environment
```sh
composer install
cp .env.example .env
php artisan key:generate
npm install
npm run build
```

Verify `.env` database settings match your MySQL instance:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=attendance_erp
DB_USERNAME=root
DB_PASSWORD=
```

### Step 4: Migrate & Seed Database
```sh
php artisan migrate:fresh --seed
```

### Step 5: Start Server
```sh
php artisan serve
```
Visit **http://127.0.0.1:8000** (redirects to `/login`).

---

## 3. Running Tests (MySQL 8)

All tests use the `attendance_erp_test` MySQL database (enforced in `phpunit.xml` with `force="true"`).

```powershell
# Run the full Pest test suite
php artisan test

# Run Pest directly
./vendor/bin/pest

# Run a specific test file
php artisan test tests/Feature/AuthorizationAndScopingTest.php
php artisan test tests/Feature/CorrectionRequestWorkflowTest.php
php artisan test tests/Feature/DecisionIntegrityTest.php
php artisan test tests/Feature/ConcurrencyDecisionTest.php

# Run only the true two-process concurrency test
php artisan test --filter="simultaneous approve and reject"
```

---

## 4. Common Maintenance & Verification Commands

```powershell
# Rebuild Tailwind CSS and JS production bundle
npm run build

# Watch frontend files during development
npm run dev

# Reset database and re-seed sample schools/users/attendance/requests
php artisan migrate:fresh --seed

# Format PHP files with Laravel Pint
./vendor/bin/pint --format agent

# Inspect registered routes
php artisan route:list

# Clear compiled caches if config/routes/views change
php artisan optimize:clear
```

### Stopping Portable MySQL 8 (Windows)
Press `Ctrl + C` in the `mysqld.exe` PowerShell window, or shut it down cleanly with:

```powershell
& "C:\Users\preet\tools\mysql-8.0.46-winx64\bin\mysqladmin.exe" -h 127.0.0.1 -P 3306 -u root shutdown
```

*(For Docker setups: `docker compose down` — add `-v` only if you want to wipe the database volume.)*

---

## 5. Sample Login Credentials

All accounts use the password: **`password`**

| School | Role | Name | Email | Assigned Classes / Scope |
|---|---|---|---|---|
| Oakridge Academy | Principal | Evelyn Harper | `principal.oakridge@school.test` | All Oakridge Academy requests |
| Oakridge Academy | Teacher | Marcus Vance | `teacher1.oakridge@school.test` | Grade 5 - Maple |
| Oakridge Academy | Teacher | Priya Nair | `teacher2.oakridge@school.test` | Grade 5 - Birch |
| Riverdale High | Principal | Arthur Pendelton | `principal.riverdale@school.test` | All Riverdale High requests |
| Riverdale High | Teacher | Sofia Morales | `teacher1.riverdale@school.test` | Grade 8 - Cedar |
| Riverdale High | Teacher | David Kim | `teacher2.riverdale@school.test` | Grade 8 - Pine |

The `/login` page also provides one-click **Fill** buttons for every sample account.
