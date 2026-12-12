<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;

class AnakTemplateExport implements FromArray, ShouldAutoSize, WithColumnFormatting
{

    public function array(): array
    {
        $rows = [];

        // Baris 1: Judul dan petunjuk
        $rows[] = [
            'TEMPLATE IMPORT DATA ANAK DAN PEMERIKSAAN. Isi kolom H-L untuk pemeriksaan. Data anak baru wajib dilengkapi seluruh identitas dan data pemeriksaannya.',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
        ];

        // Baris 2: Header 12 kolom
        $rows[] = [
            'nik_anak',
            'nama_anak',
            'tgl_lahir',
            'jenis_kelamin',
            'nama_ayah',
            'nama_ibu',
            'alamat',
            'tgl_periksa',
            'berat_badan',
            'tinggi_badan',
            'lingkar_kepala',
            'keluhan',
        ];

        // Baris 3: Data contoh
        $rows[] = [
            '0000000000000000',
            'CONTOH ANAK',
            '2024-12-30',
            'L',
            'CONTOH AYAH',
            'CONTOH IBU',
            'CONTOH ALAMAT',
            '2026-01-15',
            '10',
            '75',
            '45',
            'Contoh keluhan',
        ];

        // Baris 4 dan seterusnya: Data anak dari database
        foreach ($this->anakData as $anak) {
            $rows[] = [
                $anak['nik_anak'] ?? '',
                $anak['nama_anak'] ?? '',
                $anak['tgl_lahir'] ?? '',
                $anak['jenis_kelamin'] ?? '',
                $anak['nama_ayah'] ?? '',
                $anak['nama_ibu'] ?? '',
                $anak['alamat'] ?? '',
                '',
                '',
                '',
                '',
                '',
            ];
        }

        // Sediakan satu baris kosong untuk input anak baru
        $rows[] = ['', '', '', '', '', '', '', '', '', '', '', ''];

        return $rows;
    }

    public function columnFormats(): array
    {
        return [
            'A' => '@',    // nik_anak: format text, jangan ubah format otomatis
            'B' => '@',    // nama_anak: format text
            'C' => '@',    // tgl_lahir: format text (tanggal)
            'D' => '@',    // jenis_kelamin: format text
            'E' => '@',    // nama_ayah: format text
            'F' => '@',    // nama_ibu: format text
            'G' => '@',    // alamat: format text
            'H' => '@',    // tgl_periksa: format text (tanggal)
            'I' => '@',    // berat_badan: format text (angka)
            'J' => '@',    // tinggi_badan: format text (angka)
            'K' => '@',    // lingkar_kepala: format text (angka)
            'L' => '@',    // keluhan: format text
        ];

    }

    public function __construct(private array $anakData = [])
    {
    }
}