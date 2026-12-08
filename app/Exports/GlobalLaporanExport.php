<?php

namespace App\Exports;

use App\Models\Pemeriksaan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;

class GlobalLaporanExport implements WithMultipleSheets
{
    public function __construct(
        private readonly Collection $rekapitulasi,
        private readonly array $filters
    ) {}

    public function sheets(): array
    {
        return [
            new RekapitulasiPosyanduSheet($this->rekapitulasi),
            new RincianPemeriksaanSheet($this->filters),
        ];
    }
}

class RekapitulasiPosyanduSheet extends DefaultValueBinder implements FromCollection, WithHeadings, WithMapping, WithTitle
{
    public function __construct(private readonly Collection $rekapitulasi) {}

    public function title(): string
    {
        return 'Rekapitulasi Posyandu';
    }

    public function headings(): array
    {
        return [
            'Nama Posyandu',
            'Wilayah',
            'Alamat',
            'Jumlah Balita',
            'Jumlah Pemeriksaan',
            'Status Gizi Belum Tercatat',
            'Jumlah Imunisasi',
        ];
    }

    public function collection()
    {
        return $this->rekapitulasi;
    }

    public function map($row): array
    {
        return [
            $row['nama_posyandu'],
            $row['wilayah'],
            $row['alamat'],
            $row['jumlah_anak'],
            $row['jumlah_pemeriksaan'],
            $row['status_gizi_belum_tercatat'],
            $row['jumlah_imunisasi'],
        ];
    }
}

class RincianPemeriksaanSheet extends DefaultValueBinder implements FromQuery, WithHeadings, WithMapping, WithTitle, WithCustomValueBinder
{
    public function __construct(private readonly array $filters) {}

    public function title(): string
    {
        return 'Rincian Pemeriksaan';
    }

    public function headings(): array
    {
        return [
            'Tanggal Periksa',
            'Nama Posyandu',
            'Nama Anak',
            'NIK Anak',
            'Berat Badan (kg)',
            'Tinggi Badan (cm)',
            'Status Gizi',
            'Catatan',
        ];
    }

    public function query(): Builder
    {
        return Pemeriksaan::query()
            ->with(['posyandu', 'anak'])
            ->when($this->filters['id_posyandu'] ?? null, fn ($query, $id) => $query->where('id_posyandu', $id))
            ->when($this->filters['bulan'] ?? null, fn ($query, $month) => $query->whereMonth('tgl_periksa', $month))
            ->when($this->filters['tahun'] ?? null, fn ($query, $year) => $query->whereYear('tgl_periksa', $year))
            ->orderBy('tgl_periksa')
            ->orderBy('id_periksa');
    }

    public function map($pemeriksaan): array
    {
        return [
            $pemeriksaan->tgl_periksa?->format('d/m/Y') ?? '-',
            $pemeriksaan->posyandu?->nama_posyandu ?? '-',
            $pemeriksaan->anak?->nama_anak ?? '-',
            $pemeriksaan->nik_anak,
            $pemeriksaan->berat_badan,
            $pemeriksaan->tinggi_badan,
            'Belum tercatat',
            $pemeriksaan->keluhan ?: '-',
        ];
    }

    public function bindValue(Cell $cell, $value)
    {
        if ($cell->getColumn() === 'D' && $cell->getRow() > 1 && is_string($value)) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);

            return true;
        }

        return parent::bindValue($cell, $value);
    }
}
