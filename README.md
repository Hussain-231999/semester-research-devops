# Leakage-Aware Flight Delay Prediction: Multi-Technology DevOps Platform

BSSE Semester VII DevOps capstone. Hussain Abdullah (231999, BSSE-F23-A).

A research model that predicts whether a U.S. domestic flight will arrive
15+ minutes late, using only information known **before departure**. It's
delivered as an **Angular + PHP + Python** platform with decoupled and
combined **GitHub Actions** pipelines, **Docker Compose**, **AWS EC2** hosting
and **Ansible** configuration management.

**Live:** <http://52.62.4.237>

---

## 1. Research contribution & dataset

**Title:** Measuring Data Leakage in Flight Delay Prediction: A Reproducible,
Pre-Departure Re-evaluation of an XGBoost Approach.

**Problem.** Published flight-delay models report very high accuracy, but
many of them use inputs that only exist after take-off (for example
`DEPARTURE_DELAY`). They can't be used at the point where a prediction is
actually useful.

**Baseline paper.** K.P. Surya Teja, V. Reddy, S. Subhani, "Flight Delay
Prediction Using Machine Learning Algorithm XGBoost," *Journal of Advanced
Research in Dynamical & Control Systems*, vol. 11, no. 5, 2019.
([PDF](paper/references/base-paper-xgboost-flight-delay.pdf))

**Novel contribution.**
- Reproduce the paper on ~1.16 M flights.
- Measure the leakage by re-running the identical experiment with
  pre-departure inputs only.
- Deploy an honest pre-departure classifier.

Full argument: [docs/NOVELTY.md](docs/NOVELTY.md).

**Dataset.** 2015 U.S. DOT / BTS Flight Delays and Cancellations: 5,819,079
flights, 31 columns, 592 MB. The full file is over GitHub's 100 MB limit, so
[dataset/](dataset/) holds a documented 1% systematic sample, the
**data dictionary**, the preprocessing steps and the scripts.

**Results.**

| Regression (`ARRIVAL_DELAY`, minutes) | Model | MAE | RMSE | R² |
| --- | --- | ---: | ---: | ---: |
| Base-paper method (with leakage) | Linear Regression | 2.71 | 4.96 | 0.984 |
| Base-paper method (with leakage) | XGBoost | 4.94 | 9.00 | 0.947 |
| Strict pre-departure | Linear Regression | 20.87 | 38.71 | 0.025 |
| Strict pre-departure | XGBoost | 20.30 | 38.13 | 0.054 |
| Strict pre-departure + engineered features | XGBoost | 20.32 | 38.18 | 0.051 |

| Deployed classifier (arrives ≥ 15 min late) | ROC-AUC | F1 |
| --- | ---: | ---: |
| Logistic Regression (baseline) | 0.641 | 0.363 |
| **XGBoost (deployed)** | **0.709** | **0.414** |

Removing post-departure inputs drops R² from 0.947 to 0.054. Almost all of
the paper's accuracy comes from leaked information. The contribution is
**validity**, not higher raw accuracy.

## 2. Multi-technology architecture

```mermaid
flowchart LR
    U([Browser]) -->|HTTP :80| N
    subgraph EC2["AWS EC2 t3.small · Docker Compose"]
      subgraph FN["frontend-net (bridge)"]
        N["frontend<br/>Angular 18 + Nginx"]
      end
      N -->|/api/* proxy| P
      subgraph BN["backend-net (bridge, private)"]
        P["backend-php<br/>PHP 8.3 · Slim 4 · Apache"]
        M["ml-service<br/>Flask · Gunicorn · XGBoost"]
        D[("mysql<br/>MySQL 8.4")]
      end
      P -->|POST /predict| M
      P -->|PDO| D
    end
```

| Service | Technology | Responsibility |
| --- | --- | --- |
| `frontend` | Angular 18, Nginx 1.27 | UI (predictor, catalog, history, login); reverse-proxies `/api` to PHP |
| `backend-php` | PHP 8.3, Slim 4, Composer | REST API: register/login (JWT), catalog, input validation, prediction history; calls the ML service |
| `ml-service` | Python 3.12, Flask, Gunicorn, XGBoost | Loads the trained artifact and returns delay probabilities |
| `mysql` | MySQL 8.4 | Users and saved predictions |

**How the parts talk to each other.**
- The browser only talks to Nginx, on the same origin.
- Nginx forwards `/api/*` to PHP.
- PHP validates the input, calls `ml-service` over the private `backend-net`
  and stores the result in MySQL.
- `ml-service` and `mysql` aren't on the public network.
- CORS is restricted to configured origins (`CORS_ALLOWED_ORIGINS`) for
  clients on other origins, such as `ng serve` on port 4200.

**API** (all under `/api`; 🔒 needs `Authorization: Bearer <token>`):

| Method | Path | Purpose |
| --- | --- | --- |
| GET | `/health` | API, database and ML service status |
| POST | `/auth/register`, `/auth/login` | Create an account or log in, returning a JWT |
| GET | `/auth/me` 🔒 | Current user |
| GET | `/catalog/overview` | Dataset totals and monthly delay rates |
| GET | `/catalog/airlines`, `/catalog/airlines/{code}` | Airline listing and details |
| GET | `/catalog/airports?search=`, `/catalog/airports/{code}` | Airport listing and details |
| POST | `/predictions` 🔒 | Submit a flight → model prediction, saved to history |
| GET | `/predictions`, `/predictions/{id}` 🔒 | Prediction history and details |

## 3. Local & Docker Compose guide

### Docker Compose (whole platform, one command)

```bash
cp .env.example .env        # then set MYSQL_PASSWORD, MYSQL_ROOT_PASSWORD, JWT_SECRET
docker compose up -d --build
docker compose ps
```

Open <http://localhost>. The PHP API is also published on the host's
loopback only, at <http://localhost:8080/api/health>. To stop the stack, run
`docker compose down`, or `docker compose down -v` to also delete the database.

| Variable (`.env`) | Used by | Meaning |
| --- | --- | --- |
| `APP_VERSION` | compose | Image tag, e.g. `v1.0.0` (images are also tagged `latest`) |
| `FRONTEND_PORT`, `BACKEND_PORT` | compose | Host ports (80, 8080) |
| `MYSQL_DATABASE`, `MYSQL_USER`, `MYSQL_PASSWORD`, `MYSQL_ROOT_PASSWORD` | mysql, PHP | Database settings |
| `JWT_SECRET` | PHP | Token signing key, 32+ characters |
| `ML_SERVICE_URL` | PHP | Internal URL of the ML service |
| `CORS_ALLOWED_ORIGINS` | PHP | Comma-separated allowed origins |
| `MODEL_PATH` | ml-service | Path of the model artifact inside the image |

**Images** (semantic tag + latest): `flight-delay/frontend`,
`flight-delay/backend-php` and `flight-delay/ml-service`, each tagged
`:${APP_VERSION}` and `:latest`.

### Without Docker (development)

```powershell
# 1. ML service (port 5000)
py -m pip install -r ml-service\requirements.txt
py ml-service\app.py

# 2. PHP API (port 8080), with SQLite instead of MySQL
cd backend-php
composer install
$env:DATABASE_DSN="sqlite:$PWD\dev.db"; $env:JWT_SECRET="local-dev-secret-at-least-32-characters"; $env:ML_SERVICE_URL="http://127.0.0.1:5000"
php bin/migrate.php
php -S 127.0.0.1:8080 -t public public/index.php

# 3. Angular (port 4200, proxies /api to 8080)
cd frontend
npm ci
npm start
```

## 4. Decoupled & combined CI/CD

| # | Workflow | Runs when | Stages |
| --- | --- | --- | --- |
| 1 | [`backend-ci.yml`](.github/workflows/backend-ci.yml) | `backend-php/**` changes | `composer validate` → `composer install` → `php -l` → PHPStan level 8 → PHPUnit (23 tests) → archive build artifact |
| 2 | [`frontend-ci.yml`](.github/workflows/frontend-ci.yml) | `frontend/**` changes | `npm ci` → ESLint (Angular + a11y rules) → type check → Karma/Jasmine (18 tests) → production build → artifact |
| 3 | [`integration-e2e.yml`](.github/workflows/integration-e2e.yml) | push / PR to `main`, `develop` | `docker compose build` + `up --wait` → API E2E (17 curl checks) → Playwright browser E2E → **deploy to EC2** (only on `main`, only if E2E passed) → Ansible |

- **Failure isolation:** pipelines 1 and 2 are path-filtered and independent.
  A backend failure never runs or marks the frontend pipeline, and the
  frontend never affects the backend.
- **Quality gate:** the deploy job `needs: e2e`, so any failed E2E assertion
  blocks deployment.
- **Branching:** `feature/*` → PR into `develop` → PR into `main`.

**E2E coverage:**
- Health of the whole chain.
- Register, duplicate account, wrong password, login and token check.
- Catalog listing and details.
- Unauthenticated and invalid predictions are rejected.
- A model prediction is made and saved to the history.
- A UI journey in Chromium (catalog → register → predict → history → log out / log in).

_Evidence: screenshots of green runs go in `docs/evidence/`._

## 5. AWS EC2 & Ansible proof-of-work

**Instance**

| Setting | Value |
| --- | --- |
| Name | `devops-project` |
| Region | `ap-southeast-2` (Sydney) |
| Type | `t3.small` (2 vCPU, 2 GiB), 20 GB storage, 2 GB swap |
| OS | Ubuntu Server 24.04 LTS |
| Public address | Elastic IP `52.62.4.237` |
| Runtime | Docker Engine + Compose plugin, Ansible + `community.docker` |

**Security Group inbound rules (least privilege)**

| Port | Protocol | Source | Purpose |
| --- | --- | --- | --- |
| 22 | TCP | administrator IP only | SSH |
| 80 | TCP | 0.0.0.0/0 | Web app (Nginx) |
| 443 | TCP | 0.0.0.0/0 | HTTPS (reserved) |

PHP (8080, bound to 127.0.0.1 on the host), the ML service and MySQL aren't
reachable from the internet.

**Deployment** is fully automated by the `deploy` job:
1. rsync the release over SSH.
2. Write `.env` from GitHub secrets.
3. Run `docker compose build` and `docker compose up -d --wait`.
4. Re-run the API E2E suite against the public IP.

Secrets used: `EC2_HOST`, `EC2_USER`, `EC2_SSH_KEY`, `MYSQL_PASSWORD`,
`MYSQL_ROOT_PASSWORD`, `JWT_SECRET`.

**Measured on the instance**

| Metric | Value |
| --- | --- |
| Pipeline, build to live (E2E 2m 41s + deploy 1m 14s) | 4m 3s |
| First deployment (cold image builds) | 4m 53s |
| Image sizes: frontend / backend-php / ml-service | 74 MB / 717 MB / 1.23 GB |
| `/api/catalog/airlines` latency through Nginx → PHP (median of 5) | 5.2 ms |
| Containers healthy after deploy | 4 / 4 |

**Ansible.**
- [`ansible/inventory.ini`](ansible/inventory.ini) targets all four running
  containers through `community.docker.docker`.
- [`ansible/install_monitoring.yml`](ansible/install_monitoring.yml)
  idempotently installs and verifies `curl`, `net-tools` and `procps` in each
  one, using apt, apk or microdnf as needed.
- The deploy job runs it twice. The second run shows `changed=0`.

_Evidence: instance summary, Security Group rules, live site and Ansible
output screenshots go in `docs/evidence/`._

## 6. Research manuscript

- LaTeX source: [paper/paper.tex](paper/paper.tex), IEEE conference template
  (IEEEtran), with figures in [paper/figures/](paper/figures/).
- Compiled PDF: [paper/Journal_Manuscript.pdf](paper/Journal_Manuscript.pdf).
- The section "System Architecture, DevOps Pipeline & Reproducibility"
  documents this platform.
- Target venue: IEEE conference proceedings format (IEEEtran).

## Repository layout

```text
semester-research-devops/
├── backend-php/          # PHP API: Composer, PHPStan, PHPUnit, Dockerfile
├── ml-service/           # Flask inference service, model artifact, training scripts, Dockerfile
├── frontend/             # Angular UI: ESLint, Karma tests, Nginx Dockerfile
├── e2e/                  # API (curl) and browser (Playwright) end-to-end tests
├── dataset/              # 1% sample, data dictionary, preprocessing scripts
├── ansible/              # inventory.ini + install_monitoring.yml
├── .github/workflows/    # backend-ci, frontend-ci, integration-e2e
├── paper/                # LaTeX manuscript, figures, reference papers
├── docs/                 # Novelty write-up, evidence screenshots
├── compose.yaml
├── .env.example
└── README.md
```
