# VoltGrid — Smart Solar Micro-Grid & Load-Shedding Balancer

**An Industrial SCADA-inspired web simulator and real-time dispatch optimizer engineered for Pakistani solar micro-grids, Time-of-Use (TOU) tariff protection, and priority-tier load-shedding.**

---

## Problem Statement

Frequent utility grid outages (load-shedding) and steep evening Peak Time-of-Use (TOU) electricity tariffs (`18:00–22:00`, often exceeding **PKR 55–62/kWh**) leave homes, university labs, and small medical clinics struggling to keep critical equipment running without ruining battery banks through deep discharge.

**VoltGrid** solves this with a deterministic **C++17 optimization engine**, a hardened **PHP 8 (PDO) + MySQL** backend, an **Industrial SCADA HTML5 Canvas** control room, and a **hands-free Voice & Operations Assistant** that answers live questions and executes grid commands safely.

---

## Architecture Overview

```text
+-------------------------------------------------------------------------+
|                    Browser (Industrial SCADA HMI)                       |
|  HTML5 / CSS3 / jQuery / HiDPI Canvas / Web Speech API (Voice + TTS)    |
|  [index.php]  [report.php]  [canvas_grid.js]  [app.js]  [assistant.js]  |
+------------------------------+------------------------------------------+
                               |  Debounced jQuery AJAX (JSON + X-CSRF-Token)
                               v
+-------------------------------------------------------------------------+
|                   PHP 8 Secure API Layer (/api/*.php)                   |
|  security.php (CSRF hash_equals, strict JSON, clamping)                 |
|  db.php       (PDO utf8mb4, ERRMODE_EXCEPTION, EMULATE_PREPARES=false)  |
|  presets.php  | balance.php | logs.php | assistant.php | csrf.php       |
+---------------+--------------------------------+------------------------+
                |                                |
   proc_open()  | stdin / stdout JSON pipes      | PDO Prepared Statements
   (no shell!)  v                                v
+------------------------------+  +---------------------------------------+
|  C++17 Optimization Engine   |  |  MySQL / MariaDB (voltgrid schema)    |
|  engine/optimizer.cpp        |  |  - site_presets   (3 Pakistani sites) |
|  Solar -> Battery -> Grid    |  |  - appliances     (Tier 1 / 2 / 3)    |
|  (+ PHP 8 auto-fallback)     |  |  - tariff_rules   (Peak / Off-Peak)   |
+------------------------------+  |  - telemetry_logs (throttled audit)   |
                                  +---------------------------------------+
```

### Dispatch Merit Order (C++17 & PHP Fallback)
1. **Live Solar PV** (`solar_capacity_kw * 1000 * (1 - cloud_cover_pct / 100)`): free, zero carbon.
2. **Battery Bank (BESS)**: discharged **only** while `battery_soc_pct > reserve_floor_pct` to prevent deep-cycle degradation.
3. **Utility Grid (WAPDA/DISCO)**: allowed for all tiers Off-Peak; during **Peak TOU hours (18:00–22:00)**, **Tier 3 (Non-Essential)** loads are blocked from importing expensive Peak Grid power (`AUTO_SHED` with `"Peak tariff protection"`).
4. **Post-Dispatch Accounting**: surplus solar charges the battery first, then exports via net-metering; computes `backup_hours_left` (zero-division safe), `pkr_saved_per_hour`, `co2_saved_kg_per_hour` (`0.48 kg CO2/kWh` Pakistan grid mix), and `execution_time_ms`.

---

## Tech Stack

| Layer | Technologies |
| :--- | :--- |
| **Optimization Engine** | Standard **C++17** (zero external dependencies, custom recursive-descent JSON parser, `std::chrono` profiling) |
| **Backend & API** | **PHP 8** (PDO native prepared statements, `proc_open()` IPC pipes, session CSRF protection, optional cURL LLM enrichment) |
| **Database** | **MySQL 8.0+ / MariaDB 10.4+** (`utf8mb4`, InnoDB foreign keys, `CHECK` constraints) |
| **Frontend HMI** | **HTML5**, **CSS3** (Industrial SCADA tokens + `@media print` A4 report), **JavaScript (ES6+)**, **jQuery 3.7**, **HTML5 Canvas** (HiDPI `devicePixelRatio`) |
| **Voice Agent** | Native browser **Web Speech API** (`SpeechRecognition` / `webkitSpeechRecognition` + `speechSynthesis`) with graceful non-supported fallback |

---

## Security Practices

- **No Hardcoded Secrets (`.env` Hygiene):** All DB credentials and optional API keys live in `.env` (git-ignored), loaded by a zero-dependency parser ([config/env.php](config/env.php)). `.env.example` contains placeholders only.
- **SQL Injection Prevention:** Every query uses native PDO prepared statements (`PDO::ATTR_EMULATE_PREPARES => false`, `ERRMODE_EXCEPTION`). Raw SQL errors are logged to `voltgrid_error.log` and never exposed to API clients.
- **CSRF Protection:** All state-changing `POST` endpoints (`balance.php`, `logs.php`, `assistant.php`) require a 256-bit session-bound token verified in constant time via `hash_equals()`. Sessions use `httponly`, `samesite=Lax`, and `use_strict_mode`.
- **Command Injection Immunity:** `api/balance.php` invokes the compiled C++17 binary strictly via `proc_open([$binaryPath], ..., ['bypass_shell' => true])` with JSON over `stdin`/`stdout` pipes — **never** `shell_exec()` or concatenated user strings.
- **Server-Side AI Key Isolation:** Optional `LLM_API_KEY` calls execute purely via server-side PHP cURL and never reach frontend JavaScript.
- **Strict Response & Input Hardening:** All API responses emit `Content-Type: application/json`, `X-Content-Type-Options: nosniff`, and `X-Frame-Options: SAMEORIGIN`, and every input parameter is clamped to physical bounds before processing.

---

## Repository Structure

```text
voltgrid/
├── index.php                  # Industrial SCADA main control room dashboard
├── report.php                 # Printable Efficiency & CO2 Audit Report (@media print)
├── README.md                  # Architecture, security, setup & demo guide
├── .gitignore                 # Ignores .env, logs, compiled binaries, IDE folders
├── .env.example               # Safe environment configuration template
├── config/
│   └── env.php                # Zero-dependency .env parser with local defaults
├── api/
│   ├── csrf.php               # GET: issues session CSRF token for AJAX
│   ├── db.php                 # Singleton & non-fatal PDO MySQL connectors
│   ├── security.php           # CSRF hash_equals, strict JSON headers, clamping
│   ├── presets.php            # GET: site presets, appliances & TOU tariffs
│   ├── balance.php            # POST: proc_open() C++17 solver + PHP fallback + logs
│   ├── logs.php               # GET/POST: latest 25 events, aggregates & clear logs
│   └── assistant.php          # POST: Voice/Chat advisor + UI action commands
├── engine/
│   └── optimizer.cpp          # Zero-dependency C++17 micro-grid optimizer
├── assets/
│   ├── css/style.css          # Industrial SCADA theme, drawer & A4 print CSS
│   └── js/
│       ├── canvas_grid.js     # HiDPI animated HTML5 Canvas power-flow schematic
│       ├── app.js             # Debounced jQuery SCADA controller & KPI updater
│       └── assistant.js       # Dockable Voice Agent & Chatbot drawer
└── sql/
    └── schema.sql             # 4 normalized tables + 3 Pakistani site presets
```

---

## Step-by-Step Local Setup

### 1. Copy the Folder into XAMPP (or any PHP 8 server)
Place `voltgrid/` inside `C:\xampp\htdocs\voltgrid` (or serve directly with `php -S 127.0.0.1:8000`).

### 2. Configure `.env`
```bash
cp .env.example .env
```
Default values match fresh XAMPP MySQL (`DB_HOST=127.0.0.1`, `DB_NAME=voltgrid`, `DB_USER=root`, `DB_PASS=`).
*(Optional: add `LLM_API_KEY=...` to enrich assistant wording via Gemini; leave blank to run 100% offline.)*

### 3. Import Database Schema & Pakistani Seed Data
Start **Apache** and **MySQL** in XAMPP, then import `sql/schema.sql` using phpMyAdmin or the CLI:
```bash
mysql -u root -p < sql/schema.sql
```
This creates `site_presets`, `appliances`, `tariff_rules`, and `telemetry_logs` seeded with:
1. **Residential Solar Home** (5 kW PV / 5.12 kWh BESS — Domestic TOU `A-1b-TOU`)
2. **University Computer Lab** (15 kW PV / 20.48 kWh BESS — Institutional TOU `A-2b-TOU`)
3. **Small Medical Clinic** (10 kW PV / 15.36 kWh BESS — Commercial Health TOU `A-2b-TOU`)

### 4. Compile the C++17 Optimizer (Optional — Automatic PHP Fallback Included)
- **Windows (MinGW-w64 / MSYS2 / WinLibs):**
  ```powershell
  g++ -O2 -std=c++17 engine/optimizer.cpp -o engine/optimizer.exe
  ```
- **Windows (MSVC Developer Command Prompt):**
  ```powershell
  cl /O2 /std:c++17 /EHsc engine\optimizer.cpp /Fe:engine\optimizer.exe
  ```
- **Linux / macOS:**
  ```bash
  g++ -O2 -std=c++17 engine/optimizer.cpp -o engine/optimizer
  ```
*If the binary is not yet compiled, VoltGrid automatically switches to its identical PHP 8 fallback solver and displays `ENGINE: PHP FALLBACK` in the top control bar — once compiled, it flips to `ENGINE: C++ (0.xx ms)`.*

### 5. Launch
Open **http://localhost/voltgrid/index.php** in Chrome or Edge (recommended for full Web Speech API voice support).

---

## Deploy on Render (Docker)

VoltGrid ships with a production `Dockerfile` (`php:8.2-apache` + native Linux C++17 `engine/optimizer`), `docker-entrypoint.sh` (dynamic `PORT` binding), `/api/health.php`, and a `render.yaml` Blueprint.

### 1. Provision a Free Cloud MySQL Database
Create a free MySQL-compatible database on **Aiven**, **TiDB Cloud**, or **Railway**, and note its **Host**, **Port** (e.g., `4000` on TiDB Cloud or your custom Aiven port), **Database Name**, **Username**, and **Password**.

Import the schema and Pakistani seed data into your cloud database:
```bash
mysql -h <DB_HOST> -P <DB_PORT> -u <DB_USER> -p --ssl-mode=REQUIRED <DB_NAME> < sql/schema.sql
```
*(If your provider creates a named database like `defaultdb` or `test`, remove/adjust the `CREATE DATABASE` / `USE voltgrid;` lines at the top of `sql/schema.sql` before importing, or import via your provider's SQL console.)*

### 2. Deploy from GitHub on Render
1. Push this repository to GitHub (`.env` and local binaries are automatically excluded by `.gitignore` and `.dockerignore`).
2. In the **Render Dashboard**, choose **New → Blueprint** (to use `render.yaml` automatically) or **New → Web Service** (select **Docker** runtime and **Free** plan, with Health Check Path `/api/health.php`).
3. Set the following **Environment Variables** in Render:

| Variable | Example / Value | Notes |
| :--- | :--- | :--- |
| `DB_HOST` | `mysql-xxx.aivencloud.com` | Cloud MySQL host |
| `DB_PORT` | `3306` / `4000` / custom | Cloud MySQL port |
| `DB_NAME` | `voltgrid` | Target database name |
| `DB_USER` | `avnadmin` | Database username |
| `DB_PASS` | `••••••••` | Database password |
| `DB_SSL` | `true` | Enables PDO TLS via `/etc/ssl/certs/ca-certificates.crt` |
| `APP_ENV` | `production` | Production runtime flag |
| `LLM_API_KEY` | *(optional)* | Leave blank to use the built-in offline assistant |

### 3. Verify Deployment
Once Render finishes building and starting the container, visit:
- **`https://<your-service>.onrender.com/api/health.php`** — should return `{"status":"ok","engine":"cpp_native","db":"connected"}`.
- **`https://<your-service>.onrender.com/index.php`** — opens the live VoltGrid SCADA control room.

---

## 3-Minute Demo Walkthrough

1. **0:00 – 0:40 | Site Presets & Live Power-Flow Schematic**
   - Switch between **Residential Solar Home**, **University Computer Lab**, and **Small Medical Clinic** in the top bar.
   - Drag the **Cloud Cover (%)** slider and watch the HTML5 Canvas solar conduit pulse velocity, kW KPIs, and **ENGINE: C++ (`0.xx ms`)** pill update live via debounced AJAX.
2. **0:40 – 1:25 | Peak Tariff Protection & Load-Shedding**
   - Click **Peak Tariff** (or toggle `NEPRA TOU Tariff` to **PEAK 18–22h**).
   - Point out how **Tier 3** loads (e.g., 1.5-Ton AC) automatically switch to `AUTO-SHED` with the tooltip `"Peak tariff protection"` while **Tier 1** critical loads stay green and protected.
3. **1:25 – 2:10 | Voice Agent & Action Commands**
   - Open the bottom-right **VOLTGRID ASSISTANT** drawer.
   - Tap **"Can I turn on the AC right now?"** (or use the mic button to speak).
   - Tap **"Simulate a grid outage"** — the assistant returns a structured `TRIGGER_OUTAGE` action, opens the Utility Grid feeder breaker automatically, turns the grid conduit Crimson on the Canvas, and logs the outage to MySQL.
   - Follow up with **"How long will my battery last?"** and **"Why were appliances turned off?"**.
4. **2:10 – 3:00 | Telemetry Audit & Printable PDF Report**
   - Scroll to the **Outage & Auto-Shedding Telemetry Audit Log** showing live outages survived and cumulative PKR/CO2 savings.
   - Click **Audit Report** in the top bar (`report.php`) and hit **Print / Save PDF** to showcase the clean black-on-white A4 engineering sign-off sheet.

---

## License

Academic semester project — free to study, extend, and adapt for coursework and portfolio demos.
