# Dataset

**2015 Flight Delays and Cancellations**, U.S. Department of Transportation,
Bureau of Transportation Statistics (BTS). One row per domestic flight
operated in 2015 by the 14 large U.S. carriers.

| File | Rows | Size | In Git |
| --- | ---: | ---: | --- |
| `raw/flights.csv` | 5,819,079 | 592 MB | No (over GitHub's 100 MB limit) |
| `flights_sample_1pct.csv` | 58,191 | 5.9 MB | Yes |

## The committed sample

`flights_sample_1pct.csv` is a **systematic 1% sample**: the header plus every
100th data row of the full file, in file order. Because the full file is sorted
by date, this keeps every month and day of 2015 represented in proportion. It
was produced with:

```bash
awk 'NR==1 || NR%100==2' dataset/raw/flights.csv > dataset/flights_sample_1pct.csv
```

The sample has exactly the same 31 columns as the full file, so every script
runs on it. Point a script at it with the `FLIGHTS_CSV` environment variable:

```powershell
$env:FLIGHTS_CSV = "dataset\flights_sample_1pct.csv"
py ml-service\training\reproduce_base_paper.py --sample-frac 1.0
```

The published results in the paper and `ml-service/models/` were produced from
the **full** file (a 20% random sample of each 500,000-row chunk, about 1.16
million flights).

## Getting the full file

Download `flights.csv` from the Kaggle dataset
"2015 Flight Delays and Cancellations" (U.S. DOT) and place it at
`dataset/raw/flights.csv`.

## Preprocessing scripts

| Script | Purpose |
| --- | --- |
| `scripts/build_flight_stats.py` | Reads the full CSV in chunks and writes the catalog served by the PHP API, `backend-php/data/catalog.json` |
| `scripts/test_build_flight_stats.py` | Unit test for the summary script (`py -m unittest discover dataset/scripts`) |
| `../ml-service/training/train_model.py` | Filtering, feature engineering, and training of the deployed classifier |
| `../ml-service/training/reproduce_base_paper.py` | Base-paper reproduction and leakage test |

Preprocessing used for modelling:

1. Drop canceled (`CANCELLED = 1`) and diverted (`DIVERTED = 1`) flights.
2. Target: `IS_DELAYED = 1` when `ARRIVAL_DELAY >= 15` minutes.
3. Keep only information known **before departure** (see the "Known before
   departure" column below). Post-departure columns cause data leakage.
4. Engineered features: `SCHEDULED_DEPARTURE_HOUR` (= `SCHEDULED_DEPARTURE // 100`),
   `IS_PEAK_HOURS` (hour in 6–8 or 16–20), `IS_RED_EYE` (hour in 23–4),
   `SCHEDULED_SPEED` (= `DISTANCE / SCHEDULED_TIME`), `ROUTE` (= origin_destination).
5. Numeric columns: median imputation + standard scaling. Categorical columns:
   most-frequent imputation + one-hot encoding (categories seen fewer than 20
   times are grouped).
6. 80/20 stratified train/test split, `random_state=42`.

## Data dictionary

| # | Column | Type | Description | Known before departure |
| ---: | --- | --- | --- | :---: |
| 1 | `YEAR` | int | Year of the flight (always 2015) | Yes |
| 2 | `MONTH` | int | Month, 1–12 | Yes |
| 3 | `DAY` | int | Day of month, 1–31 | Yes |
| 4 | `DAY_OF_WEEK` | int | 1 = Monday … 7 = Sunday | Yes |
| 5 | `AIRLINE` | str | Two-character IATA carrier code (e.g. `AA`) | Yes |
| 6 | `FLIGHT_NUMBER` | int | Flight number | Yes |
| 7 | `TAIL_NUMBER` | str | Aircraft registration | Yes |
| 8 | `ORIGIN_AIRPORT` | str | Departure airport (IATA code; numeric IDs in October) | Yes |
| 9 | `DESTINATION_AIRPORT` | str | Arrival airport (IATA code; numeric IDs in October) | Yes |
| 10 | `SCHEDULED_DEPARTURE` | hhmm | Planned departure time | Yes |
| 11 | `DEPARTURE_TIME` | hhmm | Actual departure time | No |
| 12 | `DEPARTURE_DELAY` | min | Actual minus scheduled departure | No |
| 13 | `TAXI_OUT` | min | Gate to wheels-off | No |
| 14 | `WHEELS_OFF` | hhmm | Time the aircraft left the ground | No |
| 15 | `SCHEDULED_TIME` | min | Planned gate-to-gate duration | Yes |
| 16 | `ELAPSED_TIME` | min | Actual gate-to-gate duration | No |
| 17 | `AIR_TIME` | min | Wheels-off to wheels-on | No |
| 18 | `DISTANCE` | miles | Distance between the airports | Yes |
| 19 | `WHEELS_ON` | hhmm | Touchdown time | No |
| 20 | `TAXI_IN` | min | Wheels-on to gate | No |
| 21 | `SCHEDULED_ARRIVAL` | hhmm | Planned arrival time | Yes |
| 22 | `ARRIVAL_TIME` | hhmm | Actual arrival time | No |
| 23 | `ARRIVAL_DELAY` | min | Actual minus scheduled arrival (**target source**) | No |
| 24 | `DIVERTED` | 0/1 | Flight diverted | No |
| 25 | `CANCELLED` | 0/1 | Flight canceled | No |
| 26 | `CANCELLATION_REASON` | A/B/C/D | Airline / Weather / NAS / Security | No |
| 27 | `AIR_SYSTEM_DELAY` | min | Delay attributed to the air system | No |
| 28 | `SECURITY_DELAY` | min | Delay attributed to security | No |
| 29 | `AIRLINE_DELAY` | min | Delay attributed to the airline | No |
| 30 | `LATE_AIRCRAFT_DELAY` | min | Delay from a late incoming aircraft | No |
| 31 | `WEATHER_DELAY` | min | Delay attributed to weather | No |
