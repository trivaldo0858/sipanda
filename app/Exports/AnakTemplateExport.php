<?php

namespace App\Exports;

use DateTimeInterface;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class AnakTemplateExport extends DefaultValueBinder implements
    FromArray,
    ShouldAutoSize,
    WithColumnFormatting,
    WithCustomValueBinder,
    WithStyles
{
    private array $rows = [];

    public function __construct(iterable $anak)
    {
        $this->rows = [
            [
                'NIK_ANAK',
                'NAMA_ANAK',
                'TGL_LAHIR',
                'JENIS_KELAMIN',
                'NAMA_AYAH',
                'NAMA_IBU',
                'ALAMAT',
                'TGL_PERIKSA',
                'BERAT_BADAN',
                'TINGGI_BADAN',
                'LINGKAR_KEPALA',
                'KELUHAN',
            ],
            [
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
            ],
        ];

        foreach ($anak as $item) {
            $this->rows[] = [
                (string) $item->nik_anak,
                $item->nama_anak ?? '',
                $this->formatTanggal($item->tgl_lahir),
                $item->jenis_kelamin ?? '',
                $item->nama_ayah ?? '',
                $item->nama_ibu ?? '',
                $item->alamat ?? '',
                '',
                '',
                '',
                '',
                '',
            ];
        }
    }

    public function array(): array
    {
        return $this->rows;
    }

    /**
     * Memastikan seluruh nilai pada kolom NIK menjadi teks.
     */
    public function bindValue(Cell $cell, mixed $value): bool
    {
        if ($cell->getColumn() === 'A' && $value !== null) {
            $cell->setValueExplicit(
                (string) $value,
                DataType::TYPE_STRING
            );

            return true;
        }

        return parent::bindValue($cell, $value);
    }

    public function columnFormats(): array
    {
        return [
            'A' => '@',
            'C' => '@',
            'H' => '@',
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        $lastRow = max(2, $sheet->getHighestRow());

        // Header tabel.
        $sheet->getStyle('A1:L1')->applyFromArray([
            'font' => [
                'bold' => true,
                'color' => [
                    'rgb' => 'FFFFFF',
                ],
                'size' => 10,
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => [
                    'rgb' => '4472C4',
                ],
            ],
            'alignment' => [
                'horizontal' => 'center',
                'vertical' => 'center',
                'wrapText' => true,
            ],
        ]);

        // Baris contoh.
        $sheet->getStyle('A2:L2')->applyFromArray([
            'font' => [
                'color' => [
                    'rgb' => '000000',
                ],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => [
                    'rgb' => 'BDD7EE',
                ],
            ],
            'alignment' => [
                'vertical' => 'center',
                'wrapText' => true,
            ],
        ]);

        // Garis seluruh tabel.
        $sheet->getStyle("A1:L{$lastRow}")->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => [
                        'rgb' => '000000',
                    ],
                ],
            ],
        ]);

        // Format NIK sebagai teks.
        $sheet->getStyle("A2:A{$lastRow}")
            ->getNumberFormat()
            ->setFormatCode('@');

        // Tinggi baris.
        $sheet->getRowDimension(1)->setRowHeight(34);
        $sheet->getRowDimension(2)->setRowHeight(22);

        // Posisi teks.
        $sheet->getStyle("A2:L{$lastRow}")
            ->getAlignment()
            ->setVertical('center');

        // Lebar minimum kolom agar judul mudah dibaca.
        $widths = [
            'A' => 22,
            'B' => 22,
            'C' => 16,
            'D' => 17,
            'E' => 22,
            'F' => 22,
            'G' => 24,
            'H' => 20,
            'I' => 15,
            'J' => 15,
            'K' => 18,
            'L' => 25,
        ];

        foreach ($widths as $column => $width) {
            $sheet->getColumnDimension($column)->setWidth($width);
        }

        // Bekukan baris judul.
        $sheet->freezePane('A2');

        return [];
    }

    private function formatTanggal($tanggal): string
    {
        if (empty($tanggal)) {
            return '';
        }

        if ($tanggal instanceof DateTimeInterface) {
            return $tanggal->format('Y-m-d');
        }

        try {
            $timestamp = strtotime((string) $tanggal);

            return $timestamp !== false
                ? date('Y-m-d', $timestamp)
                : '';
        } catch (\Throwable $e) {
            return '';
        }
    }
}
