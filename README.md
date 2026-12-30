# VoltGrid — Smart Solar & Load-Shedding Balancer

> **Semester Project — Web Technology (Department of Computer Science)**  
> **NASTP Institute of Information Technology**  
> **Live Application:** [voltgrid-production-6b6b1b6b.up.railway.app](https://voltgrid-production-6b6b1b6b.up.railway.app/index.php)  
> **Repository:** [github.com/KhuzaimaZulfiqar/VoltGrid](https://github.com/KhuzaimaZulfiqar/VoltGrid)

**VoltGrid** is a complete, database-driven web application designed to solve real-world solar energy management, Time-of-Use (TOU) electricity tariff optimization, and priority-based load-shedding for Pakistani homes, university computer labs, and medical clinics.

---

## 1. Problem Statement & Real-World Use Case

Frequent utility grid outages (load-shedding) and high evening Peak Time-of-Use (TOU) electricity tariffs (`18:00–22:00`, often exceeding **PKR 55.5/kWh** on IESCO/LESCO/K-Electric) force homeowners and institutions to manually switch off heavy appliances or risk deep-discharging expensive battery banks.

**VoltGrid** automates this with:
- **Priority-Tier Load Management:** Classifies appliances into **Tier 1 (Must Stay On / Critical)**, **Tier 2 (Important)**, and **Tier 3 (Can Pause / Deferrable)**.
- **Deterministic Merit-Order Dispatch:** Routes power strictly in order of **Free Solar PV → Home Battery (respecting a 20% reserve floor) → Utility Grid**, automatically pausing Tier 3 loads during Peak TOU hours or grid outages.
- **3 Pre-Configured Pakistani Sites:** Ready-to-use presets for a **Residential Solar Home** (5 kW PV / 5.12 kWh Battery), **University Computer Lab** (15 kW PV / 20.48 kWh Battery), and **Small Medical Clinic** (10 kW PV / 15.36 kWh Battery).
- **Hands-Free Voice & Chat Assistant:** Uses the browser's Web Speech API so users can ask questions or trigger outage simulations by voice.

---

## 2. Technology Stack

| Layer | Technologies Used |
| :--- | :--- |
| **Front-End (Presentation)** | **HTML5**, **CSS3** (Responsive Desktop & Mobile layout, Light/Dark themes, `@media print` A4 report, fluid 60fps ambient canvas), **JavaScript (ES6+)**, **jQuery 3.7.1**, **HTML5 Canvas** (HiDPI power-flow schematic), **Web Speech API** |
| **Back-End (Business Logic)** | **PHP 8** RESTful JSON API (`/api/*.php`), **Native C++17** optimization engine (`engine/optimizer.cpp`, `< 1 ms` solve time) with automatic PHP 8 fallback |
| **Database (Data Access)** | **MySQL 8.0+ / MariaDB 10.4+ / TiDB Cloud** via **PHP PDO** (`utf8mb4`, InnoDB, foreign keys, `UNIQUE` and `CHECK` constraints) |
| **Deployment** | **Docker** (`php:8.2-apache` + compiled Linux C++17 binary), **Railway**, **Render**, and **Vercel** (`vercel.json` + `api/router.php`) |

---

## 3. System Architecture (Layered Design)

VoltGrid follows a clean **4-layer architecture** separating the User Interface, API/Business Logic, Optimization Engine, and Data Access:

```text
+-----------------------------------------------------------------------------+
|  1. PRESENTATION LAYER (Responsive Desktop & Mobile UI)                     |
|  HTML5 / CSS3 / JavaScript / jQuery 3.7 / HTML5 Canvas / Web Speech API     |
|  Pages: index.php, appliances.php, schedules.php, simulator.php,            |
|         analytics.php, settings.php, login.php, report.php                  |
|  Shared Layout: includes/layout.php | Assets: assets/css/, assets/js/       |
+------------------------------------+----------------------------------------+
                                     |  AJAX (JSON + X-CSRF-Token)
                                     v
+-----------------------------------------------------------------------------+
|  2. APPLICATION & API LAYER (/api/*.php)                                    |
|  auth.php (Register/Login/RBAC) | appliances.php (CRUD)                     |
|  schedules.php (CRUD)           | settings.php (Site & Tariff CRUD)         |
|  balance.php (Dispatch Solver)  | logs.php (Telemetry Read/Clear)           |
|  presets.php (Site Loader)      | assistant.php (Voice/Chat Advisor)        |
|  security.php (CSRF, Validation, Escaping) | csrf.php | health.php          |
+-----------------+---------------------------------------+-------------------+
                  | proc_open() (stdin/stdout JSON)       | PDO Prepared Stmts
                  v                                       v
+---------------------------------------+  +----------------------------------+
|  3. C++17 OPTIMIZATION ENGINE         |  |  4. DATA ACCESS LAYER            |
|  engine/optimizer.cpp                 |  |  api/db.php + MySQL / TiDB Cloud |
|  Solar -> Battery -> Grid (0.57 ms)   |  |  6 Normalized Tables (InnoDB)    |
|  + Automatic PHP 8 Fallback           |  |  sql/schema.sql                  |
+---------------------------------------+  +----------------------------------+
```

---

## 4. Key Features & Requirements Coverage

### Authentication & Role-Based Access Control (RBAC)
- **User Registration & Login (`login.php`, `api/auth.php`):** Supports account creation, sign-in, sign-out, and persistent session management.
- **Roles:** Supports `owner` (full site configuration, appliance & rule management) and `demo` / Guest Mode (safe read/simulation access).
- **Password Security:** Passwords are hashed using PHP's `password_hash($password, PASSWORD_DEFAULT)` and verified via `password_verify()`.

### Complete CRUD Operations
- **Appliances (`appliances.php` / `api/appliances.php`):** Create new appliances, Read/filter by room or priority tier, Update wattage/tier/toggle state, and Delete appliances.
- **Smart Automation Rules (`schedules.php` / `api/schedules.php`):** Create, Read, Update/toggle, and Delete peak-pause, battery-reserve, solar-alert, and custom schedule rules.
- **Site Hardware & Tariffs (`settings.php` / `api/settings.php`):** Read and Update solar capacity, battery size, reserve floor, and Peak/Off-Peak PKR tariff rates.
- **Telemetry & Audit Logs (`analytics.php`, `report.php` / `api/logs.php`):** Automatically Create outage/shedding records, Read historical charts and printable A4 reports, and Delete/clear logs.

### Responsive Design, Validation & Error Handling
- **Desktop & Mobile Responsive:** Collapsible mobile navigation bar and responsive CSS Grid layouts with Light Mode and Dark Mode toggle.
- **Client-Side & Server-Side Validation:** Form inputs are validated in JavaScript for instant feedback and strictly re-validated and bounded in PHP (`api/security.php`).
- **Graceful Error Handling:** If the database is unreachable, VoltGrid safely falls back to **Offline Demo Mode** with a clear notice banner instead of crashing or leaking stack traces.

---

## 5. Database Design (`sql/schema.sql`)

The relational schema consists of **6 normalized InnoDB tables** (`utf8mb4_unicode_ci`) with foreign keys, indexes, `UNIQUE` keys, and `CHECK` constraints:

| Table | Purpose | Key Columns & Constraints |
| :--- | :--- | :--- |
| `site_presets` | Hardware specs for each site (solar, inverter, battery, grid limit) | `id` (PK), `slug` (UNIQUE), `CHECK` on SoC & reserve bounds |
| `users` | Registered accounts and role-based access | `id` (PK), `email` (UNIQUE), `password_hash`, `role` (`owner`/`demo`), `active_preset_id` (FK) |
| `appliances` | Site appliances with room, wattage, and priority tier | `id` (PK), `preset_id` (FK → `site_presets`), `CHECK` on `priority_tier IN (1,2,3)` & `wattage_w > 0` |
| `tariff_rules` | Pakistani DISCO Peak & Off-Peak TOU rates in PKR/kWh | `id` (PK), `preset_id` (FK), `UNIQUE (preset_id, period_type, effective_season)` |
| `automation_rules` | User-defined peak-pause, battery-reserve, and schedule rules | `id` (PK), `preset_id` (FK), `rule_type`, `threshold_value`, `is_enabled` |
| `telemetry_logs` | Historical outage, auto-shedding, and savings audit records | `id` (PK), `preset_id` (FK), `shed_appliances_json`, `engine_source`, `hourly_savings_pkr` |

---

## 6. Security Measures

- **Password Hashing:** All user passwords are stored using `password_hash(PASSWORD_DEFAULT)` (bcrypt/Argon2) — never plain text.
- **SQL Injection Protection:** 100% of database queries use native **PDO prepared statements** (`PDO::ATTR_EMULATE_PREPARES => false`, `PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION`).
- **Cross-Site Scripting (XSS) Protection:** All dynamic HTML output is escaped with `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`.
- **CSRF Protection:** State-changing `POST` API requests require a 256-bit session-bound `X-CSRF-Token` verified in constant time using `hash_equals()`.
- **Command Injection Immunity:** The C++17 binary is invoked via `proc_open([$binaryPath], ..., ['bypass_shell' => true])` with JSON piped over `stdin`/`stdout` — never `shell_exec()`.
- **HTTP Security Headers & Secret Hygiene:** Sets `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, and `Referrer-Policy: strict-origin-when-cross-origin`. Credentials are kept in `.env` (excluded via `.gitignore`).

---

## 7. Repository Structure

```text
voltgrid/
├── index.php                  # Home Overview & Live Energy Flow dashboard
├── appliances.php             # My Appliances (Full CRUD + Priority Tiers)
├── schedules.php              # Smart Rules & Automation Schedules (Full CRUD)
├── simulator.php              # Interactive Outage & Cloud-Cover Simulator
├── analytics.php              # Bills, Savings & Telemetry Analytics
├── settings.php               # Site Hardware, Battery Reserve & Tariff Settings
├── login.php                  # User Registration & Login (RBAC)
├── report.php                 # Printable A4 Efficiency & CO2 Audit Report
├── includes/
│   └── layout.php             # Shared responsive sidebar, theme toggle & header
├── api/
│   ├── auth.php               # Registration, login, logout & session checks
│   ├── appliances.php         # Appliance CRUD endpoints
│   ├── schedules.php          # Automation rules CRUD endpoints
│   ├── settings.php           # Site preset & tariff update endpoints
│   ├── balance.php            # C++17 optimizer bridge + PHP fallback solver
│   ├── presets.php            # Site presets & tariff loader
│   ├── logs.php               # Telemetry history read/clear endpoints
│   ├── assistant.php          # Voice/chat advisor & action dispatcher
│   ├── csrf.php               # CSRF token generator
│   ├── db.php                 # PDO MySQL/TiDB connection manager
│   ├── security.php           # CSRF, input validation & JSON response helpers
│   ├── health.php             # Deployment health check endpoint
│   └── router.php             # Single-function PHP router for Vercel
├── engine/
│   └── optimizer.cpp          # Zero-dependency C++17 micro-grid solver
├── assets/
│   ├── css/style.css          # Responsive Light/Dark UI & frosted-glass styling
│   └── js/
│       ├── bg_motion.js       # 60fps fluid ambient energy ribbon background
│       ├── canvas_grid.js     # HiDPI animated power-flow schematic
│       ├── app.js             # Debounced AJAX controller & live KPI updater
│       └── assistant.js       # Dockable Voice & Chat Assistant
├── sql/
│   └── schema.sql             # 6 normalized tables + 3 Pakistani site presets
├── config/
│   └── env.php                # Zero-dependency .env loader
├── Dockerfile                 # Production PHP 8.2 + Apache + C++17 container
├── docker-entrypoint.sh       # Dynamic PORT configuration for cloud hosting
├── render.yaml                # Render Blueprint configuration
├── vercel.json                # Vercel PHP & static assets configuration
└── .env.example               # Safe environment variable template
```

---

## 8. Setup & Installation Instructions

### Local Setup (XAMPP / WAMP / PHP 8)
1. **Clone or copy** the repository into your web server root (e.g., `C:\xampp\htdocs\voltgrid`).
2. **Create `.env`** from the template:
   ```bash
   cp .env.example .env
   ```
   Default XAMPP settings (`DB_HOST=127.0.0.1`, `DB_NAME=voltgrid`, `DB_USER=root`, `DB_PASS=`) work out of the box.
3. **Import the database:** Start **Apache** and **MySQL** in XAMPP, then import `sql/schema.sql` via **phpMyAdmin** or CLI:
   ```bash
   mysql -u root -p < sql/schema.sql
   ```
4. **(Optional) Compile the C++17 Engine:**
   ```bash
   g++ -O2 -std=c++17 engine/optimizer.cpp -o engine/optimizer.exe   # Windows (MinGW)
   g++ -O2 -std=c++17 engine/optimizer.cpp -o engine/optimizer       # Linux / macOS
   ```
   *If not compiled, VoltGrid automatically uses its identical built-in PHP 8 fallback solver.*
5. **Run:** Open `http://localhost/voltgrid/index.php` in Chrome or Edge.

### Cloud Deployment (Railway / Render + TiDB Cloud)
1. Provision a MySQL-compatible cloud database (e.g., **TiDB Cloud** or **Aiven**) and import `sql/schema.sql`.
2. Connect this GitHub repository to **Railway** or **Render** (Docker runtime using `Dockerfile`).
3. Configure environment variables: `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`, `DB_SSL=true`, `APP_ENV=production`.
4. Verify deployment at `/api/health.php` and `/index.php`.

---

## 9. License

Academic semester project developed for **Web Technology — Department of Computer Science, NASTP Institute of Information Technology**.