<?php

namespace Tests\Feature;

use App\Exports\GlobalLaporanExport;
use App\Models\Pengguna;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class SuperAdminGlobalLaporanTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        foreach (['imunisasi', 'pemeriksaan', 'anak', 'posyandu', 'pengguna'] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::create('pengguna', function (Blueprint $table) {
            $table->id('id_user');
            $table->string('username')->nullable();
            $table->string('password')->nullable();
            $table->string('role');
            $table->unsignedBigInteger('id_posyandu')->nullable();
            $table->unsignedBigInteger('id_posyandu_aktif')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('posyandu', function (Blueprint $table) {
            $table->id('id_posyandu');
            $table->string('nama_posyandu');
            $table->string('kecamatan')->nullable();
            $table->string('desa_kelurahan')->nullable();
            $table->text('alamat')->nullable();
            $table->string('kabupaten_kota')->nullable();
            $table->timestamps();
        });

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
            $table->text('keluhan')->nullable();
            $table->timestamps();
        });

        Schema::create('imunisasi', function (Blueprint $table) {
            $table->id('id_imunisasi');
            $table->string('nik_anak');
            $table->date('tgl_pemberian');
            $table->timestamps();
        });

        DB::table('pengguna')->insert([
            'id_user' => 1,
            'role' => 'SuperAdmin',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('posyandu')->insert([
            [
                'id_posyandu' => 7,
                'nama_posyandu' => 'Posyandu Mawar',
                'kecamatan' => 'Sliyeg',
                'desa_kelurahan' => 'Mekargading',
                'alamat' => 'Jl. Mawar',
                'kabupaten_kota' => 'Indramayu',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id_posyandu' => 8,
                'nama_posyandu' => 'Posyandu Melati',
                'kecamatan' => 'Jatibarang',
                'desa_kelurahan' => 'Jatibarang',
                'alamat' => 'Jl. Melati',
                'kabupaten_kota' => 'Indramayu',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
        DB::table('anak')->insert([
            [
                'nik_anak' => '3212085001060003',
                'id_posyandu' => 7,
                'nama_anak' => 'Alya',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'nik_anak' => '3212085001060004',
                'id_posyandu' => 8,
                'nama_anak' => 'Bima',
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
                'keluhan' => 'Sehat',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'nik_anak' => '3212085001060004',
                'id_posyandu' => 8,
                'tgl_periksa' => '2026-04-12',
                'berat_badan' => 11,
                'tinggi_badan' => 87,
                'keluhan' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
        DB::table('imunisasi')->insert([
            [
                'nik_anak' => '3212085001060003',
                'tgl_pemberian' => '2026-05-13',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'nik_anak' => '3212085001060004',
                'tgl_pemberian' => '2026-04-13',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $this->actingAs(Pengguna::findOrFail(1));
    }

    public function test_report_applies_global_date_and_posyandu_filters_without_hiding_filter_options(): void
    {
        $response = $this->get(route('superadmin.laporan.index', [
            'id_posyandu' => 7,
            'bulan' => '05',
            'tahun' => '2026',
        ]));

        $response->assertOk()
            ->assertSee('Posyandu Mawar')
            ->assertSee('Posyandu Melati')
            ->assertSee('Alya')
            ->assertDontSee('Bima')
            ->assertDontSee('Status Gizi')
            ->assertDontSee('Belum tercatat')
            ->assertDontSee('Status gizi belum direkap')
            ->assertViewHas('ringkasan', fn (array $summary) => $summary === [
                'posyandu' => 1,
                'anak' => 1,
                'pemeriksaan' => 1,
                'imunisasi' => 1,
            ]);
    }

    public function test_export_route_downloads_the_filtered_global_workbook(): void
    {
        $this->get(route('superadmin.laporan.export-excel', [
            'id_posyandu' => 7,
            'bulan' => '05',
            'tahun' => '2026',
        ]))->assertDownload('laporan-global-posyandu.xlsx');
    }

    public function test_global_export_has_both_requested_sheets_and_preserves_nik_as_text(): void
    {
        if (! class_exists(\ZipArchive::class)) {
            $this->markTestSkipped('The PHP zip extension is required to inspect XLSX output.');
        }

        $rekapitulasi = collect([
            [
                'nama_posyandu' => 'Posyandu Mawar',
                'wilayah' => 'Mekargading, Sliyeg, Indramayu',
                'alamat' => 'Jl. Mawar',
                'jumlah_anak' => 1,
                'jumlah_pemeriksaan' => 1,
                'status_gizi_belum_tercatat' => 1,
                'jumlah_imunisasi' => 1,
            ],
        ]);
        $contents = Excel::raw(
            new GlobalLaporanExport($rekapitulasi, [
                'id_posyandu' => 7,
                'bulan' => '05',
                'tahun' => '2026',
            ]),
            \Maatwebsite\Excel\Excel::XLSX
        );
        $path = tempnam(sys_get_temp_dir(), 'global-report-');

        try {
            file_put_contents($path, $contents);
            $workbook = IOFactory::load($path);

            $this->assertSame(
                ['Rekapitulasi Posyandu', 'Rincian Pemeriksaan'],
                array_map(fn ($sheet) => $sheet->getTitle(), $workbook->getAllSheets())
            );
            $this->assertSame('Posyandu Mawar', $workbook->getSheet(0)->getCell('A2')->getValue());
            $this->assertSame('3212085001060003', $workbook->getSheet(1)->getCell('D2')->getValue());
            $this->assertSame(DataType::TYPE_STRING, $workbook->getSheet(1)->getCell('D2')->getDataType());
            $this->assertSame(2, $workbook->getSheet(1)->getHighestRow());
        } finally {
            if (file_exists($path)) {
                unlink($path);
            }
        }
    }
}
