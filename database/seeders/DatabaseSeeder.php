<?php

namespace Database\Seeders;

use App\Models\Bidan;
use App\Models\JenisVaksin;
use App\Models\Pengguna;
use App\Models\Posyandu;
use App\Models\Anak;
use App\Models\OrangTua;
use App\Models\Imunisasi;
use App\Models\Pemeriksaan;
use App\Models\JadwalPosyandu;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Super Admin
        $admin = Pengguna::where('username', 'superadmin')->first();

        if (!$admin) {
            Pengguna::create([
                'username' => 'superadmin',
                'password' => Hash::make('admin123'),
                'role' => 'SuperAdmin',
            ]);
        }

        // Data Posyandu
        $posyandu1 = Posyandu::updateOrCreate(
            ['nama_posyandu' => 'Posyandu Mawar'],
            [
                'kecamatan' => 'Lohbener',
                'desa_kelurahan' => 'Lohbener',
                'alamat' => 'Jl. Mawar No. 10',
                'kabupaten_kota' => 'Indramayu',
                'latitude' => -6.4050000,
                'longitude' => 108.2500000,
            ]
        );

        $posyandu2 = Posyandu::updateOrCreate(
            ['nama_posyandu' => 'Posyandu Melati'],
            [
                'kecamatan' => 'Sindang',
                'desa_kelurahan' => 'Sindang',
                'alamat' => 'Jl. Melati No. 5',
                'kabupaten_kota' => 'Indramayu',
                'latitude' => -6.3270000,
                'longitude' => 108.3250000,
            ]
        );
        // Akun Posyandu
        Pengguna::updateOrCreate(
            [
                'username' => 'posyandu_mawar',
            ],
            [
                'password' => Hash::make('mawar123'),
                'role' => 'Posyandu',
                'id_posyandu' => $posyandu1->id_posyandu,
                'id_posyandu_aktif' => $posyandu1->id_posyandu,
            ]
        );

        Pengguna::updateOrCreate(
            [
                'username' => 'posyandu_melati',
            ],
            [
                'password' => Hash::make('melati123'),
                'role' => 'Posyandu',
                'id_posyandu' => $posyandu2->id_posyandu,
                'id_posyandu_aktif' => $posyandu2->id_posyandu,
            ]
        );
        // Akun Bidan
        $bidanUser1 = Pengguna::updateOrCreate(
            ['username' => 'bidan_sari'],
            [
                'password' => Hash::make('password123'),
                'role' => 'Bidan',
                'id_posyandu' => $posyandu1->id_posyandu,
                'id_posyandu_aktif' => $posyandu1->id_posyandu,
            ]
        );

        Bidan::updateOrCreate(
            ['nip' => '199001012020012001'],
            [
                'id_user' => $bidanUser1->id_user,
                'nama_bidan' => 'Sari Dewi, A.Md.Keb',
                'no_telp' => '081234567890',
            ]
        );

        $bidanUser2 = Pengguna::updateOrCreate(
            ['username' => 'bidan_rina'],
            [
                'password' => Hash::make('password123'),
                'role' => 'Bidan',
                'id_posyandu' => $posyandu2->id_posyandu,
                'id_posyandu_aktif' => $posyandu2->id_posyandu,
            ]
        );

        Bidan::updateOrCreate(
            ['nip' => '199501012021012002'],
            [
                'id_user' => $bidanUser2->id_user,
                'nama_bidan' => 'Rina Susanti, A.Md.Keb',
                'no_telp' => '082345678901',
            ]
        );

        // Jenis Vaksin
        $vaksinList = [
            ['nama_vaksin' => 'BCG', 'deskripsi' => 'Vaksin tuberkulosis'],
            ['nama_vaksin' => 'Hepatitis B', 'deskripsi' => 'Vaksin Hepatitis B'],
            ['nama_vaksin' => 'DPT-HB-Hib', 'deskripsi' => 'Vaksin kombinasi'],
            ['nama_vaksin' => 'Polio', 'deskripsi' => 'Vaksin polio oral'],
            ['nama_vaksin' => 'Campak', 'deskripsi' => 'Vaksin campak rubela'],
            ['nama_vaksin' => 'IPV', 'deskripsi' => 'Vaksin polio suntik'],
        ];

        foreach ($vaksinList as $vaksin) {
            JenisVaksin::updateOrCreate(
                ['nama_vaksin' => $vaksin['nama_vaksin']],
                ['deskripsi' => $vaksin['deskripsi']]
            );
        }


        // Data Orang Tua dan Anak
        $dataKeluarga = [
            [
                'username' => 'ortu_andi',
                'nama_ibu' => 'Dewi Lestari',
                'nama_ayah' => 'Andi Saputra',
                'alamat' => 'Lohbener, Indramayu',
                'nik_anak' => '3212010101200001',
                'nama_anak' => 'Aisyah Putri',
                'tgl_lahir' => '2024-01-10',
                'jenis_kelamin' => 'P',
                'posyandu' => $posyandu1,
            ],
            [
                'username' => 'ortu_budi',
                'nama_ibu' => 'Siti Aminah',
                'nama_ayah' => 'Budi Santoso',
                'alamat' => 'Lohbener, Indramayu',
                'nik_anak' => '3212010202200002',
                'nama_anak' => 'Rizky Pratama',
                'tgl_lahir' => '2023-02-15',
                'jenis_kelamin' => 'L',
                'posyandu' => $posyandu1,
            ],
            [
                'username' => 'ortu_citra',
                'nama_ibu' => 'Citra Amelia',
                'nama_ayah' => 'Dedi Kurniawan',
                'alamat' => 'Sindang, Indramayu',
                'nik_anak' => '3212010303230003',
                'nama_anak' => 'Nadia Safitri',
                'tgl_lahir' => '2023-03-20',
                'jenis_kelamin' => 'P',
                'posyandu' => $posyandu2,
            ],
            [
                'username' => 'ortu_dina',
                'nama_ibu' => 'Dina Marlina',
                'nama_ayah' => 'Eko Firmansyah',
                'alamat' => 'Sindang, Indramayu',
                'nik_anak' => '3212010404240004',
                'nama_anak' => 'Fajar Ramadhan',
                'tgl_lahir' => '2024-04-05',
                'jenis_kelamin' => 'L',
                'posyandu' => $posyandu2,
            ],
            [
                'username' => 'ortu_eka',
                'nama_ibu' => 'Eka Wulandari',
                'nama_ayah' => 'Feri Setiawan',
                'alamat' => 'Lohbener, Indramayu',
                'nik_anak' => '3212010505250005',
                'nama_anak' => 'Zahra Khairunnisa',
                'tgl_lahir' => '2025-05-12',
                'jenis_kelamin' => 'P',
                'posyandu' => $posyandu1,
            ],
        ];

        foreach ($dataKeluarga as $keluarga) {
            $pengguna = Pengguna::updateOrCreate(
                ['username' => $keluarga['username']],
                [
                    'password' => Hash::make('ortu123'),
                    'role' => 'OrangTua',
                    'id_posyandu' => null,
                    'id_posyandu_aktif' => null,
                ]
            );

            OrangTua::updateOrCreate(
                ['id_user' => $pengguna->id_user],
                [
                    'nama_ibu' => $keluarga['nama_ibu'],
                    'nama_ayah' => $keluarga['nama_ayah'],
                    'alamat' => $keluarga['alamat'],
                ]
            );

            Anak::updateOrCreate(
                ['nik_anak' => $keluarga['nik_anak']],
                [
                    'id_user' => $pengguna->id_user,
                    'id_posyandu' => $keluarga['posyandu']->id_posyandu,
                    'nama_anak' => $keluarga['nama_anak'],
                    'tgl_lahir' => $keluarga['tgl_lahir'],
                    'jenis_kelamin' => $keluarga['jenis_kelamin'],
                ]
            );
        }

        // Data Imunisasi
        $dataImunisasi = [
            [
                'nik_anak' => '3212010101200001',
                'nip_bidan' => '199001012020012001',
                'nama_vaksin' => 'BCG',
                'urutan_dosis' => 1,
                'tgl_pemberian' => '2024-02-10',
            ],
            [
                'nik_anak' => '3212010202200002',
                'nip_bidan' => '199001012020012001',
                'nama_vaksin' => 'Polio',
                'urutan_dosis' => 1,
                'tgl_pemberian' => '2023-03-15',
            ],
            [
                'nik_anak' => '3212010303230003',
                'nip_bidan' => '199501012021012002',
                'nama_vaksin' => 'Hepatitis B',
                'urutan_dosis' => 1,
                'tgl_pemberian' => '2023-04-20',
            ],
            [
                'nik_anak' => '3212010404240004',
                'nip_bidan' => '199501012021012002',
                'nama_vaksin' => 'DPT-HB-Hib',
                'urutan_dosis' => 1,
                'tgl_pemberian' => '2024-05-05',
            ],
            [
                'nik_anak' => '3212010505250005',
                'nip_bidan' => '199001012020012001',
                'nama_vaksin' => 'BCG',
                'urutan_dosis' => 1,
                'tgl_pemberian' => '2025-06-12',
            ],
        ];

        foreach ($dataImunisasi as $data) {
            $vaksin = JenisVaksin::where(
                'nama_vaksin',
                $data['nama_vaksin']
            )->firstOrFail();

            Imunisasi::updateOrCreate(
                [
                    'nik_anak' => $data['nik_anak'],
                    'id_vaksin' => $vaksin->id_vaksin,
                    'urutan_dosis' => $data['urutan_dosis'],
                ],
                [
                    'nip_bidan' => $data['nip_bidan'],
                    'tgl_pemberian' => $data['tgl_pemberian'],
                ]
            );
        }
        // Data Pemeriksaan
        $dataPemeriksaan = [
            [
                'nik_anak' => '3212010101200001',
                'nip_bidan' => '199001012020012001',
                'id_posyandu' => $posyandu1->id_posyandu,
                'tgl_periksa' => '2026-11-20',
                'berat_badan' => 11.5,
                'tinggi_badan' => 85.0,
                'lingkar_kepala' => 47.0,
                'keluhan' => 'Tidak ada keluhan.',
                'status_validasi' => 'Disetujui',
                'catatan_validasi' => 'Data pemeriksaan telah diverifikasi.',
            ],
            [
                'nik_anak' => '3212010202200002',
                'nip_bidan' => '199001012020012001',
                'id_posyandu' => $posyandu1->id_posyandu,
                'tgl_periksa' => '2026-11-21',
                'berat_badan' => 13.0,
                'tinggi_badan' => 92.0,
                'lingkar_kepala' => 48.0,
                'keluhan' => 'Batuk ringan.',
                'status_validasi' => 'Menunggu',
                'catatan_validasi' => null,
            ],
            [
                'nik_anak' => '3212010303230003',
                'nip_bidan' => '199501012021012002',
                'id_posyandu' => $posyandu2->id_posyandu,
                'tgl_periksa' => '2026-11-22',
                'berat_badan' => 14.0,
                'tinggi_badan' => 96.0,
                'lingkar_kepala' => 49.0,
                'keluhan' => 'Tidak ada keluhan.',
                'status_validasi' => 'Disetujui',
                'catatan_validasi' => 'Data pemeriksaan telah diverifikasi.',
            ],
            [
                'nik_anak' => '3212010404240004',
                'nip_bidan' => '199501012021012002',
                'id_posyandu' => $posyandu2->id_posyandu,
                'tgl_periksa' => '2026-11-23',
                'berat_badan' => 12.0,
                'tinggi_badan' => 87.0,
                'lingkar_kepala' => 46.0,
                'keluhan' => 'Nafsu makan menurun.',
                'status_validasi' => 'Ditolak',
                'catatan_validasi' => 'Mohon periksa kembali kelengkapan data.',
            ],
            [
                'nik_anak' => '3212010505250005',
                'nip_bidan' => '199001012020012001',
                'id_posyandu' => $posyandu1->id_posyandu,
                'tgl_periksa' => '2026-11-24',
                'berat_badan' => 9.5,
                'tinggi_badan' => 76.0,
                'lingkar_kepala' => 45.0,
                'keluhan' => null,
                'status_validasi' => 'Menunggu',
                'catatan_validasi' => null,
            ],
        ];

        foreach ($dataPemeriksaan as $data) {
            Pemeriksaan::updateOrCreate(
                [
                    'nik_anak' => $data['nik_anak'],
                    'tgl_periksa' => $data['tgl_periksa'],
                ],
                $data
            );
        }
        // Data Jadwal Posyandu
        $dataJadwal = [
            [
                'id_posyandu' => $posyandu1->id_posyandu,
                'tgl_kegiatan' => '2026-12-15',
                'waktu' => '08:00:00',
                'lokasi' => 'Balai Desa Lohbener',
                'agenda' => 'Penimbangan, pengukuran tinggi badan, dan pemeriksaan kesehatan anak.',
            ],
            [
                'id_posyandu' => $posyandu1->id_posyandu,
                'tgl_kegiatan' => '2026-12-22',
                'waktu' => '08:00:00',
                'lokasi' => 'Balai Desa Lohbener',
                'agenda' => 'Pemberian imunisasi dan pemantauan pertumbuhan anak.',
            ],
            [
                'id_posyandu' => $posyandu2->id_posyandu,
                'tgl_kegiatan' => '2026-12-17',
                'waktu' => '09:00:00',
                'lokasi' => 'Balai Desa Sindang',
                'agenda' => 'Penimbangan dan pemeriksaan kesehatan anak.',
            ],
            [
                'id_posyandu' => $posyandu2->id_posyandu,
                'tgl_kegiatan' => '2026-12-24',
                'waktu' => '09:00:00',
                'lokasi' => 'Balai Desa Sindang',
                'agenda' => 'Pemberian imunisasi dan konsultasi kesehatan.',
            ],
        ];

        foreach ($dataJadwal as $data) {
            JadwalPosyandu::updateOrCreate(
                [
                    'id_posyandu' => $data['id_posyandu'],
                    'tgl_kegiatan' => $data['tgl_kegiatan'],
                ],
                $data
            );
        }

    }
}
