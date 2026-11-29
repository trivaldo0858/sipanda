from pathlib import Path

import numpy as np
import pandas as pd
import joblib

from sklearn.metrics import (
    accuracy_score,
    balanced_accuracy_score,
    f1_score,
    recall_score,
    confusion_matrix,
    classification_report,
)

import generate_simulation_data_v2 as generator

from train_compare_simulation_v2 import FITUR, INPUT_FILE


ROOT = Path(__file__).resolve().parents[2]

MODEL_FILE = (
    ROOT / "ml" / "models" / "decision_tree_simulasi_v2.joblib"
)

LABEL = ["rendah", "sedang", "tinggi"]


def main():

    print("=" * 60)
    print("POSYANDU-IN | TEST SIMULATION MODEL V2")
    print("=" * 60)

    if not MODEL_FILE.exists():
        raise FileNotFoundError(
            f"Model tidak ditemukan: {MODEL_FILE}"
        )

    if not INPUT_FILE.exists():
        raise FileNotFoundError(
            f"Dataset training tidak ditemukan: {INPUT_FILE}"
        )

    # Memuat dataset training hanya untuk memeriksa
    # agar ID anak tidak bertumpang tindih.
    data_latih = pd.read_csv(INPUT_FILE)

    # Menggunakan seed berbeda untuk data pengujian.
    generator.rng = np.random.default_rng(2026)

    data_uji = generator.generate_dataset()

    # Menggunakan ID terpisah untuk data pengujian.
    data_uji["group_id"] = [
        f"VALV2-{nomor:04d}"
        for nomor in range(1, len(data_uji) + 1)
    ]

    irisan_id = set(data_latih["group_id"]).intersection(
        set(data_uji["group_id"])
    )

    if irisan_id:
        raise ValueError(
            "Ditemukan ID anak yang sama pada training dan testing."
        )

    print(f"\nJumlah data training: {len(data_latih)}")
    print(f"Jumlah data pengujian: {len(data_uji)}")
    print("ID training dan testing tidak bertumpang tindih.")

    # Memuat model V2.
    model = joblib.load(MODEL_FILE)

    X_test = data_uji[FITUR].copy()
    y_test = data_uji["label_risiko"].copy()

    print("\nMenjalankan prediksi...")

    prediksi = model.predict(X_test)

    # Menghitung metrik evaluasi.
    accuracy = accuracy_score(y_test, prediksi)

    balanced_accuracy = balanced_accuracy_score(
        y_test,
        prediksi
    )

    f1_macro = f1_score(
        y_test,
        prediksi,
        labels=LABEL,
        average="macro",
        zero_division=0
    )

    recall_tinggi = recall_score(
        y_test,
        prediksi,
        labels=["tinggi"],
        average=None,
        zero_division=0
    )[0]

    print("\nHASIL EVALUASI DATA BARU")
    print(f"Accuracy: {accuracy:.4f}")
    print(f"Balanced Accuracy: {balanced_accuracy:.4f}")
    print(f"F1 Macro: {f1_macro:.4f}")
    print(f"Recall Risiko Tinggi: {recall_tinggi:.4f}")

    print("\nConfusion Matrix:")

    matriks = confusion_matrix(
        y_test,
        prediksi,
        labels=LABEL
    )

    print(
        pd.DataFrame(
            matriks,
            index=LABEL,
            columns=LABEL
        )
    )

    print("\nClassification Report:")

    print(
        classification_report(
            y_test,
            prediksi,
            labels=LABEL,
            zero_division=0
        )
    )

    print("\nPengujian model V2 selesai.")
    print("=" * 60)


if __name__ == "__main__":

    try:
        main()

    except Exception as error:

        print("\nPENGUJIAN GAGAL")
        print(f"Penyebab: {error}")

        raise