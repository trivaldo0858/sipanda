from pathlib import Path

import joblib

from train_compare_simulation import (
    muat_dataset,
    buat_model,
)


# Lokasi penyimpanan model
ROOT = Path(__file__).resolve().parents[2]

MODEL_DIR = ROOT / "ml" / "models"

MODEL_FILE = (
    MODEL_DIR / "decision_tree_simulasi.joblib"
)


def main():

    print("=" * 55)
    print("POSYANDU-IN | TRAIN SIMULATION MODEL")
    print("=" * 55)

    # Memuat dataset simulasi
    X, y, groups = muat_dataset()

    print(f"\nJumlah sampel: {len(X)}")
    print(f"Jumlah anak: {groups.nunique()}")

    # Mengambil konfigurasi Decision Tree
    daftar_model = buat_model()

    model = daftar_model["Decision Tree"]

    # Melatih model menggunakan seluruh dataset
    print("\nMelatih Decision Tree...")

    model.fit(X, y)

    # Menyiapkan folder penyimpanan
    MODEL_DIR.mkdir(
        parents=True,
        exist_ok=True
    )

    # Menyimpan seluruh pipeline
    joblib.dump(model, MODEL_FILE)

    print("\nModel berhasil disimpan.")
    print(f"Lokasi: {MODEL_FILE}")
    print(f"Kelas prediksi: {model.classes_}")

    print("\nPelatihan model simulasi selesai.")
    print("=" * 55)


if __name__ == "__main__":

    try:
        main()

    except Exception as error:

        print("\nPELATIHAN MODEL GAGAL")
        print(f"Penyebab: {error}")

        raise