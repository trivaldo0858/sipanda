<?php

namespace App\Exports;

use App\Models\Imunisasi;
use App\Models\Laporan;
use App\Models\Pemeriksaan;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class LaporanExport implements WithMultipleSheets
{
    public function __construct(
        private Laporan $laporan,
        private array $posyanduIds
    ) {
    }

    public function sheets(): array
    {
        return [
            new RingkasanSheet($this->laporan, $this->posyanduIds),
            new PemeriksaanSheet($this->laporan, $this->posyanduIds),
            new ImunisasiSheet($this->laporan, $this->posyanduIds),
        ];
    }
}

abstract class BaseLaporanSheet
{
    protected array $posyanduIds;

    public function __construct(
        protected Laporan $laporan,
        array $posyanduIds
    ) {
        $this->posyanduIds = array_values(
            array_unique(
                array_map('intval', $posyanduIds)
            )
        );
    }

    protected function namaPosyandu(): string
    {
        if ($this->laporan->id_posyandu !== null) {
            return $this->laporan->posyandu?->nama_posyandu ?? '-';
        }

        return 'Seluruh Posyandu dalam Wilayah';
    }

    protected function gayaHeader($sheet, string $range, string $warna): void
    {
        $sheet->getStyle($range)->applyFromArray([
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF'],
                'size' => 11,
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => $warna],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);
    }

    protected function gayaBorder($sheet, string $range): void
    {
        $sheet->getStyle($range)->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => 'BDC3C7'],
                ],
            ],
        ]);
    }
}

class RingkasanSheet extends BaseLaporanSheet implements FromCollection, WithTitle, WithHeadings, ShouldAutoSize, WithEvents
{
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
        $awal = $this->laporan->periode_awal;
        $akhir = $this->laporan->periode_akhir;

        $p = Pemeriksaan::whereBetween('tgl_periksa', [$awal, $akhir])
            ->whereIn('id_posyandu', $this->posyanduIds)
            ->get();

        $i = Imunisasi::whereBetween('tgl_pemberian', [$awal, $akhir])
            ->whereHas('anak', fn($q) => $q->whereIn(
                'id_posyandu',
                $this->posyanduIds
            ))
            ->get();

        $rataBB = $p->whereNotNull('berat_badan')->avg('berat_badan');
        $rataTB = $p->whereNotNull('tinggi_badan')->avg('tinggi_badan');

        return collect([
            ['Nama Posyandu', $this->namaPosyandu()],
            [
                'Nama Petugas',
                $this->laporan->pengguna?->bidan?->nama_bidan
                ?? ($this->laporan->pengguna?->username ?? '-'),
            ],
            ['Jenis Laporan', $this->laporan->jenis_laporan],
            ['Periode Awal', $awal->format('d/m/Y')],
            ['Periode Akhir', $akhir->format('d/m/Y')],
            ['Tanggal Cetak', $this->laporan->tgl_cetak->format('d/m/Y')],
            ['', ''],
            ['REKAPITULASI PEMERIKSAAN', ''],
            ['Total Pemeriksaan', $p->count()],
            ['Total Anak Diperiksa', $p->pluck('nik_anak')->unique()->count()],
            ['Rata-rata Berat Badan', $rataBB !== null ? round($rataBB, 2) . ' kg' : '-'],
            ['Rata-rata Tinggi Badan', $rataTB !== null ? round($rataTB, 2) . ' cm' : '-'],
            ['', ''],
            ['REKAPITULASI IMUNISASI', ''],
            ['Total Imunisasi', $i->count()],
            ['Total Anak Diimunisasi', $i->pluck('nik_anak')->unique()->count()],
        ]);
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $e) {
                $s = $e->sheet;

                $this->gayaHeader($s, 'A1:B1', '1B4F72');

                foreach ([8, 14] as $r) {
                    $this->gayaHeader($s, "A{$r}:B{$r}", '2E86AB');
                }

                for ($i = 2; $i <= 16; $i++) {
                    if ($i % 2 === 0) {
                        $s->getStyle("A{$i}:B{$i}")->applyFromArray([
                            'fill' => [
                                'fillType' => Fill::FILL_SOLID,
                                'startColor' => ['rgb' => 'EBF5FB'],
                            ],
                        ]);
                    }
                }

                $this->gayaBorder($s, 'A1:B16');

                $s->getColumnDimension('A')->setWidth(30);
                $s->getColumnDimension('B')->setWidth(35);
            },
        ];
    }
}

class PemeriksaanSheet extends BaseLaporanSheet implements FromCollection, WithTitle, WithHeadings, ShouldAutoSize, WithEvents
{
    public function title(): string
    {
        return 'Data Pemeriksaan';
    }

    public function headings(): array
    {
        return [
            'No',
            'Nama Anak',
            'Nama Ibu',
            'Tanggal Periksa',
            'BB (kg)',
            'TB (cm)',
            'LK (cm)',
            'Posyandu',
        ];
    }

    public function collection()
    {
        return Pemeriksaan::whereBetween('tgl_periksa', [
            $this->laporan->periode_awal,
            $this->laporan->periode_akhir,
        ])
            ->whereIn('id_posyandu', $this->posyanduIds)
            ->with(['anak', 'posyandu'])
            ->orderBy('tgl_periksa')
            ->get()
            ->map(function ($p, $i) {
                return [
                    $i + 1,
                    $p->anak?->nama_anak ?? '-',
                    $p->anak?->nama_ibu ?? '-',
                    $p->tgl_periksa?->format('d/m/Y') ?? '-',
                    $p->berat_badan !== null ? number_format($p->berat_badan, 2) : '-',
                    $p->tinggi_badan !== null ? number_format($p->tinggi_badan, 2) : '-',
                    $p->lingkar_kepala !== null ? number_format($p->lingkar_kepala, 2) : '-',
                    $p->posyandu?->nama_posyandu ?? '-',
                ];
            });
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $e) {
                $s = $e->sheet;
                $lr = $s->getHighestRow();

                $s->insertNewRowBefore(1, 1);
                $s->mergeCells('A1:H1');
                $s->setCellValue('A1', 'DATA PEMERIKSAAN POSYANDU');

                $this->gayaHeader($s, 'A1:H1', '0D47A1');
                $s->getStyle('A1')->getFont()->setSize(13);
                $s->getRowDimension(1)->setRowHeight(28);

                $this->gayaHeader($s, 'A2:H2', '1B4F72');
                $s->getRowDimension(2)->setRowHeight(22);

                for ($i = 3; $i <= $lr + 1; $i++) {
                    if ($i % 2 === 1) {
                        $s->getStyle("A{$i}:H{$i}")->applyFromArray([
                            'fill' => [
                                'fillType' => Fill::FILL_SOLID,
                                'startColor' => ['rgb' => 'EBF5FB'],
                            ],
                        ]);
                    }
                }

                $this->gayaBorder($s, 'A1:H' . ($lr + 1));

                $s->getStyle('A3:A' . ($lr + 1))
                    ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                $s->getStyle('D3:D' . ($lr + 1))
                    ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            },
        ];
    }
}

class ImunisasiSheet extends BaseLaporanSheet implements FromCollection, WithTitle, WithHeadings, ShouldAutoSize, WithEvents
{
    public function title(): string
    {
        return 'Data Imunisasi';
    }

    public function headings(): array
    {
        return [
            'No',
            'Nama Anak',
            'Nama Ibu',
            'Nama Vaksin',
            'Tanggal Pemberian',
            'Nama Bidan',
            'Catatan',
            'Posyandu',
        ];
    }

    public function collection()
    {
        return Imunisasi::whereBetween('tgl_pemberian', [
            $this->laporan->periode_awal,
            $this->laporan->periode_akhir,
        ])
            ->whereHas('anak', fn($q) => $q->whereIn(
                'id_posyandu',
                $this->posyanduIds
            ))
            ->with(['anak', 'jenisVaksin', 'bidan'])
            ->orderBy('tgl_pemberian')
            ->get()
            ->map(function ($item, $idx) {
                return [
                    $idx + 1,
                    $item->anak?->nama_anak ?? '-',
                    $item->anak?->nama_ibu ?? '-',
                    $item->jenisVaksin?->nama_vaksin ?? '-',
                    $item->tgl_pemberian?->format('d/m/Y') ?? '-',
                    $item->bidan?->nama_bidan ?? '-',
                    $item->catatan ?? '-',
                    $item->anak?->posyandu?->nama_posyandu ?? '-',
                ];
            });
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $e) {
                $s = $e->sheet;
                $lr = $s->getHighestRow();

                $s->insertNewRowBefore(1, 1);
                $s->mergeCells('A1:H1');
                $s->setCellValue('A1', 'DATA IMUNISASI POSYANDU');

                $this->gayaHeader($s, 'A1:H1', '4A148C');
                $s->getStyle('A1')->getFont()->setSize(13);
                $s->getRowDimension(1)->setRowHeight(28);

                $this->gayaHeader($s, 'A2:H2', '1B4F72');
                $s->getRowDimension(2)->setRowHeight(22);

                for ($i = 3; $i <= $lr + 1; $i++) {
                    if ($i % 2 === 1) {
                        $s->getStyle("A{$i}:H{$i}")->applyFromArray([
                            'fill' => [
                                'fillType' => Fill::FILL_SOLID,
                                'startColor' => ['rgb' => 'F3E5F5'],
                            ],
                        ]);
                    }
                }

                $this->gayaBorder($s, 'A1:H' . ($lr + 1));

                $s->getStyle('A3:A' . ($lr + 1))
                    ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                $s->getStyle('E3:E' . ($lr + 1))
                    ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            },
        ];
    }
}
