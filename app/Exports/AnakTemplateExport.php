<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;

class AnakTemplateExport implements FromArray, ShouldAutoSize, WithColumnFormatting, WithHeadings
{
    public function headings(): array
    {
        return [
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
    }

    public function array(): array
    {
        return [
            [
                '3201010101010001',
                'Contoh Nama Anak',
                '2024-01-15',
                'L',
                'Contoh Nama Ayah',
                'Contoh Nama Ibu',
                'Contoh Alamat Lengkap',
                today()->format('Y-m-d'),
                8.5,
                70.0,
                45.0,
                'Contoh catatan pemeriksaan',
            ]
        ];
    }

    public function columnFormats(): array
    {
        return [
            'A' => '@',
            'C' => '@',
            'D' => '@',
            'H' => '@',
        ];
    }
}
