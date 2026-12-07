<?php

namespace App\Exports;

use App\Models\Anak;
use App\Models\Imunisasi;
use App\Models\JadwalPosyandu;
use App\Models\Pemeriksaan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\DefaultValueBinder;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class LaporanBulananExport implements WithMultipleSheets
{
    public function __construct(
        private readonly int|string $idPosyandu,
        private readonly Carbon $periodeAwal,
        private readonly Carbon $periodeAkhir,
        private readonly string $namaPosyandu
    ) {}

    public function sheets(): array
    {
        return [
            new RingkasanLaporanSheet($this->idPosyandu, $this->periodeAwal, $this->periodeAkhir, $this->namaPosyandu),
            new PemeriksaanLaporanSheet($this->idPosyandu, $this->periodeAwal, $this->periodeAkhir),
            new ImunisasiLaporanSheet($this->idPosyandu, $this->periodeAwal, $this->periodeAkhir),
            new JadwalLaporanSheet($this->idPosyandu, $this->periodeAwal, $this->periodeAkhir),
        ];
    }
}

abstract class TextValueBinder extends DefaultValueBinder implements ShouldAutoSize, WithCustomValueBinder, WithEvents
{
    public function bindValue(Cell $cell, $value)
    {
        if ($cell->getRow() > 1 && is_string($value)) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);

            return true;
        }

        return parent::bindValue($cell, $value);
    }

    protected function emptyMessage(): ?string
    {
        return null;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $sheet = $event->sheet->getDelegate();
                $lastColumn = $sheet->getHighestColumn();
                $lastRow = $sheet->getHighestRow();
                $emptyMessage = $this->emptyMessage();
                $hasNoData = $lastRow === 1 && $emptyMessage !== null;

                if ($hasNoData) {
                    $sheet->mergeCells("A2:{$lastColumn}2");
                    $sheet->setCellValue('A2', $emptyMessage);
                    $lastRow = 2;
                }

                $sheet->freezePane('A2');
                if (! $hasNoData) {
                    $sheet->setAutoFilter("A1:{$lastColumn}{$lastRow}");
                }
                $sheet->getRowDimension(1)->setRowHeight(28);
                $sheet->getStyle("A1:{$lastColumn}1")->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => '155DFC'],
                    ],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical' => Alignment::VERTICAL_CENTER,
                        'wrapText' => true,
                    ],
                ]);
                if ($hasNoData) {
                    $sheet->getStyle("A2:{$lastColumn}2")->getAlignment()->setWrapText(true);
                }
                $sheet->getStyle("A1:{$lastColumn}{$lastRow}")->applyFromArray([
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color' => ['rgb' => 'E2E8F0'],
                        ],
                    ],
                ]);

                for ($row = 2; $row <= $lastRow; $row += 2) {
                    $sheet->getStyle("A{$row}:{$lastColumn}{$row}")->applyFromArray([
                        'fill' => [
                            'fillType' => Fill::FILL_SOLID,
                            'startColor' => ['rgb' => 'F8FAFC'],
                        ],
                    ]);
                }
            },
        ];
    }
}

class RingkasanLaporanSheet extends TextValueBinder implements FromCollection, WithHeadings, WithTitle
{
    public function __construct(
        private readonly int|string $idPosyandu,
        private readonly Carbon $periodeAwal,
        private readonly Carbon $periodeAkhir,
        private readonly string $namaPosyandu
    ) {}

    public function title(): string
    {
        return 'Ringkasan';
    }

    public function headings(): array
    {
        return ['Keterangan', 'Nilai'];
    }

    public function collection()
    {
        $pemeriksaan = Pemeriksaan::where('id_posyandu', $this->idPosyandu)
            ->whereBetween('tgl_periksa', [
                $this->periodeAwal->toDateString(),
                $this->periodeAkhir->toDateString(),
            ]);

        return collect([
            ['Nama Posyandu', $this->namaPosyandu],
            ['Periode', $this->periodeAwal->format('d/m/Y').' - '.$this->periodeAkhir->format('d/m/Y')],
            ['Balita terdaftar', Anak::where('id_posyandu', $this->idPosyandu)->count()],
            ['Pemeriksaan tercatat', (clone $pemeriksaan)->count()],
            ['Balita diperiksa', (clone $pemeriksaan)->distinct()->count('nik_anak')],
            ['Imunisasi tercatat', Imunisasi::whereBetween('tgl_pemberian', [
                $this->periodeAwal->toDateString(),
                $this->periodeAkhir->toDateString(),
            ])
                ->whereHas('anak', fn ($query) => $query->where('id_posyandu', $this->idPosyandu))
                ->count()],
            ['Jadwal Posyandu', JadwalPosyandu::where('id_posyandu', $this->idPosyandu)
                ->whereBetween('tgl_kegiatan', [
                    $this->periodeAwal->toDateString(),
                    $this->periodeAkhir->toDateString(),
                ])
                ->count()],
        ]);
    }
}

class PemeriksaanLaporanSheet extends TextValueBinder implements FromQuery, WithHeadings, WithMapping, WithTitle
{
    public function __construct(
        private readonly int|string $idPosyandu,
        private readonly Carbon $periodeAwal,
        private readonly Carbon $periodeAkhir
    ) {}

    public function title(): string
    {
        return 'Pemeriksaan';
    }

    public function headings(): array
    {
        return ['Tanggal', 'NIK Anak', 'Nama Balita', 'BB (kg)', 'TB (cm)', 'LK (cm)'];
    }

    protected function emptyMessage(): ?string
    {
        return 'Belum ada pemeriksaan tercatat pada periode ini.';
    }

    public function query(): Builder
    {
        return Pemeriksaan::query()
            ->with('anak')
            ->where('id_posyandu', $this->idPosyandu)
            ->whereBetween('tgl_periksa', [
                $this->periodeAwal->toDateString(),
                $this->periodeAkhir->toDateString(),
            ])
            ->orderBy('tgl_periksa')
            ->orderBy('id_periksa');
    }

    public function map($pemeriksaan): array
    {
        return [
            $pemeriksaan->tgl_periksa?->format('d/m/Y') ?? '—',
            $pemeriksaan->nik_anak,
            $pemeriksaan->anak?->nama_anak ?? '—',
            $pemeriksaan->berat_badan,
            $pemeriksaan->tinggi_badan,
            $pemeriksaan->lingkar_kepala,
        ];
    }
}

class ImunisasiLaporanSheet extends TextValueBinder implements FromQuery, WithHeadings, WithMapping, WithTitle
{
    public function __construct(
        private readonly int|string $idPosyandu,
        private readonly Carbon $periodeAwal,
        private readonly Carbon $periodeAkhir
    ) {}

    public function title(): string
    {
        return 'Imunisasi';
    }

    public function headings(): array
    {
        return ['Tanggal Pemberian', 'Nama Anak', 'NIK Anak', 'Jenis Vaksin', 'Keterangan Dosis'];
    }

    protected function emptyMessage(): ?string
    {
        return 'Belum ada imunisasi tercatat pada periode ini.';
    }

    public function query(): Builder
    {
        return Imunisasi::query()
            ->with(['anak', 'jenisVaksin'])
            ->whereBetween('tgl_pemberian', [
                $this->periodeAwal->toDateString(),
                $this->periodeAkhir->toDateString(),
            ])
            ->whereHas('anak', fn ($query) => $query->where('id_posyandu', $this->idPosyandu))
            ->orderBy('tgl_pemberian')
            ->orderBy('id_imunisasi');
    }

    public function map($imunisasi): array
    {
        return [
            $imunisasi->tgl_pemberian?->format('d/m/Y') ?? '—',
            $imunisasi->anak?->nama_anak ?? '—',
            $imunisasi->nik_anak,
            $imunisasi->jenisVaksin?->nama_vaksin ?? '—',
            $imunisasi->urutan_dosis !== null
                ? 'Dosis ke-'.$imunisasi->urutan_dosis
                : '—',
        ];
    }
}

class JadwalLaporanSheet extends TextValueBinder implements FromQuery, WithHeadings, WithMapping, WithTitle
{
    public function __construct(
        private readonly int|string $idPosyandu,
        private readonly Carbon $periodeAwal,
        private readonly Carbon $periodeAkhir
    ) {}

    public function title(): string
    {
        return 'Jadwal Posyandu';
    }

    public function headings(): array
    {
        return ['Tanggal Kegiatan', 'Agenda', 'Lokasi'];
    }

    protected function emptyMessage(): ?string
    {
        return 'Belum ada jadwal tercatat pada periode ini.';
    }

    public function query(): Builder
    {
        return JadwalPosyandu::query()
            ->where('id_posyandu', $this->idPosyandu)
            ->whereBetween('tgl_kegiatan', [
                $this->periodeAwal->toDateString(),
                $this->periodeAkhir->toDateString(),
            ])
            ->orderBy('tgl_kegiatan')
            ->orderBy('id_jadwal');
    }

    public function map($jadwal): array
    {
        return [
            $jadwal->tgl_kegiatan?->format('d/m/Y') ?? '—',
            $jadwal->agenda ?? '—',
            $jadwal->lokasi,
        ];
    }
}
