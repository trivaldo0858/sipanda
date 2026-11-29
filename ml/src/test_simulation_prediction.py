from pathlib import Path

import joblib
import pandas as pd

from train_compare_simulation import FITUR, INPUT_FILE


ROOT = Path(__file__).resolve().parents[2]

MODEL_FILE = (
    ROOT / "ml" / "models" / "decision_tree_simulasi.joblib"
)


def uji_prediksi(nama_pengujian, model, data):

    prediksi = model.predict(data)[0]
    probabilitas = model.predict_proba(data)[0]

    print(f"\nPengujian: {nama_pengujian}")
    print(f"Hasil prediksi: {prediksi}")

    print("Nilai probabilitas keluaran model:")

    for kelas, nilai in zip(model.classes_, probabilitas):
        print(f"- {kelas}: {nilai:.2%}")


def main():

    print("=" * 55)
    print("POSYANDU-IN | TEST SIMULATION PREDICTION")
    print("=" * 55)

    if not MODEL_FILE.exists():
        raise FileNotFoundError(
            f"Model tidak ditemukan: {MODEL_FILE}"
        )

    if not INPUT_FILE.exists():
        raise FileNotFoundError(
            f"Dataset tidak ditemukan: {INPUT_FILE}"
        )

    # Memuat model
    model = joblib.load(MODEL_FILE)

    # Mengambil satu contoh data simulasi
    df = pd.read_csv(INPUT_FILE)

    if df.empty:
        raise ValueError("Dataset simulasi kosong.")

    data = df[FITUR].iloc[[0]].copy()

    # Pengujian pertama
    uji_prediksi(
        "Data simulasi",
        model,
        data
    )

    # Pengujian kedua dengan beberapa nilai kosong
    data_kosong = data.copy()

    kolom_riwayat = [
        "jarak_pemeriksaan_sebelumnya_hari",
        "perubahan_berat_badan_kg",
        "perubahan_tinggi_badan_cm",
        "perubahan_haz",
    ]

    data_kosong.loc[:, kolom_riwayat] = float("nan")

    uji_prediksi(
        "Data dengan riwayat pemeriksaan kosong",
        model,
        data_kosong
    )

    print("\nPengujian prediksi selesai.")
    print("=" * 55)


if __name__ == "__main__":

    try:
        main()

    except Exception as error:

        print("\nPENGUJIAN GAGAL")
        print(f"Penyebab: {error}")

        raise