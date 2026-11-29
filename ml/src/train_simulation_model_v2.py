from pathlib import Path

import joblib

from train_compare_simulation_v2 import (
    muat_dataset,
    buat_model,
)


ROOT = Path(__file__).resolve().parents[2]

MODEL_DIR = ROOT / "ml" / "models"

MODEL_FILE = (
    MODEL_DIR / "decision_tree_simulasi_v2.joblib"
)


def main():

    print("=" * 55)
    print("POSYANDU-IN | TRAIN SIMULATION MODEL V2")
    print("=" * 55)

    X, y, groups = muat_dataset()

    print(f"\nJumlah sampel: {len(X)}")
    print(f"Jumlah anak: {groups.nunique()}")

    daftar_model = buat_model()

    model = daftar_model["Decision Tree"]

    print("\nMelatih Decision Tree V2...")

    model.fit(X, y)

    MODEL_DIR.mkdir(
        parents=True,
        exist_ok=True
    )

    joblib.dump(model, MODEL_FILE)

    print("\nModel berhasil disimpan.")
    print(f"Lokasi: {MODEL_FILE}")
    print(f"Kelas prediksi: {model.classes_}")

    print("\nPelatihan model V2 selesai.")
    print("=" * 55)


if __name__ == "__main__":

    try:
        main()

    except Exception as error:

        print("\nPELATIHAN MODEL GAGAL")
        print(f"Penyebab: {error}")

        raise