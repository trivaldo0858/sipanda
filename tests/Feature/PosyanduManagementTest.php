<?php

namespace Tests\Feature;

use App\Exports\AnakTemplateExport;
use App\Exports\LaporanBulananExport;
use App\Models\Anak;
use App\Models\Pengguna;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PosyanduManagementTest extends TestCase
{
    private Pengguna $kader;

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('posyandu', function (Blueprint $table) {
            $table->unsignedBigInteger('id_posyandu')->primary();
            $table->string('nama_posyandu');
            $table->timestamps();
        });

        Schema::create('anak', function (Blueprint $table) {
            $table->string('nik_anak')->primary();
            $table->unsignedBigInteger('id_posyandu');
            $table->string('nama_anak');
            $table->date('tgl_lahir');
            $table->char('jenis_kelamin', 1);
            $table->string('nama_ayah')->nullable();
            $table->string('nama_ibu')->nullable();
            $table->timestamps();
        });

        Schema::create('pemeriksaan', function (Blueprint $table) {
            $table->id('id_periksa');
            $table->string('nik_anak');
            $table->unsignedBigInteger('id_posyandu');
            $table->string('nip_bidan')->nullable();
            $table->date('tgl_periksa');
            $table->float('berat_badan')->nullable();
            $table->float('tinggi_badan')->nullable();
            $table->float('lingkar_kepala')->nullable();
            $table->text('keluhan')->nullable();
            $table->timestamps();
        });

        Schema::create('imunisasi', function (Blueprint $table) {
            $table->id('id_imunisasi');
            $table->string('nik_anak');
            $table->unsignedBigInteger('id_vaksin');
            $table->unsignedInteger('urutan_dosis')->nullable();
            $table->date('tgl_pemberian');
            $table->timestamps();
        });

        Schema::create('jenis_vaksin', function (Blueprint $table) {
            $table->unsignedBigInteger('id_vaksin')->primary();
            $table->string('nama_vaksin');
        });

        Schema::create('jadwal_posyandu', function (Blueprint $table) {
            $table->id('id_jadwal');
            $table->unsignedBigInteger('id_kader');
            $table->unsignedBigInteger('id_posyandu');
            $table->date('tgl_kegiatan');
            $table->string('lokasi');
            $table->text('agenda')->nullable();
            $table->timestamps();
        });

        Schema::create('notifikasi', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_user');
            $table->string('status');
            $table->timestamps();
        });

        Schema::create('kader', function (Blueprint $table) {
            $table->unsignedBigInteger('id_kader')->primary();
            $table->unsignedBigInteger('id_user');
            $table->string('nama_kader');
        });

        Schema::create('pengguna', function (Blueprint $table) {
            $table->unsignedBigInteger('id_user')->primary();
            $table->unsignedBigInteger('id_posyandu')->nullable();
            $table->string('username');
            $table->string('role');
        });

        Schema::create('bidan', function (Blueprint $table) {
            $table->string('nip')->primary();
            $table->unsignedBigInteger('id_posyandu');
            $table->string('nama_bidan');
        });

        DB::table('posyandu')->insert([
            'id_posyandu' => 7,
            'nama_posyandu' => 'Posyandu Melati',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->kader = new Pengguna([
            'username' => 'kader-melati',
            'role' => 'Posyandu',
            'id_posyandu' => 7,
        ]);
        $this->kader->id_user = 70;
    }

    public function test_dashboard_counts_children_and_missing_current_month_examinations(): void
    {
        Anak::create([
            'nik_anak' => '3212085001060001',
            'id_posyandu' => 7,
            'nama_anak' => 'Alya',
            'tgl_lahir' => '2024-01-02',
            'jenis_kelamin' => 'P',
            'nama_ibu' => 'Ibu Alya',
        ]);
        Anak::create([
            'nik_anak' => '3212085001060002',
            'id_posyandu' => 7,
            'nama_anak' => 'Bima',
            'tgl_lahir' => '2023-08-03',
            'jenis_kelamin' => 'L',
            'nama_ibu' => 'Ibu Bima',
        ]);
        DB::table('pemeriksaan')->insert([
            'nik_anak' => '3212085001060001',
            'id_posyandu' => 7,
            'tgl_periksa' => now()->startOfMonth()->toDateString(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($this->kader)
            ->get(route('posyandu.dashboard'))
            ->assertOk()
            ->assertViewHas('statistik', fn (array $statistik) => $statistik === [
                'total' => 2,
                'laki_laki' => 1,
                'perempuan' => 1,
                'belum_diperiksa' => 1,
            ]);
    }

    public function test_jadwal_store_uses_logged_in_users_kader(): void
    {
        DB::table('kader')->insert([
            'id_kader' => 19,
            'id_user' => $this->kader->id_user,
            'nama_kader' => 'Kader Melati',
        ]);

        $tanggal = Carbon::tomorrow()->toDateString();

        $this->actingAs($this->kader)
            ->post(route('posyandu.jadwal.store'), [
                'tgl_kegiatan' => $tanggal,
                'lokasi' => 'Balai RW',
                'agenda' => 'Penimbangan balita',
            ])
            ->assertRedirect(route('posyandu.jadwal.index', [
                'month' => Carbon::parse($tanggal)->format('Y-m'),
                'date' => $tanggal,
            ]))
            ->assertSessionHas('success', 'Jadwal Posyandu berhasil ditambahkan.');

        $this->assertDatabaseHas('jadwal_posyandu', [
            'id_kader' => 19,
            'id_posyandu' => 7,
            'lokasi' => 'Balai RW',
        ]);
    }

    public function test_child_can_be_created_updated_and_deleted_by_its_posyandu(): void
    {
        $this->actingAs($this->kader)
            ->post(route('posyandu.anak.store'), [
                'nik_anak' => '3212085001060003',
                'nama_anak' => 'Citra',
                'tgl_lahir' => '2024-03-05',
                'jenis_kelamin' => 'P',
                'nama_ibu' => 'Ibu Citra',
                'nama_ayah' => 'Ayah Citra',
            ])
            ->assertRedirect(route('posyandu.anak.index'));

        $this->assertDatabaseHas('anak', [
            'nik_anak' => '3212085001060003',
            'id_posyandu' => 7,
            'nama_anak' => 'Citra',
        ]);

        $this->actingAs($this->kader)
            ->put(route('posyandu.anak.update', '3212085001060003'), [
                'nama_anak' => 'Citra Ayu',
                'tgl_lahir' => '2024-03-05',
                'jenis_kelamin' => 'P',
                'nama_ibu' => 'Ibu Citra',
                'nama_ayah' => 'Ayah Citra',
            ])
            ->assertRedirect(route('posyandu.anak.show', '3212085001060003'));

        $this->assertDatabaseHas('anak', [
            'nik_anak' => '3212085001060003',
            'nama_anak' => 'Citra Ayu',
        ]);

        $this->actingAs($this->kader)
            ->delete(route('posyandu.anak.destroy', '3212085001060003'))
            ->assertRedirect(route('posyandu.anak.index'));

        $this->assertDatabaseMissing('anak', ['nik_anak' => '3212085001060003']);
    }

    public function test_child_from_another_posyandu_cannot_be_edited(): void
    {
        Anak::create([
            'nik_anak' => '3212085001060004',
            'id_posyandu' => 8,
            'nama_anak' => 'Dina',
            'tgl_lahir' => '2024-06-07',
            'jenis_kelamin' => 'P',
            'nama_ibu' => 'Ibu Dina',
        ]);

        $this->actingAs($this->kader)
            ->get(route('posyandu.anak.edit', '3212085001060004'))
            ->assertNotFound();
    }

    public function test_csv_import_creates_and_updates_children_for_the_logged_in_posyandu(): void
    {
        Anak::create([
            'nik_anak' => '3212085001060011',
            'id_posyandu' => 7,
            'nama_anak' => 'Nama Lama',
            'tgl_lahir' => '2024-01-15',
            'jenis_kelamin' => 'L',
            'nama_ibu' => 'Ibu Lama',
        ]);
        $csv = "\xEF\xBB\xBF".implode("\n", [
            'nik_anak,nama_anak,tgl_lahir,jenis_kelamin,nama_ayah,nama_ibu',
            '3212085001060011,Nama Diperbarui,2024-01-15,L,Ayah Baru,Ibu Baru',
            '3212085001060012,Nama Baru,2023-08-03,P,Ayah Baru,Ibu Baru',
        ]);

        $this->actingAs($this->kader)
            ->post(route('posyandu.anak.import'), [
                'file' => UploadedFile::fake()->createWithContent('data-anak.csv', $csv),
            ])
            ->assertRedirect(route('posyandu.anak.index'))
            ->assertSessionHas('success', 'Import berhasil: 1 anak ditambahkan, 1 data anak diperbarui, 0 penimbangan disimpan.');

        $this->assertDatabaseHas('anak', [
            'nik_anak' => '3212085001060011',
            'nama_anak' => 'Nama Diperbarui',
            'id_posyandu' => 7,
        ]);
        $this->assertDatabaseHas('anak', [
            'nik_anak' => '3212085001060012',
            'nama_anak' => 'Nama Baru',
            'id_posyandu' => 7,
        ]);
        $this->actingAs($this->kader)
            ->get(route('posyandu.anak.index'))
            ->assertOk()
            ->assertSee('Nama Baru')
            ->assertSee('3212085001060012');
    }

    public function test_import_saves_examination_and_allows_child_only_rows(): void
    {
        Anak::create([
            'nik_anak' => '3212085001060015',
            'id_posyandu' => 7,
            'nama_anak' => 'Nama Lama',
            'tgl_lahir' => '2024-01-15',
            'jenis_kelamin' => 'L',
            'nama_ibu' => 'Ibu Lama',
        ]);
        $examDate = now()->subDay()->toDateString();
        $csv = implode("\n", [
            'nik_anak,nama_anak,tgl_lahir,jenis_kelamin,nama_ayah,nama_ibu,tgl_periksa,berat_badan,tinggi_badan,lingkar_kepala,keluhan',
            "3212085001060015,Nama Diperbarui,2024-01-15,L,Ayah Baru,Ibu Baru,{$examDate},8.5,70,45,Kondisi baik",
            '3212085001060016,Anak Baru,2023-08-03,P,Ayah Baru,Ibu Baru,,,,,',
        ]);

        $this->actingAs($this->kader)
            ->post(route('posyandu.anak.import'), [
                'file' => UploadedFile::fake()->createWithContent('data-gabungan.csv', $csv),
            ])
            ->assertRedirect(route('posyandu.anak.index'))
            ->assertSessionHas('success', 'Import berhasil: 1 anak ditambahkan, 1 data anak diperbarui, 1 penimbangan disimpan.');

        $this->assertDatabaseHas('anak', [
            'nik_anak' => '3212085001060015',
            'id_posyandu' => 7,
            'nama_anak' => 'Nama Diperbarui',
        ]);
        $this->assertDatabaseHas('anak', [
            'nik_anak' => '3212085001060016',
            'id_posyandu' => 7,
            'nama_anak' => 'Anak Baru',
        ]);
        $this->assertDatabaseHas('pemeriksaan', [
            'nik_anak' => '3212085001060015',
            'id_posyandu' => 7,
            'berat_badan' => 8.5,
            'tinggi_badan' => 70,
            'lingkar_kepala' => 45,
            'keluhan' => 'Kondisi baik',
        ]);
        $this->assertTrue(
            DB::table('pemeriksaan')
                ->where('nik_anak', '3212085001060015')
                ->whereDate('tgl_periksa', $examDate)
                ->exists()
        );
        $this->assertDatabaseMissing('pemeriksaan', [
            'nik_anak' => '3212085001060016',
        ]);

        $this->actingAs($this->kader)
            ->get(route('posyandu.pemeriksaan.index'))
            ->assertOk()
            ->assertSee('Nama Diperbarui')
            ->assertSee('8.5 kg');
    }

    public function test_import_rejects_examination_without_date_or_measurement(): void
    {
        $csv = implode("\n", [
            'nik_anak,nama_anak,tgl_lahir,jenis_kelamin,nama_ayah,nama_ibu,tgl_periksa,berat_badan,tinggi_badan,lingkar_kepala,keluhan',
            '3212085001060017,Anak Valid,2024-01-15,L,Ayah,Ibu,,8.5,,,',
        ]);

        $this->actingAs($this->kader)
            ->post(route('posyandu.anak.import'), [
                'file' => UploadedFile::fake()->createWithContent('data-gabungan.csv', $csv),
            ])
            ->assertRedirect(route('posyandu.anak.index'))
            ->assertSessionHasErrors('import');

        $this->assertDatabaseMissing('anak', ['nik_anak' => '3212085001060017']);
        $this->assertDatabaseMissing('pemeriksaan', ['nik_anak' => '3212085001060017']);
    }

    public function test_import_rejects_invalid_rows_without_partially_saving_the_file(): void
    {
        $csv = implode("\n", [
            'nik_anak,nama_anak,tgl_lahir,jenis_kelamin,nama_ayah,nama_ibu',
            '3212085001060013,Valid,2024-01-15,L,Ayah,Ibu',
            '123,Invalid,2024-01-15,P,Ayah,Ibu',
        ]);

        $this->actingAs($this->kader)
            ->post(route('posyandu.anak.import'), [
                'file' => UploadedFile::fake()->createWithContent('data-anak.csv', $csv),
            ])
            ->assertRedirect(route('posyandu.anak.index'))
            ->assertSessionHasErrors('import');

        $this->assertDatabaseMissing('anak', ['nik_anak' => '3212085001060013']);
    }

    public function test_import_does_not_move_a_child_from_another_posyandu(): void
    {
        Anak::create([
            'nik_anak' => '3212085001060014',
            'id_posyandu' => 8,
            'nama_anak' => 'Nama Asli',
            'tgl_lahir' => '2024-01-15',
            'jenis_kelamin' => 'L',
            'nama_ibu' => 'Ibu Asli',
        ]);
        $csv = implode("\n", [
            'nik_anak,nama_anak,tgl_lahir,jenis_kelamin,nama_ayah,nama_ibu',
            '3212085001060014,Nama Baru,2024-01-15,L,Ayah Baru,Ibu Baru',
        ]);

        $this->actingAs($this->kader)
            ->post(route('posyandu.anak.import'), [
                'file' => UploadedFile::fake()->createWithContent('data-anak.csv', $csv),
            ])
            ->assertRedirect(route('posyandu.anak.index'))
            ->assertSessionHasErrors('import');

        $this->assertDatabaseHas('anak', [
            'nik_anak' => '3212085001060014',
            'id_posyandu' => 8,
            'nama_anak' => 'Nama Asli',
        ]);
    }

    public function test_child_template_download_is_available_to_the_logged_in_posyandu(): void
    {
        $template = new AnakTemplateExport;
        $this->assertSame([
            'nik_anak',
            'nama_anak',
            'tgl_lahir',
            'jenis_kelamin',
            'nama_ayah',
            'nama_ibu',
            'tgl_periksa',
            'berat_badan',
            'tinggi_badan',
            'lingkar_kepala',
            'keluhan',
        ], $template->headings());
        $this->assertSame('3201010101010001', $template->array()[0][0]);
        $this->assertCount(count($template->headings()), $template->array()[0]);
        $this->assertSame('@', $template->columnFormats()['A']);

        $this->actingAs($this->kader)
            ->get(route('posyandu.anak.template'))
            ->assertOk()
            ->assertHeader('content-disposition');
    }

    public function test_report_filters_data_to_the_selected_date_range(): void
    {
        Anak::create([
            'nik_anak' => '3212085001060005',
            'id_posyandu' => 7,
            'nama_anak' => 'Eka',
            'tgl_lahir' => '2024-06-07',
            'jenis_kelamin' => 'P',
            'nama_ibu' => 'Ibu Eka',
        ]);
        DB::table('pemeriksaan')->insert([
            [
                'nik_anak' => '3212085001060005',
                'id_posyandu' => 7,
                'tgl_periksa' => '2026-05-12',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'nik_anak' => '3212085001060005',
                'id_posyandu' => 7,
                'tgl_periksa' => '2026-05-13',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
        Anak::create([
            'nik_anak' => '3212085001060007',
            'id_posyandu' => 8,
            'nama_anak' => 'Gita',
            'tgl_lahir' => '2024-06-07',
            'jenis_kelamin' => 'P',
            'nama_ibu' => 'Ibu Gita',
        ]);
        DB::table('jenis_vaksin')->insert([
            'id_vaksin' => 1,
            'nama_vaksin' => 'BCG',
        ]);
        DB::table('imunisasi')->insert([
            [
                'nik_anak' => '3212085001060005',
                'id_vaksin' => 1,
                'urutan_dosis' => 2,
                'tgl_pemberian' => '2026-05-12',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'nik_anak' => '3212085001060005',
                'id_vaksin' => 1,
                'urutan_dosis' => 3,
                'tgl_pemberian' => '2026-05-13',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'nik_anak' => '3212085001060007',
                'id_vaksin' => 1,
                'urutan_dosis' => 1,
                'tgl_pemberian' => '2026-05-12',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $this->actingAs($this->kader)
            ->get(route('posyandu.laporan.index', [
                'tanggal_mulai' => '2026-05-12',
                'tanggal_akhir' => '2026-05-12',
            ]))
            ->assertOk()
            ->assertViewHas('pemeriksaan', fn ($pemeriksaan) => $pemeriksaan->count() === 1)
            ->assertViewHas('imunisasi', fn ($imunisasi) => $imunisasi->count() === 1)
            ->assertViewHas('periodeAwal', fn ($date) => $date->format('Y-m-d') === '2026-05-12')
            ->assertViewHas('periodeAkhir', fn ($date) => $date->format('Y-m-d') === '2026-05-12')
            ->assertSee('Dosis ke-2')
            ->assertSee('BCG');
    }

    public function test_report_rejects_an_end_date_before_the_start_date_without_looping(): void
    {
        $this->actingAs($this->kader)
            ->get(route('posyandu.laporan.index', [
                'tanggal_mulai' => '2026-05-13',
                'tanggal_akhir' => '2026-05-12',
            ]))
            ->assertRedirect(route('posyandu.laporan.index'))
            ->assertSessionHasErrors('tanggal_akhir');
    }

    public function test_immunization_export_maps_the_scoped_record_and_dose_description(): void
    {
        Anak::create([
            'nik_anak' => '3212085001060009',
            'id_posyandu' => 7,
            'nama_anak' => 'Intan',
            'tgl_lahir' => '2024-06-07',
            'jenis_kelamin' => 'P',
            'nama_ibu' => 'Ibu Intan',
        ]);
        Anak::create([
            'nik_anak' => '3212085001060010',
            'id_posyandu' => 8,
            'nama_anak' => 'Jihan',
            'tgl_lahir' => '2024-06-07',
            'jenis_kelamin' => 'P',
            'nama_ibu' => 'Ibu Jihan',
        ]);
        DB::table('jenis_vaksin')->insert([
            'id_vaksin' => 10,
            'nama_vaksin' => 'Polio',
        ]);
        DB::table('imunisasi')->insert([
            [
                'nik_anak' => '3212085001060009',
                'id_vaksin' => 10,
                'urutan_dosis' => 3,
                'tgl_pemberian' => '2026-05-12',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'nik_anak' => '3212085001060010',
                'id_vaksin' => 10,
                'urutan_dosis' => 1,
                'tgl_pemberian' => '2026-05-12',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $sheet = (new LaporanBulananExport(
            7,
            Carbon::parse('2026-05-12'),
            Carbon::parse('2026-05-12'),
            'Posyandu Melati'
        ))->sheets()[2];

        $records = $sheet->query()->get();
        $this->assertCount(1, $records);
        $this->assertSame([
            'Tanggal Pemberian',
            'Nama Anak',
            'NIK Anak',
            'Jenis Vaksin',
            'Keterangan Dosis',
        ], $sheet->headings());
        $this->assertSame([
            '12/05/2026',
            'Intan',
            '3212085001060009',
            'Polio',
            'Dosis ke-3',
        ], $sheet->map($records->first()));
    }

    public function test_schedule_calendar_shows_bidan_immunization_records_for_the_childs_posyandu(): void
    {
        $date = Carbon::now()->startOfMonth()->toDateString();
        Anak::create([
            'nik_anak' => '3212085001060006',
            'id_posyandu' => 7,
            'nama_anak' => 'Fani',
            'tgl_lahir' => '2024-06-07',
            'jenis_kelamin' => 'P',
            'nama_ibu' => 'Ibu Fani',
        ]);
        DB::table('jenis_vaksin')->insert([
            'id_vaksin' => 9,
            'nama_vaksin' => 'Hepatitis B',
        ]);
        Anak::create([
            'nik_anak' => '3212085001060008',
            'id_posyandu' => 8,
            'nama_anak' => 'Hana',
            'tgl_lahir' => '2024-06-07',
            'jenis_kelamin' => 'P',
            'nama_ibu' => 'Ibu Hana',
        ]);
        DB::table('imunisasi')->insert([
            [
                'nik_anak' => '3212085001060006',
                'id_vaksin' => 9,
                'urutan_dosis' => 2,
                'tgl_pemberian' => $date,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'nik_anak' => '3212085001060008',
                'id_vaksin' => 9,
                'urutan_dosis' => 1,
                'tgl_pemberian' => $date,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $this->actingAs($this->kader)
            ->get(route('posyandu.jadwal.index', [
                'month' => Carbon::now()->format('Y-m'),
                'date' => $date,
            ]))
            ->assertOk()
            ->assertSee('Layanan Imunisasi Tercatat')
            ->assertSee('Hepatitis B')
            ->assertSee('Dosis ke-2')
            ->assertViewHas('selectedImunisasi', fn ($imunisasi) => $imunisasi->count() === 1);
    }
}
