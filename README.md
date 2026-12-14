# Leakage-Aware Flight Delay Prediction — Multi-Technology DevOps Platform

BSSE Semester VII DevOps capstone. Hussain Abdullah (231999, BSSE-F23-A).

A research model that predicts whether a U.S. domestic flight will arrive 15+
minutes late using only information known **before departure**, delivered as
an Angular + PHP + Python platform with decoupled and combined GitHub Actions
pipelines, Docker Compose, AWS EC2 hosting, and Ansible.

> Status: in progress. Sections marked _TODO_ are filled in as each module lands.

## 1. Research contribution & dataset

**Title:** Measuring Data Leakage in Flight Delay Prediction: A Reproducible,
Pre-Departure Re-evaluation of an XGBoost Approach.

**Problem.** Published flight-delay models report very high accuracy, but many
use inputs that only exist after take-off (e.g. `DEPARTURE_DELAY`), so they
cannot be used when a prediction is actually useful.

**Baseline paper.** K.P. Surya Teja, V. Reddy, S. Subhani, "Flight Delay
Prediction Using Machine Learning Algorithm XGBoost," *Journal of Advanced
Research in Dynamical & Control Systems*, vol. 11, no. 5, 2019.
([PDF](paper/references/base-paper-xgboost-flight-delay.pdf))

**Novel contribution.** Reproduce the paper on ~1.16 M flights, measure the
leakage by re-running the identical experiment with pre-departure inputs only,
and deploy an honest pre-departure classifier. Full argument:
[docs/NOVELTY.md](docs/NOVELTY.md).

**Dataset.** 2015 BTS Flight Delays and Cancellations (5.8 M flights, 31
columns). A 1% sample and the data dictionary are in [dataset/](dataset/).

**Results.**

| Experiment (regression, `ARRIVAL_DELAY`) | Model | MAE (min) | R² |
| --- | --- | ---: | ---: |
| Base-paper method (with leakage) | XGBoost | 4.94 | 0.947 |
| Strict pre-departure | XGBoost | 20.30 | 0.054 |

| Deployed classifier (arrives ≥ 15 min late) | ROC-AUC | F1 |
| --- | ---: | ---: |
| Logistic Regression (baseline) | 0.641 | 0.363 |
| **XGBoost (deployed)** | **0.709** | **0.414** |

## 2. Multi-technology architecture

```text
Browser ──► frontend (Angular, Nginx) ──/api──► backend-php (PHP 8.3, Slim)
                                                   │            │
                                                   ▼            ▼
                                                 MySQL     ml-service (Flask + XGBoost)
                                                           internal only
```

- **frontend/**: Angular 18 UI (login, flight catalog, prediction, history, dataset insights).
- **backend-php/**: REST API, user/session workflows, catalog, prediction records; calls the ML service. _TODO_
- **ml-service/**: Python inference microservice serving the trained model.
- **MySQL**: users and prediction history.

## 3. Local & Docker Compose guide

_TODO_ (after Module 2).

```bash
cp .env.example .env      # then edit the values
docker compose up -d --build
```

## 4. Decoupled & combined CI/CD

| Workflow | Trigger | Purpose |
| --- | --- | --- |
| `backend-ci.yml` | changes in `backend-php/` | Composer, `php -l`, PHPStan, PHPUnit, artifact |
| `frontend-ci.yml` | changes in `frontend/` | `npm ci`, lint, unit tests, production build |
| `integration-e2e.yml` | push / PR to `main` | Full stack via Docker Compose, E2E tests, deploy gate |

_TODO_: green-check screenshots.

## 5. AWS EC2 & Ansible proof-of-work

_TODO_: instance specs, Security Group rules, live URL, Ansible output.

## 6. Research manuscript

LaTeX source: [paper/paper.tex](paper/paper.tex) (IEEE conference template,
IEEEtran). Compiled PDF: _TODO_ `paper/Journal_Manuscript.pdf`.

## Repository layout

```text
semester-research-devops/
├── backend-php/          # PHP API (Composer, PHPUnit, Dockerfile)
├── ml-service/           # Flask inference service, model artifact, training scripts
├── frontend/             # Angular UI
├── dataset/              # 1% sample, data dictionary, preprocessing scripts
├── ansible/              # inventory.ini + install_monitoring.yml
├── .github/workflows/    # backend-ci, frontend-ci, integration-e2e
├── paper/                # LaTeX manuscript, figures, reference papers
├── docs/                 # Architecture diagram, novelty write-up
├── compose.yaml
├── .env.example
└── README.md
```

## Branching

`main` (releases) ← `develop` (integration) ← `feature/*` (one per module).
