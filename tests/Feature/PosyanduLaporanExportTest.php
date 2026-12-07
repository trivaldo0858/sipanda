<?php

namespace Tests\Feature;

use App\Exports\LaporanBulananExport;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class PosyanduLaporanExportTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('anak', function (Blueprint $table) {
            $table->string('nik_anak')->primary();
            $table->unsignedBigInteger('id_posyandu');
            $table->string('nama_anak');
            $table->date('tgl_lahir')->nullable();
            $table->string('jenis_kelamin', 1)->nullable();
            $table->timestamps();
        });

        Schema::create('pemeriksaan', function (Blueprint $table) {
            $table->id('id_periksa');
            $table->string('nik_anak');
            $table->unsignedBigInteger('id_posyandu');
            $table->date('tgl_periksa');
            $table->decimal('berat_badan', 5, 2)->nullable();
            $table->decimal('tinggi_badan', 5, 2)->nullable();
            $table->decimal('lingkar_kepala', 5, 2)->nullable();
            $table->timestamps();
        });

        Schema::create('jenis_vaksin', function (Blueprint $table) {
            $table->unsignedBigInteger('id_vaksin')->primary();
            $table->string('nama_vaksin');
        });

        Schema::create('imunisasi', function (Blueprint $table) {
            $table->id('id_imunisasi');
            $table->string('nik_anak');
            $table->unsignedBigInteger('id_vaksin');
            $table->unsignedInteger('urutan_dosis')->nullable();
            $table->date('tgl_pemberian');
            $table->timestamps();
        });

        Schema::create('jadwal_posyandu', function (Blueprint $table) {
            $table->id('id_jadwal');
            $table->unsignedBigInteger('id_posyandu');
            $table->date('tgl_kegiatan');
            $table->string('lokasi');
            $table->text('agenda')->nullable();
            $table->timestamps();
        });

        DB::table('anak')->insert([
            [
                'nik_anak' => '3212085001060003',
                'id_posyandu' => 7,
                'nama_anak' => 'Alya',
                'tgl_lahir' => '2024-01-02',
                'jenis_kelamin' => 'P',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'nik_anak' => '3212085001060004',
                'id_posyandu' => 7,
                'nama_anak' => 'Bima',
                'tgl_lahir' => '2023-08-03',
                'jenis_kelamin' => 'L',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'nik_anak' => '3212085001060005',
                'id_posyandu' => 8,
                'nama_anak' => 'Anak Unit Lain',
                'tgl_lahir' => '2024-04-05',
                'jenis_kelamin' => 'P',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        DB::table('pemeriksaan')->insert([
            [
                'nik_anak' => '3212085001060003',
                'id_posyandu' => 7,
                'tgl_periksa' => '2026-05-12',
                'berat_badan' => 12.5,
                'tinggi_badan' => 90,
                'lingkar_kepala' => 47,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'nik_anak' => '3212085001060004',
                'id_posyandu' => 7,
                'tgl_periksa' => '2026-04-12',
                'berat_badan' => 11,
                'tinggi_badan' => 87,
                'lingkar_kepala' => 46,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        DB::table('jenis_vaksin')->insert([
            'id_vaksin' => 1,
            'nama_vaksin' => 'BCG',
        ]);

        DB::table('imunisasi')->insert([
            'nik_anak' => '3212085001060003',
            'id_vaksin' => 1,
            'urutan_dosis' => 1,
            'tgl_pemberian' => '2026-05-13',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('jadwal_posyandu')->insert([
            'id_posyandu' => 7,
            'tgl_kegiatan' => '2026-05-20',
            'lokasi' => 'Balai Desa',
            'agenda' => 'Penimbangan',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function requireZipArchive(): void
    {
        if (! class_exists(\ZipArchive::class)) {
            $this->markTestSkipped('The PHP zip extension is required to inspect XLSX output.');
        }
    }

    public function test_excel_download_contains_scoped_monthly_report_sheets_and_preserves_nik(): void
    {
        $this->requireZipArchive();

        $contents = Excel::raw(
            new LaporanBulananExport(
                7,
                Carbon::parse('2026-05-01'),
                Carbon::parse('2026-05-31'),
                'Posyandu Melon'
            ),
            \Maatwebsite\Excel\Excel::XLSX
        );

        $this->assertStringStartsWith('PK', $contents);

        $path = tempnam(sys_get_temp_dir(), 'posyandu-report-');

        try {
            file_put_contents($path, $contents);
            $workbook = IOFactory::load($path);

            $this->assertSame(
                ['Ringkasan', 'Pemeriksaan', 'Imunisasi', 'Jadwal Posyandu'],
                array_map(fn ($sheet) => $sheet->getTitle(), $workbook->getAllSheets())
            );
            $this->assertEquals(2, $workbook->getSheet(0)->getCell('B4')->getValue());
            $this->assertEquals(1, $workbook->getSheet(0)->getCell('B5')->getValue());
            $this->assertEquals(1, $workbook->getSheet(0)->getCell('B6')->getValue());
            $this->assertEquals(1, $workbook->getSheet(0)->getCell('B7')->getValue());
            $this->assertEquals(1, $workbook->getSheet(0)->getCell('B8')->getValue());
            $this->assertSame('3212085001060003', $workbook->getSheet(1)->getCell('B2')->getValue());
            $this->assertSame(DataType::TYPE_STRING, $workbook->getSheet(1)->getCell('B2')->getDataType());
            $this->assertSame('Alya', $workbook->getSheet(2)->getCell('B2')->getValue());
            $this->assertSame('3212085001060003', $workbook->getSheet(2)->getCell('C2')->getValue());
            $this->assertSame('Dosis ke-1', $workbook->getSheet(2)->getCell('E2')->getValue());
            $this->assertSame(DataType::TYPE_STRING, $workbook->getSheet(2)->getCell('C2')->getDataType());
            $this->assertSame(2, $workbook->getSheet(1)->getHighestRow());
            $this->assertSame(2, $workbook->getSheet(2)->getHighestRow());
            $this->assertSame(2, $workbook->getSheet(3)->getHighestRow());
        } finally {
            if (file_exists($path)) {
                unlink($path);
            }
        }
    }

    public function test_empty_monthly_sheets_include_their_empty_state(): void
    {
        $this->requireZipArchive();

        DB::table('pemeriksaan')->delete();
        DB::table('imunisasi')->delete();
        DB::table('jadwal_posyandu')->delete();

        $contents = Excel::raw(
            new LaporanBulananExport(
                7,
                Carbon::parse('2026-05-01'),
                Carbon::parse('2026-05-31'),
                'Posyandu Melon'
            ),
            \Maatwebsite\Excel\Excel::XLSX
        );
        $path = tempnam(sys_get_temp_dir(), 'posyandu-empty-report-');

        try {
            file_put_contents($path, $contents);
            $workbook = IOFactory::load($path);

            $this->assertSame(
                'Belum ada pemeriksaan tercatat pada periode ini.',
                $workbook->getSheet(1)->getCell('A2')->getValue()
            );
            $this->assertSame(
                'Belum ada imunisasi tercatat pada periode ini.',
                $workbook->getSheet(2)->getCell('A2')->getValue()
            );
            $this->assertSame(
                'Belum ada jadwal tercatat pada periode ini.',
                $workbook->getSheet(3)->getCell('A2')->getValue()
            );
        } finally {
            if (file_exists($path)) {
                unlink($path);
            }
        }
    }

    public function test_excel_download_respects_a_custom_date_range(): void
    {
        $this->requireZipArchive();

        $contents = Excel::raw(
            new LaporanBulananExport(
                7,
                Carbon::parse('2026-05-12'),
                Carbon::parse('2026-05-12'),
                'Posyandu Melon'
            ),
            \Maatwebsite\Excel\Excel::XLSX
        );
        $path = tempnam(sys_get_temp_dir(), 'posyandu-range-report-');

        try {
            file_put_contents($path, $contents);
            $workbook = IOFactory::load($path);

            $this->assertSame('12/05/2026 - 12/05/2026', $workbook->getSheet(0)->getCell('B3')->getValue());
            $this->assertEquals(1, $workbook->getSheet(0)->getCell('B5')->getValue());
            $this->assertEquals(0, $workbook->getSheet(0)->getCell('B7')->getValue());
            $this->assertSame(2, $workbook->getSheet(1)->getHighestRow());
            $this->assertSame('Belum ada imunisasi tercatat pada periode ini.', $workbook->getSheet(2)->getCell('A2')->getValue());
            $this->assertSame('Belum ada jadwal tercatat pada periode ini.', $workbook->getSheet(3)->getCell('A2')->getValue());
        } finally {
            if (file_exists($path)) {
                unlink($path);
            }
        }
    }
}
