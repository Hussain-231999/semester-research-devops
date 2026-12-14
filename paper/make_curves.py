"""Draw ROC and precision-recall curves for the paper.

Uses the deployed model artifact (ml-service/models/flight_delay_models.pkl) without
retraining. The sampling, filtering, feature engineering and stratified test
split repeat ml-service/training/train_model.py exactly, so the curves describe the
same test set as the paper's classification table. The script prints the
recomputed metrics next to the stored ones as a check.

Run from the repository root:
    py paper/make_curves.py
"""

import pickle
from pathlib import Path

import matplotlib

matplotlib.use("Agg")
import matplotlib.pyplot as plt
import numpy as np
import pandas as pd
from sklearn.metrics import (
    average_precision_score,
    f1_score,
    precision_recall_curve,
    roc_auc_score,
    roc_curve,
)
from sklearn.model_selection import train_test_split

ROOT = Path(__file__).resolve().parents[1]
DATA_PATH = ROOT / "dataset" / "raw" / "flights.csv"
MODEL_PATH = ROOT / "ml-service" / "models" / "flight_delay_models.pkl"
OUT_DIR = Path(__file__).resolve().parent / "figures"

LABELS = {
    "Logistic Regression": "Logistic Regression",
    "XGBoost Optimized": "XGBoost (deployed)",
}
STYLES = {
    "Logistic Regression": {"color": "#7f7f7f", "linestyle": "--"},
    "XGBoost Optimized": {"color": "#1f4e9c", "linestyle": "-"},
}


def load_test_set():
    """Repeat train_model.py's data preparation and return the test split."""
    use_cols = [
        "MONTH", "DAY", "DAY_OF_WEEK", "AIRLINE",
        "ORIGIN_AIRPORT", "DESTINATION_AIRPORT",
        "SCHEDULED_DEPARTURE", "SCHEDULED_TIME", "DISTANCE",
        "DEPARTURE_DELAY", "ARRIVAL_DELAY", "CANCELLED", "DIVERTED",
    ]
    chunks = []
    for chunk in pd.read_csv(
        DATA_PATH,
        usecols=use_cols,
        dtype={"ORIGIN_AIRPORT": str, "DESTINATION_AIRPORT": str},
        chunksize=500_000,
    ):
        chunks.append(chunk.sample(frac=0.20, random_state=42))
    df = pd.concat(chunks, ignore_index=True)

    df = df[(df["CANCELLED"] == 0) & (df["DIVERTED"] == 0)].copy()
    df["IS_DELAYED"] = (df["ARRIVAL_DELAY"] >= 15).astype(int)
    hour = df["SCHEDULED_DEPARTURE"] // 100
    df["SCHEDULED_DEPARTURE_HOUR"] = hour
    df["IS_PEAK_HOURS"] = hour.isin([6, 7, 8, 16, 17, 18, 19, 20]).astype(int)
    df["IS_RED_EYE"] = hour.isin([23, 0, 1, 2, 3, 4]).astype(int)
    df["SCHEDULED_SPEED"] = df["DISTANCE"] / np.maximum(df["SCHEDULED_TIME"], 1)
    df["ROUTE"] = df["ORIGIN_AIRPORT"] + "_" + df["DESTINATION_AIRPORT"]
    df = df.drop(columns=[
        "ARRIVAL_DELAY", "CANCELLED", "DIVERTED", "SCHEDULED_DEPARTURE",
    ])

    x = df.drop(columns=["IS_DELAYED", "DEPARTURE_DELAY"])
    y = df["IS_DELAYED"]
    _, x_test, _, y_test = train_test_split(
        x, y, test_size=0.20, random_state=42, stratify=y
    )
    return x_test, y_test


def main():
    with MODEL_PATH.open("rb") as file:
        artifact = pickle.load(file)
    experiment = artifact["experiments"]["Strict Pre-Departure"]
    stored = {row["Model"]: row for row in artifact["metrics"]}

    x_test, y_test = load_test_set()
    x_prepared = experiment["preprocessor"].transform(
        x_test[experiment["feature_columns"]]
    )
    print(f"Test flights: {len(y_test):,}  delayed share: {y_test.mean():.4f}")

    fig, (ax_roc, ax_pr) = plt.subplots(1, 2, figsize=(7.0, 3.1))
    for name, info in experiment["models"].items():
        probs = info["model"].predict_proba(x_prepared)[:, 1]
        thr = info["threshold"]
        preds = (probs >= thr).astype(int)
        roc_auc = roc_auc_score(y_test, probs)
        pr_auc = average_precision_score(y_test, probs)
        print(
            f"{name}: ROC-AUC {roc_auc:.4f} (stored {stored[name]['ROC-AUC']}), "
            f"PR-AUC {pr_auc:.4f} (stored {stored[name]['PR-AUC']}), "
            f"F1 {f1_score(y_test, preds):.4f} (stored {stored[name]['F1-Score']})"
        )

        style = STYLES[name]
        fpr, tpr, _ = roc_curve(y_test, probs)
        ax_roc.plot(fpr, tpr, lw=1.6, **style,
                    label=f"{LABELS[name]} (AUC = {roc_auc:.3f})")
        precision, recall, _ = precision_recall_curve(y_test, probs)
        ax_pr.plot(recall, precision, lw=1.6, **style,
                   label=f"{LABELS[name]} (AP = {pr_auc:.3f})")

        tp = int(((preds == 1) & (y_test == 1)).sum())
        fp = int(((preds == 1) & (y_test == 0)).sum())
        op_tpr = tp / int((y_test == 1).sum())
        op_fpr = fp / int((y_test == 0).sum())
        op_prec = tp / max(tp + fp, 1)
        ax_roc.plot(op_fpr, op_tpr, "o", color=style["color"], ms=5, zorder=5)
        ax_pr.plot(op_tpr, op_prec, "o", color=style["color"], ms=5, zorder=5)

    ax_roc.plot([0, 1], [0, 1], color="black", lw=0.8, linestyle=":",
                label="Random (AUC = 0.500)")
    ax_roc.set_xlabel("False positive rate")
    ax_roc.set_ylabel("True positive rate")
    ax_roc.set_title("(a) ROC curve", fontsize=9)

    base_rate = y_test.mean()
    ax_pr.axhline(base_rate, color="black", lw=0.8, linestyle=":",
                  label=f"Random (AP = {base_rate:.3f})")
    ax_pr.set_xlabel("Recall")
    ax_pr.set_ylabel("Precision")
    ax_pr.set_title("(b) Precision-recall curve", fontsize=9)

    for ax in (ax_roc, ax_pr):
        ax.set_xlim(0, 1)
        ax.set_ylim(0, 1)
        ax.grid(True, color="#e5e5e5", lw=0.6)
        ax.tick_params(labelsize=7)
        ax.xaxis.label.set_size(8)
        ax.yaxis.label.set_size(8)
        ax.legend(fontsize=6.5, loc="lower right" if ax is ax_roc else "upper right")

    fig.tight_layout()
    OUT_DIR.mkdir(exist_ok=True)
    for suffix in ("pdf", "png"):
        path = OUT_DIR / f"roc_pr_curves.{suffix}"
        fig.savefig(path, dpi=300, bbox_inches="tight")
        print(f"Saved {path}")


if __name__ == "__main__":
    main()
