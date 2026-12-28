<div align="center">

<img src="docs/assets/logo.png" alt="Native PHP MySQL Docker Starter logo" width="128" height="128" />

# Native PHP + MySQL Docker Starter

**Framework-free PHP 8.6 + MySQL 26.10 Docker Compose starter with Nginx, phpMyAdmin, and pre-provisioned Prometheus & Grafana monitoring.**

_Public starter template — free to reuse via **Use this template**; not accepting unsolicited pull requests or feature requests._

[![Validate Stack](https://github.com/JeriStack/native-php-mysql-docker-starter/actions/workflows/ci.yml/badge.svg)](https://github.com/JeriStack/native-php-mysql-docker-starter/actions/workflows/ci.yml)
[![License: MIT-0](https://img.shields.io/badge/License-MIT--0-blue.svg)](LICENSE)
[![PHP 8.6](https://img.shields.io/badge/PHP-8.6--FPM-777BB4?logo=php&logoColor=white)](Dockerfile)
[![MySQL 26.10](https://img.shields.io/badge/MySQL-26.10-4479A1?logo=mysql&logoColor=white)](docker-compose.yml)
[![Nginx 1.31](https://img.shields.io/badge/Nginx-1.31-009639?logo=nginx&logoColor=white)](docker/nginx/default.conf)
[![Docker Compose](https://img.shields.io/badge/Docker-Compose-2496ED?logo=docker&logoColor=white)](docker-compose.yml)

[Quick Start](#quick-start) · [Use This Template](#using-this-template-for-a-new-project) · [Architecture](#architecture) · [Services](#services--default-ports) · [Project Structure](#project-structure) · [Troubleshooting](#troubleshooting) · [Security](#security)

</div>

---

> [!IMPORTANT]
> **Local development baseline.** All published ports bind strictly to `127.0.0.1`, and MySQL stays private on the Docker network. Replace every placeholder password in `.env`, never commit `.env`, and review [SECURITY.md](SECURITY.md) before adapting this stack for production.

## Why This Starter

- **Zero host runtime setup** — Run native PHP 8.6, Nginx 1.31, MySQL 26.10, and phpMyAdmin out of the box across Windows (WSL 2), macOS, and Linux, with an opt-in Prometheus + Grafana `monitoring` profile.
- **Opt-in observability** — Pre-wired `mysqld-exporter`, `nginx-prometheus-exporter`, and `php-fpm_exporter` feeding a provisioned Grafana **Native PHP Stack Overview** dashboard when started with `--profile monitoring`.
- **Hardened local defaults** — Isolated `php/public/` webroot with private `php/config/database.php`, `/health.php` JSON health endpoint, internal-only `/stub_status` (`nginx:8081`), `PDO::ATTR_EMULATE_PREPARES => false`, hardened session cookies, `no-new-privileges`, log rotation, and real FastCGI `/ping` healthchecks.
- **Fast edit loop** — Source code is bind-mounted with OPcache timestamp validation enabled (`revalidate_freq = 0`), so PHP edits apply immediately without rebuilding.
- **CI-verified template** — Includes GitHub Actions validation for Compose configs (default + `monitoring`), `shellcheck`, JSON dashboards, recursive PHP lint, and a live stack smoke test.

---

## Architecture

```mermaid
flowchart LR
  subgraph Host["Host (127.0.0.1 only)"]
    App["App :8080"]
    PMA["phpMyAdmin :8081"]
    PromUI["Prometheus :9090"]
    GrafUI["Grafana :3001"]
  end

  subgraph Stack["Docker Private Network (stack)"]
    Nginx["Nginx 1.31\n:80 app | :8081 /stub_status"]
    PHP["PHP 8.6-FPM\n:9000 FastCGI /status /ping"]
    MySQL[("MySQL 26.10\n:3306 internal")]
    PMASvc["phpMyAdmin 5.2"]
    NginxExp["nginx-exporter :9113"]
    PHPExp["php-fpm-exporter :9253"]
    MySQLExp["mysql-exporter :9104"]
    Prom["Prometheus"]
    Graf["Grafana"]
  end

  App --> Nginx
  Nginx --> PHP
  PHP --> MySQL
  PMA --> PMASvc --> MySQL

  NginxExp --> Nginx
  PHPExp --> PHP
  MySQLExp --> MySQL

  PromUI --> Prom
  Prom --> NginxExp
  Prom --> PHPExp
  Prom --> MySQLExp
  GrafUI --> Graf --> Prom
```

---

## Quick Start

### Prerequisites

- **Docker Engine + Docker Compose v2** (on Windows 11/macOS: [Docker Desktop](https://docs.docker.com/desktop/); on Windows, use the WSL 2 backend).

### 1. Create your repository from this template

Click **Use this template → Create a new repository** on GitHub and clone your new repository, or create it directly with the GitHub CLI:

```bash
gh repo create my-php-app --template JeriStack/native-php-mysql-docker-starter --private --clone
cd my-php-app
```

*(If you only want to evaluate the starter locally without creating a new repo, you can clone `https://github.com/JeriStack/native-php-mysql-docker-starter.git` directly.)*

### 2. Create `.env`

**PowerShell (Windows):**

```powershell
Copy-Item .env.example .env
```

**Bash / Zsh (macOS, Linux, WSL):**

```bash
cp .env.example .env
```

Open `.env` and replace the example passwords with your own local values. You can also customize `TZ` (defaults to `UTC`), `COMPOSE_PROJECT_NAME`, `COMPOSE_PROFILES`, and host ports (`APP_PORT`, `PMA_PORT`, `PROMETHEUS_PORT`, `GRAFANA_PORT`).

### 3. Validate and start the stack

**Core stack (PHP, Nginx, MySQL, phpMyAdmin):**

```bash
docker compose config --quiet
docker compose up -d --build --wait
docker compose ps
```

**With Prometheus & Grafana monitoring (opt-in `monitoring` profile):**

```bash
docker compose --profile monitoring up -d --build --wait
```

*(To enable monitoring automatically on every `docker compose up`, uncomment `COMPOSE_PROFILES=monitoring` in `.env`.)*

Open **http://localhost:8080** (you should see `MySQL connection: Connected`) or check **http://localhost:8080/health.php** (`{"status":"ok","database":"connected"}`).

---

## Using This Template for a New Project

1. **Create your repository from this template**
   Click **Use this template → Create a new repository** on GitHub (or run `gh repo create`), then clone your new repository locally.
2. **Configure `.env` (automatic project isolation)**
   - `docker-compose.yml` intentionally omits a hardcoded `name:`, so Docker Compose automatically isolates your containers, bridge network, and `mysql_data` volume using your repository's directory name (you can optionally set `COMPOSE_PROJECT_NAME` in `.env`).
   - Copy `.env.example` to `.env` and set your project's `MYSQL_DATABASE`, `MYSQL_USER`, passwords, `TZ`, and unique host ports (`APP_PORT`, `PMA_PORT`, `PROMETHEUS_PORT`, `GRAFANA_PORT`) if running multiple stacks side by side.
3. **Post-template cleanup**
   - Replace this `README.md` with your project's documentation and delete `docs/assets/logo.png` (and the empty `docs/` folder if unused).
   - Update `SECURITY.md` so the repository name and advisory reporting URL point to your new repository (or replace it with your own policy).
   - Replace `LICENSE` with your project's license if needed (this template is `MIT-0`, so no attribution is required).
4. **Structure your PHP application**
   Keep publicly served files inside `php/public/` and private code outside it:
   ```text
   php/
   ├── config/
   │   └── database.php    # Private PDO helper (NOT web-accessible)
   ├── src/                # Private business logic, models, helpers
   └── public/
       ├── index.php       # Web entry point (http://localhost:8080)
       ├── health.php      # JSON health check probed by CI (http://localhost:8080/health.php)
       ├── assets/         # Public CSS, JS, images
       └── api/            # Public JSON endpoints
   ```
   Include private files from `php/public/*.php` using `require_once __DIR__ . '/../config/database.php';`. Keep `php/public/health.php` intact (or update `.github/workflows/ci.yml`) so CI keeps verifying live PHP + MySQL connectivity as you build out `index.php`.
5. **Seed your database schema**
   Create or import tables via phpMyAdmin (`http://localhost:8081`), or add a SQL file such as `docker/mysql/init/02-schema.sql` so fresh clones initialize your schema automatically on first startup.
6. **Add PHP extensions as needed**
   Append extensions to `docker-php-ext-install` in `Dockerfile` (for example `intl` or `exif`), then rebuild PHP:
   ```bash
   docker compose up -d --build php
   ```

---

## Services & Default Ports

| Service | Profile | Default URL | `.env` Port Var | Notes |
|---|---|---|---|---|
| **Native PHP App (Nginx)** | *Default* | http://localhost:8080 | `APP_PORT` | Serves `php/public/index.php` and `/health.php` JSON DB check. |
| **phpMyAdmin** | *Default* | http://localhost:8081 | `PMA_PORT` | Sign in with `MYSQL_USER` / `MYSQL_PASSWORD` (use `root` only for admin tasks). |
| **MySQL 26.10** | *Default* | *Internal only (`mysql:3306`)* | — | Intentionally not published to the host; accessed over the private `stack` network. |
| **Prometheus** | `monitoring` | http://localhost:9090 | `PROMETHEUS_PORT` | Open **Status → Targets** to confirm `prometheus`, `mysql`, `nginx`, and `php-fpm` are `UP`. |
| **Grafana** | `monitoring` | http://localhost:3001 | `GRAFANA_PORT` | Sign in with `GRAFANA_ADMIN_USER` / `GRAFANA_ADMIN_PASSWORD`. |

When started with `--profile monitoring`, Grafana automatically provisions the Prometheus data source and the starter dashboard under **Dashboards → Local Stack → Native PHP Stack Overview** (scrape target health, MySQL status, Nginx active connections, PHP-FPM active/idle processes, and PHP-FPM request rate).

---

## Project Structure

```text
.
├── .github/
│   ├── dependabot.yml                   # Monthly updates for Docker, Compose, and Actions
│   └── workflows/ci.yml                 # CI validation + live smoke test (full monitoring profile)
├── docker/
│   ├── grafana/
│   │   ├── dashboards/stack-overview.json
│   │   └── provisioning/                # Auto-provisioned datasource & dashboard
│   ├── mysql/init/01-create-exporter.sh # Creates capped least-privilege exporter user
│   ├── nginx/default.conf               # :80 app (64m upload) + :8081 internal /stub_status
│   ├── php/
│   │   ├── php.ini                      # Dev OPcache, ${TZ}, 64M uploads, hardened sessions
│   │   └── www.conf                     # PHP-FPM pool, /status, and /ping health probe
│   └── prometheus/prometheus.yml        # Scrape configuration for all 4 targets
├── docs/assets/logo.png                 # Template logo (safe to remove in new projects)
├── php/
│   ├── config/database.php              # Private shared PDO helper (outside webroot)
│   └── public/
│       ├── index.php                    # Web-accessible entry point (DOCUMENT_ROOT)
│       └── health.php                   # JSON health check endpoint (/health.php)
├── .env.example                         # Environment template (copy to .env)
├── Dockerfile                           # PHP 8.6-FPM Alpine + pdo_mysql, mysqli, built-in OPcache, fcgi
├── docker-compose.yml                   # Core 4-service stack + opt-in 5-service monitoring profile
├── SECURITY.md                          # Security policy & production hardening checklist
└── LICENSE                              # MIT No Attribution (MIT-0) License
```

> [!TIP]
> Put web-accessible files inside `php/public/`. Place private PHP code (`src/`, `config/`, `vendor/`, SQL files) directly under `php/` outside `php/public/` so Nginx cannot serve them over HTTP.

---

## Daily Commands

| Task | Command |
|---|---|
| Start core stack | `docker compose up -d --build --wait` |
| Start with monitoring (Prometheus + Grafana) | `docker compose --profile monitoring up -d --build --wait` |
| Follow service logs | `docker compose logs -f php nginx mysql` |
| Lint all PHP files inside container | `docker compose exec php sh -eu -c 'find /var/www/html -type f -name "*.php" | while IFS= read -r f; do php -l "$f"; done'` |
| Open MySQL CLI | `docker compose exec mysql mysql -u app_user -p app_db` |
| Rebuild after editing `Dockerfile` / `php.ini` / `www.conf` | `docker compose up -d --build php` |
| Stop stack (including monitoring, preserves volumes) | `docker compose --profile monitoring down` |
| **Destructive:** stop stack and wipe all volumes | `docker compose --profile monitoring down -v` |

---

## Troubleshooting

<details>
<summary><strong><code>docker</code> or <code>docker compose</code> cannot connect to the daemon</strong></summary>

Start Docker Desktop (or the Docker Engine service) and wait until it shows **Engine running**, then run commands from the directory containing `docker-compose.yml`.

</details>

<details>
<summary><strong>App shows <code>MySQL connection: Unavailable</code></strong></summary>

Check container health and logs:

```bash
docker compose ps
docker compose logs php mysql
```

The official MySQL image applies `MYSQL_DATABASE`, `MYSQL_USER`, and password variables only when initializing an empty `mysql_data` volume. Editing `.env` later does not update credentials inside an existing volume.

</details>

<details>
<summary><strong>MySQL exporter target is down in Prometheus</strong></summary>

```bash
docker compose logs mysql mysql-exporter
```

`docker/mysql/init/01-create-exporter.sh` runs only on first initialization of an empty `mysql_data` volume. If your volume predates this script, create the `exporter` user manually with `PROCESS` and `REPLICATION CLIENT` on `*.*`, `SELECT` on `performance_schema.*`, and `WITH MAX_USER_CONNECTIONS 3`.

</details>

<details>
<summary><strong>Grafana login fails after changing <code>.env</code></strong></summary>

Grafana stores its admin password inside `grafana_data` on first startup. Sync it to your current `.env` password without touching MySQL:

```bash
docker compose up -d grafana
docker compose exec grafana sh -c 'grafana cli admin reset-admin-password "$GF_SECURITY_ADMIN_PASSWORD"'
```

</details>

<details>
<summary><strong>A host port (8080, 8081, 9090, or 3001) is already in use</strong></summary>

Override `APP_PORT`, `PMA_PORT`, `PROMETHEUS_PORT`, or `GRAFANA_PORT` in `.env` and run `docker compose up -d`—no need to edit `docker-compose.yml`.

</details>

<details>
<summary><strong>Nginx returns <code>502 Bad Gateway</code></strong></summary>

Wait until `php` reports `healthy` in `docker compose ps`, and inspect `docker compose logs nginx php`. Confirm `docker/php/www.conf` uses `listen = 9000` and `docker/nginx/default.conf` uses `fastcgi_pass php:9000`.

</details>

---

## Security

Please read [SECURITY.md](SECURITY.md) for:

- Built-in local security controls and scope
- How to report vulnerabilities privately via GitHub Security Advisories
- Pre-production hardening checklist (TLS, secrets management, disabling `display_errors`, restricting admin/metrics UIs, and backups)

---

## Official References

- [Docker Desktop](https://docs.docker.com/desktop/) · [Docker Compose Specification](https://docs.docker.com/reference/compose-file/services/)
- [PHP Official Image](https://hub.docker.com/_/php) · [MySQL Official Image](https://hub.docker.com/_/mysql/) · [phpMyAdmin Official Image](https://hub.docker.com/_/phpmyadmin)
- [Prometheus](https://prometheus.io/docs/introduction/first_steps/) · [mysqld_exporter](https://github.com/prometheus/mysqld_exporter) · [nginx-prometheus-exporter](https://github.com/nginx/nginx-prometheus-exporter) · [php-fpm_exporter](https://github.com/hipages/php-fpm_exporter)
- [Grafana Docker](https://grafana.com/docs/grafana/latest/setup-grafana/installation/docker/) · [Grafana Provisioning](https://grafana.com/docs/grafana/latest/administration/provisioning/)

---

## Maintenance & License

This repository is maintained as a public starter template and does not accept unsolicited pull requests or feature requests.

Released under the [MIT No Attribution (MIT-0) License](LICENSE) — reuse freely for new projects without attribution requirements, and replace `LICENSE` in generated repositories as needed.
