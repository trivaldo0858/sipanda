
import json
import sys
from pathlib import Path

import joblib
import numpy as np
import pandas as pd


ROOT = Path(__file__).resolve().parents[2]

MODEL_FILE = (
    ROOT / "ml" / "models" / "decision_tree_simulasi_v2.joblib"
)

FITUR_NUMERIK = [
    "umur_hari_awal",
    "berat_badan_awal_kg",
    "tinggi_badan_awal_cm",
    "haz_awal",
    "waz_awal",
    "whz_awal",
    "baz_awal",
    "jarak_pemeriksaan_sebelumnya_hari",
    "perubahan_berat_badan_kg",
    "perubahan_tinggi_badan_cm",
    "perubahan_haz",
]

FITUR = FITUR_NUMERIK + ["jenis_kelamin"]

FITUR_RIWAYAT = [
    "jarak_pemeriksaan_sebelumnya_hari",
    "perubahan_berat_badan_kg",
    "perubahan_tinggi_badan_cm",
    "perubahan_haz",
]

FITUR_WAJIB = [
    "umur_hari_awal",
    "jenis_kelamin",
    "berat_badan_awal_kg",
    "tinggi_badan_awal_cm",
    "haz_awal",
    "waz_awal",
    "whz_awal",
    "baz_awal",
]


def siapkan_input(data):

    if not isinstance(data, dict):
        raise ValueError("Input harus berupa objek JSON.")

    kolom_hilang = [
        kolom
        for kolom in FITUR_WAJIB
        if kolom not in data or data[kolom] is None
    ]

    if kolom_hilang:
        raise ValueError(
            f"Fitur wajib belum tersedia: {kolom_hilang}"
        )

    if data["jenis_kelamin"] not in ["L", "P"]:
        raise ValueError("Jenis kelamin harus L atau P.")

    hasil = {}

    for kolom in FITUR_NUMERIK:

        nilai = data.get(kolom)

        if nilai is None:
            hasil[kolom] = np.nan
            continue

        try:
            nilai = float(nilai)
        except (TypeError, ValueError):
            raise ValueError(
                f"Nilai {kolom} harus berupa angka atau null."
            )

        if not np.isfinite(nilai):
            raise ValueError(
                f"Nilai {kolom} tidak valid."
            )

        hasil[kolom] = nilai

    # Riwayat harus tersedia seluruhnya atau kosong seluruhnya.
    jumlah_riwayat = sum(
        hasil[kolom] is not np.nan
        for kolom in FITUR_RIWAYAT
    )

    # Periksa menggunakan nilai NaN secara lebih akurat.
    tersedia_riwayat = [
        not pd.isna(hasil[kolom])
        for kolom in FITUR_RIWAYAT
    ]

    if any(tersedia_riwayat) and not all(tersedia_riwayat):
        raise ValueError(
            "Fitur riwayat harus terisi seluruhnya "
            "atau seluruhnya null."
        )

    if hasil["umur_hari_awal"] <= 0:
        raise ValueError("Umur anak harus lebih dari nol.")

    if hasil["berat_badan_awal_kg"] <= 0:
        raise ValueError("Berat badan harus lebih dari nol.")

    if hasil["tinggi_badan_awal_cm"] <= 0:
        raise ValueError("Tinggi badan harus lebih dari nol.")

    hasil["jenis_kelamin"] = data["jenis_kelamin"]

    return pd.DataFrame([hasil], columns=FITUR)


def main():

    if not MODEL_FILE.exists():
        raise FileNotFoundError(
            f"Model tidak ditemukan: {MODEL_FILE}"
        )

    # Membaca JSON dari standard input.
    data = json.load(sys.stdin)

    input_model = siapkan_input(data)

    model = joblib.load(MODEL_FILE)

    prediksi = model.predict(input_model)[0]
    probabilitas = model.predict_proba(input_model)[0]

    hasil = {
        "status": "success",
        "prediction": str(prediksi),
        "probabilities": {
            str(kelas): round(float(nilai), 6)
            for kelas, nilai in zip(
                model.classes_,
                probabilitas
            )
        },
        "model": "Decision Tree Simulation V2",
        "dataset_type": "synthetic"
    }

    print(json.dumps(hasil, ensure_ascii=False))


if __name__ == "__main__":

    try:
        main()

    except Exception as error:

        print(
            json.dumps({
                "status": "error",
                "message": str(error)
            }),
            file=sys.stdout
        )

        sys.exit(1)
