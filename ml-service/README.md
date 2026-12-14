# ML service

Python inference microservice for the pre-departure flight-delay classifier.
It runs inside the Docker network and is called only by the PHP backend.

| Method | Path | Purpose |
| --- | --- | --- |
| GET | `/health` | Health check |
| GET | `/options` | Airlines and airports the model knows |
| POST | `/predict` | Delay probability and prediction (XGBoost) |

Example request body for `/predict`:

```json
{"MONTH": 6, "DAY": 15, "DAY_OF_WEEK": 1, "AIRLINE": "AA",
 "ORIGIN_AIRPORT": "LAX", "DESTINATION_AIRPORT": "JFK",
 "SCHEDULED_TIME": 300, "DISTANCE": 2475, "SCHEDULED_DEPARTURE_HOUR": 8}
```

## Layout

```text
ml-service/
├── app.py                      # Flask API
├── models/
│   ├── flight_delay_models.pkl  # Trained classifier + preprocessing pipeline
│   └── base_paper_results.json  # Base-paper reproduction results
├── training/
│   ├── train_model.py           # Trains the deployed classifier
│   ├── reproduce_base_paper.py  # Base-paper reproduction + leakage test
│   └── run_model.py             # Command-line prediction
├── desktop/tkinter_app.py       # Optional desktop UI
├── requirements.txt             # Runtime (service) dependencies
└── requirements-ml.txt          # Training/research dependencies
```

## Run locally

```powershell
py -m pip install -r ml-service\requirements.txt
py ml-service\app.py           # http://localhost:5000/health
```

## Reproduce the research

The scripts read `dataset/raw/flights.csv` by default (see
[dataset/README.md](../dataset/README.md)); set `FLIGHTS_CSV` to use another file.

```powershell
py -m pip install -r ml-service\requirements-ml.txt
py ml-service\training\reproduce_base_paper.py   # writes models/base_paper_results.json
py ml-service\training\train_model.py            # writes models/flight_delay_models.pkl
```

`scikit-learn` is pinned to 1.9.1, the version the model artifact was saved
with, so the pickle loads without version warnings.
