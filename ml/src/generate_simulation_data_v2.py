
from pathlib import Path

import numpy as np
import pandas as pd


# ==================================================
# 1. KONFIGURASI
# ==================================================

ROOT_DIR = Path(__file__).resolve().parents[2]

OUTPUT_DIR = ROOT_DIR / "ml" / "data" / "simulation"

OUTPUT_FILE = OUTPUT_DIR / "dataset_simulasi_v2.csv"

JUMLAH_PER_KELAS = 30
JUMLAH_MAKS_PERCOBAAN = 20000

RANDOM_SEED = 42

rng = np.random.default_rng(RANDOM_SEED)

LABEL_VALID = ["rendah", "sedang", "tinggi"]


# ==================================================
# 2. MENENTUKAN LABEL TARGET
# ==================================================

def tentukan_label(haz_target: float) -> str:

    if haz_target >= -2:
        return "rendah"

    if haz_target >= -3:
        return "sedang"

    return "tinggi"


# ==================================================
# 3. MEMBUAT SATU SAMPEL
# ==================================================

def buat_sampel(nomor: int) -> dict:

    # Umur awal dan jarak menuju pemeriksaan berikutnya.
    umur_awal = int(rng.integers(180, 1722))
    jarak_target = int(rng.integers(75, 106))

    jenis_kelamin = rng.choice(["L", "P"])

    group_id = f"SIMV2-{nomor:04d}"

    # --------------------------------------------------
    # A. MEMBUAT KONDISI AWAL ANAK
    # --------------------------------------------------

    # HAZ awal dibuat secara independen dari HAZ target.
    haz_awal = rng.uniform(-4.3, 1.2)

    # Indeks lain dibentuk dari kondisi awal dan variasi acak.
    # Ini hanya pendekatan untuk simulasi teknis.
    waz = (
        0.45 * haz_awal
        + rng.normal(0.0, 0.9)
    )

    whz = (
        0.20 * haz_awal
        + 0.25 * waz
        + rng.normal(0.0, 0.8)
    )

    baz = (
        0.20 * haz_awal
        + 0.45 * waz
        + rng.normal(0.0, 0.8)
    )

    # --------------------------------------------------
    # B. MEMBUAT BERAT DAN TINGGI AWAL
    # --------------------------------------------------

    umur_bulan = umur_awal / 30.4375

    median_tinggi = (
        50
        + 2.0 * min(umur_bulan, 12)
        + 0.8 * max(umur_bulan - 12, 0)
    )

    simpangan_tinggi = median_tinggi * 0.03

    tinggi_badan = np.clip(
        median_tinggi + haz_awal * simpangan_tinggi,
        45,
        120
    )

    median_berat = (
        3.3
        + 0.55 * min(umur_bulan, 12)
        + 0.22 * max(umur_bulan - 12, 0)
    )

    berat_badan = np.clip(
        median_berat + waz * 1.2,
        2.5,
        30
    )

    # --------------------------------------------------
    # C. MEMBUAT RIWAYAT PEMERIKSAAN
    # --------------------------------------------------

    if rng.random() < 0.25:

        jarak_sebelumnya = np.nan
        perubahan_bb = np.nan
        perubahan_tb = np.nan
        perubahan_haz = np.nan

        # Anak tanpa riwayat menggunakan variasi
        # perubahan HAZ yang independen.
        perubahan_haz_mendatang = rng.normal(
            -0.03,
            0.22
        )

    else:

        jarak_sebelumnya = int(rng.integers(60, 181))

        perubahan_bb = rng.uniform(0.1, 0.8)
        perubahan_tb = rng.uniform(0.5, 2.2)

        # Perubahan HAZ pada riwayat sebelumnya.
        perubahan_haz = rng.normal(0.0, 0.20)

        # Sebagian kecil tren sebelumnya diteruskan
        # sebagai salah satu faktor perubahan berikutnya.
        rasio_interval = (
            jarak_target / jarak_sebelumnya
        )

        perubahan_haz_mendatang = (
            0.35 * perubahan_haz * rasio_interval
            + rng.normal(-0.03, 0.20)
        )

    # --------------------------------------------------
    # D. MENSIMULASIKAN PEMERIKSAAN TARGET
    # --------------------------------------------------

    haz_target = np.clip(
        haz_awal + perubahan_haz_mendatang,
        -5.5,
        3.0
    )

    # Label hanya ditentukan setelah HAZ target dihitung.
    label_risiko = tentukan_label(haz_target)

    # --------------------------------------------------
    # E. MENYUSUN DATA
    # --------------------------------------------------

    return {
        "group_id": group_id,

        "umur_hari_awal": umur_awal,
        "jenis_kelamin": jenis_kelamin,

        "berat_badan_awal_kg": round(
            float(berat_badan), 2
        ),

        "tinggi_badan_awal_cm": round(
            float(tinggi_badan), 2
        ),

        "haz_awal": round(float(haz_awal), 4),
        "waz_awal": round(float(waz), 4),
        "whz_awal": round(float(whz), 4),
        "baz_awal": round(float(baz), 4),

        "jarak_pemeriksaan_sebelumnya_hari": (
            jarak_sebelumnya
        ),

        "perubahan_berat_badan_kg": (
            round(float(perubahan_bb), 2)
            if pd.notna(perubahan_bb)
            else np.nan
        ),

        "perubahan_tinggi_badan_cm": (
            round(float(perubahan_tb), 2)
            if pd.notna(perubahan_tb)
            else np.nan
        ),

        "perubahan_haz": (
            round(float(perubahan_haz), 4)
            if pd.notna(perubahan_haz)
            else np.nan
        ),

        "jarak_hari_target": jarak_target,
        "haz_target": round(float(haz_target), 4),
        "label_risiko": label_risiko,
    }


# ==================================================
# 4. MEMBANGUN DATASET SEIMBANG
# ==================================================

def generate_dataset() -> pd.DataFrame:

    daftar_data = []

    jumlah_label = {
        label: 0
        for label in LABEL_VALID
    }

    print("Membuat data simulasi versi kedua...")

    for nomor in range(1, JUMLAH_MAKS_PERCOBAAN + 1):

        if all(
            jumlah_label[label] >= JUMLAH_PER_KELAS
            for label in LABEL_VALID
        ):
            break

        sampel = buat_sampel(nomor)

        label = sampel["label_risiko"]

        # Pemilihan berdasarkan label hanya digunakan
        # untuk menjaga jumlah sampel setiap kelas.
        if jumlah_label[label] < JUMLAH_PER_KELAS:

            daftar_data.append(sampel)
            jumlah_label[label] += 1

    if not all(
        jumlah_label[label] == JUMLAH_PER_KELAS
        for label in LABEL_VALID
    ):
        raise ValueError(
            "Jumlah sampel setiap kelas belum terpenuhi. "
            f"Distribusi: {jumlah_label}"
        )

    df = pd.DataFrame(daftar_data)

    df = df.sample(
        frac=1,
        random_state=RANDOM_SEED
    ).reset_index(drop=True)

    return df


# ==================================================
# 5. MENYIMPAN DATASET
# ==================================================

def main():

    print("=" * 55)
    print("POSYANDU-IN | SIMULATION DATA GENERATOR V2")
    print("=" * 55)

    df = generate_dataset()

    OUTPUT_DIR.mkdir(
        parents=True,
        exist_ok=True
    )

    df.to_csv(
        OUTPUT_FILE,
        index=False,
        encoding="utf-8-sig"
    )

    print("\nJumlah sampel:", len(df))
    print("Jumlah anak:", df["group_id"].nunique())

    print("\nDistribusi label:")
    print(df["label_risiko"].value_counts())

    print("\nJumlah nilai kosong:")
    print(df.isnull().sum())

    print("\nFile berhasil disimpan:")
    print(OUTPUT_FILE)

    print("\nGenerator simulasi V2 selesai.")
    print("=" * 55)


if __name__ == "__main__":

    try:
        main()

    except Exception as error:

        print("\nPEMBUATAN DATASET GAGAL")
        print(f"Penyebab: {error}")

        raise
