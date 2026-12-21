<?php

namespace Tests\Feature;

use App\Models\Anak;
use App\Models\Bidan;
use App\Models\JadwalPelayananBidan;
use App\Models\KonsultasiBidan;
use App\Models\LampiranPesan;
use App\Models\Pengguna;
use App\Models\Percakapan;
use App\Models\PesanPercakapan;
use App\Models\Posyandu;
use App\Services\Chatbot\AI\GeminiProvider;
use App\Services\Chatbot\ConsultationService;
use App\Services\Chatbot\ConversationRetentionService;
use App\Services\Chatbot\KnowledgeBase\KnowledgeBaseService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Foundation\Http\Middleware\ThrottleRequests;
use Mockery;
use Tests\TestCase;

class ChatbotConsultationFeatureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        dump([
            'environment' => app()->environment(),
            'running_unit_tests' => app()->runningUnitTests(),
            'running_in_console' => app()->runningInConsole(),
            'database' => config('database.default'),
            'sqlite_database' => config(
                'database.connections.sqlite.database'
            ),
            'session_driver' => config('session.driver'),
        ]);
        config(['chatbot.retention.inactive_days' => 30]);
        config(['chatbot.consultation.accept_timeout_minutes' => 15]);
        config(['chatbot.consultation.inactive_auto_close_hours' => 12]);

        app(KnowledgeBaseService::class)->seedLocalBaseline();

        $this->withoutMiddleware([
            ThrottleRequests::class,
            \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class,
        ]);
    }

    private function seedBase(): array
    {
        $userBidan = Pengguna::create([
            'username' => 'bidan1',
            'password' => Hash::make('password'),
            'role' => 'Bidan',
            'id_posyandu' => null,
            'id_posyandu_aktif' => null,
        ]);

        $bidan = Bidan::create([
            'nip' => 'NIP001',
            'id_user' => $userBidan->id_user,
            'nama_bidan' => 'Bidan Sari',
            'no_telp' => '08123456789',
            'alamat_praktik' => 'Jl. Praktik Bidan',
        ]);

        $posyandu = Posyandu::create([
            'nama_posyandu' => 'Posyandu Melati',
            'kecamatan' => 'Indramayu',
            'desa_kelurahan' => 'Karanganyar',
            'alamat' => 'Jl. Melati',
            'kabupaten_kota' => 'Indramayu',
            'id_bidan' => $bidan->nip,
        ]);

        $anak = Anak::create([
            'nik_anak' => '1234567890123456',
            'id_posyandu' => $posyandu->id_posyandu,
            'nama_anak' => 'Budi',
            'tgl_lahir' => '2024-01-01',
            'jenis_kelamin' => 'L',
            'nama_ayah' => 'Ayah',
            'nama_ibu' => 'Ibu',
        ]);

        return compact('posyandu', 'anak', 'userBidan', 'bidan');
    }

    private function addSchedule(Bidan $bidan, bool $now = true): void
    {
        $day = (int) now()->isoWeekday();

        JadwalPelayananBidan::create([
            'nip_bidan' => $bidan->nip,
            'hari' => $now ? $day : (($day % 7) + 1),
            'jam_mulai' => '00:00',
            'jam_selesai' => $now ? '23:59' : '00:01',
        ]);
    }

    private function orangTuaSession($anak)
    {
        return $this->withSession([
            'orang_tua_nik_anak' => $anak->nik_anak,
        ]);
    }

    private function mockAi(?callable $gemini = null): void
    {
        $geminiMock = Mockery::mock(GeminiProvider::class);

        $geminiMock->shouldReceive('isAvailable')
            ->andReturn(true)
            ->byDefault();

        if ($gemini) {
            $gemini($geminiMock);
        } else {
            $geminiMock->shouldReceive('chat')
                ->andReturn([
                    'content' => 'Jawaban edukasi umum.',
                    'provider' => 'gemini',
                    'model' => 'g',
                ])
                ->byDefault();
        }

        $this->app->instance(GeminiProvider::class, $geminiMock);
    }

    public function test_orang_tua_hanya_akses_data_anaknya_sendiri(): void
    {
        $b = $this->seedBase();

        $anak2 = Anak::create([
            'nik_anak' => '9999999999999999',
            'id_posyandu' => $b['posyandu']->id_posyandu,
            'nama_anak' => 'Anak Lain',
            'tgl_lahir' => '2023-01-01',
            'jenis_kelamin' => 'P',
            'nama_ayah' => 'A',
            'nama_ibu' => 'Ibu 2',
        ]);

        $this->mockAi();

        $res = $this->orangTuaSession($b['anak'])
            ->postJson(route('chat.send'), [
                'message' => 'Apa itu imunisasi?',
            ]);

        $res->assertOk();

        $percakapan = Percakapan::first();

        $this->assertEquals(
            $b['anak']->nik_anak,
            $percakapan->nik_anak
        );

        $this->assertDatabaseMissing('percakapan', [
            'nik_anak' => $anak2->nik_anak,
        ]);
    }

    public function test_gemini_hanya_menerima_pertanyaan_umum(): void
    {
        $b = $this->seedBase();

        $geminiCallCount = 0;

        $this->mockAi(function ($gemini) use (&$geminiCallCount) {
            $gemini->shouldReceive('chat')
                ->once()
                ->andReturnUsing(function ($messages, $context) use (&$geminiCallCount) {
                    $geminiCallCount++;

                    return [
                        'content' => 'Edukasi umum',
                        'provider' => 'gemini',
                        'model' => 'g',
                    ];
                });
        });

        $this->orangTuaSession($b['anak'])
            ->postJson(route('chat.send'), [
                'message' => 'Apa manfaat imunisasi?',
            ])
            ->assertOk();

        $this->assertSame(1, $geminiCallCount);

        $this->orangTuaSession($b['anak'])
            ->postJson(route('chat.send'), [
                'message' => 'Bagaimana berat badan anak saya?',
            ])
            ->assertOk();

        $this->assertSame(
            1,
            $geminiCallCount,
            'Pertanyaan pribadi anak tidak boleh dikirim ke Gemini.'
        );
    }

    public function test_general_follow_up_uses_relevant_conversation_history(): void
    {
        $b = $this->seedBase();

        $geminiMessages = [];

        $this->mockAi(function ($gemini) use (&$geminiMessages) {
            $gemini->shouldReceive('chat')
                ->twice()
                ->andReturnUsing(function ($messages) use (&$geminiMessages) {
                    $geminiMessages[] = $messages;

                    return [
                        'content' => count($geminiMessages) === 1
                            ? 'Imunisasi membantu melindungi anak dari penyakit.'
                            : 'Jumlah dosis mengikuti jenis vaksin dan jadwal imunisasi.',
                        'provider' => 'gemini',
                        'model' => 'g',
                    ];
                });
        });

        $this->orangTuaSession($b['anak'])
            ->postJson(route('chat.send'), [
                'message' => 'Apa manfaat imunisasi?',
            ])
            ->assertOk();

        $this->orangTuaSession($b['anak'])
            ->postJson(route('chat.send'), [
                'message' => 'Berapa dosisnya?',
            ])
            ->assertOk();

        $followUpMessages = $geminiMessages[1];

        $this->assertSame(
            'Apa manfaat imunisasi?',
            $followUpMessages[0]['content']
        );

        $this->assertSame(
            'Imunisasi membantu melindungi anak dari penyakit.',
            $followUpMessages[1]['content']
        );

        $this->assertSame(
            'Berapa dosisnya?',
            $followUpMessages[2]['content']
        );
    }

    public function test_pertanyaan_data_pribadi_anak_ditolak_tanpa_memanggil_provider(): void
    {
        $b = $this->seedBase();

        $this->mockAi(function ($gemini) {
            $gemini->shouldNotReceive('chat');
        });

        $res = $this->orangTuaSession($b['anak'])
            ->postJson(route('chat.send'), [
                'message' => 'Bagaimana perkembangan anak saya?',
            ]);

        $res->assertOk();

        $msg = PesanPercakapan::where('pengirim', 'ai')
            ->latest('id')
            ->first();

        $this->assertNotNull($msg);

        $this->assertStringContainsString(
            'belum dapat',
            strtolower($msg->isi)
        );
    }

    public function test_data_pemeriksaan_anak_tidak_dikirim_ke_gemini(): void
    {
        $b = $this->seedBase();

        $this->mockAi(function ($gemini) {
            $gemini->shouldNotReceive('chat');
        });

        $res = $this->orangTuaSession($b['anak'])
            ->postJson(route('chat.send'), [
                'message' => 'Berat badan: 75.5 kg dan tinggi badan: 90.2 cm. Bagaimana kondisi pemeriksaan anak saya?',
            ]);

        $res->assertOk();

        $msg = PesanPercakapan::where('pengirim', 'ai')
            ->latest('id')
            ->first();

        $this->assertNotNull($msg);

        $this->assertStringContainsString(
            'belum dapat',
            strtolower($msg->isi)
        );
    }

    public function test_gemini_gagal_untuk_pertanyaan_umum_menggunakan_fallback_lokal(): void
    {
        $b = $this->seedBase();

        $this->mockAi(function ($gemini) {
            $gemini->shouldReceive('chat')
                ->once()
                ->andThrow(new \RuntimeException('Gemini unavailable'));
        });

        $res = $this->orangTuaSession($b['anak'])
            ->postJson(route('chat.send'), [
                'message' => 'Apa manfaat imunisasi?',
            ]);

        $res->assertOk();

        $msg = PesanPercakapan::where('pengirim', 'ai')
            ->latest('id')
            ->first();

        $this->assertNotNull($msg);
        $this->assertSame('local', $msg->meta['provider'] ?? null);
        $this->assertStringContainsString('imunisasi', strtolower($msg->isi));
        $this->assertStringNotContainsString('sumber: basis pengetahuan lokal', strtolower($msg->isi));
    }

    public function test_knowledge_base_tetap_pakai_versi_lokal_saat_sync_gagal(): void
    {
        $kb = app(KnowledgeBaseService::class);

        $activeBefore = $kb->activeVersion();

        $this->assertNotNull($activeBefore);

        $result = $kb->sync();

        $this->assertNotNull($kb->activeVersion());
    }

    public function test_pengajuan_dan_penerimaan_konsultasi_sesuai_jadwal(): void
    {
        $b = $this->seedBase();

        $this->addSchedule($b['bidan'], true);
        $this->mockAi();

        $res = $this->orangTuaSession($b['anak'])
            ->postJson(route('chat.consultation.request'));

        $res->assertOk()
            ->assertJsonPath('konsultasi.status', 'menunggu');

        $k = KonsultasiBidan::first();

        $this->assertEquals('menunggu', $k->status);

        $this->actingAs($b['userBidan']);

        $this->get(route('bidan.konsultasi.index'))
            ->assertOk()
            ->assertSee('Budi')
            ->assertSee('Terima Konsultasi');

        $this->post(route('bidan.konsultasi.accept', $k->id))
            ->assertRedirect(route('bidan.konsultasi.show', $k->id));

        $this->assertEquals(
            'sedang_dilayani',
            $k->fresh()->status
        );

        $this->get(route('bidan.konsultasi.show', $k->id))
            ->assertOk()
            ->assertSee('Konsultasi Live Chat')
            ->assertSee('Bidan telah menerima konsultasi.');
    }

    public function test_tombol_hubungi_bidan_tidak_aktif_di_luar_jam_pelayanan(): void
    {
        $b = $this->seedBase();

        $this->addSchedule($b['bidan'], false);
        $this->mockAi();

        $res = $this->orangTuaSession($b['anak'])
            ->postJson(route('chat.consultation.request'));

        $res->assertStatus(422);
    }

    public function test_orang_tua_dapat_batalkan_saat_menunggu_dan_otomatis_batal_15_menit(): void
    {
        $b = $this->seedBase();

        $this->addSchedule($b['bidan'], true);

        $p = Percakapan::create([
            'nik_anak' => $b['anak']->nik_anak,
            'id_posyandu' => $b['posyandu']->id_posyandu,
            'last_activity_at' => now(),
        ]);

        $k = KonsultasiBidan::create([
            'percakapan_id' => $p->id,
            'nik_anak' => $b['anak']->nik_anak,
            'id_posyandu' => $b['posyandu']->id_posyandu,
            'nip_bidan' => $b['bidan']->nip,
            'status' => 'menunggu',
            'diminta_at' => now()->subMinutes(20),
            'last_activity_at' => now()->subMinutes(20),
        ]);

        $this->assertEquals(
            1,
            app(ConsultationService::class)->autoCancelExpired()
        );

        $this->assertEquals(
            'dibatalkan',
            $k->fresh()->status
        );

        $k2 = KonsultasiBidan::create([
            'percakapan_id' => $p->id,
            'nik_anak' => $b['anak']->nik_anak,
            'id_posyandu' => $b['posyandu']->id_posyandu,
            'nip_bidan' => $b['bidan']->nip,
            'status' => 'menunggu',
            'diminta_at' => now(),
            'last_activity_at' => now(),
        ]);

        $this->orangTuaSession($b['anak'])
            ->postJson(route('chat.consultation.cancel'))
            ->assertOk();

        $this->assertEquals(
            'dibatalkan',
            $k2->fresh()->status
        );
    }

    public function test_tidak_bisa_ajukan_baru_saat_aktif_dan_auto_close_12_jam(): void
    {
        $b = $this->seedBase();

        $this->addSchedule($b['bidan'], true);

        $p = Percakapan::create([
            'nik_anak' => $b['anak']->nik_anak,
            'id_posyandu' => $b['posyandu']->id_posyandu,
            'last_activity_at' => now(),
        ]);

        KonsultasiBidan::create([
            'percakapan_id' => $p->id,
            'nik_anak' => $b['anak']->nik_anak,
            'id_posyandu' => $b['posyandu']->id_posyandu,
            'nip_bidan' => $b['bidan']->nip,
            'status' => 'sedang_dilayani',
            'diminta_at' => now()->subHours(13),
            'diterima_at' => now()->subHours(13),
            'last_activity_at' => now()->subHours(13),
        ]);

        $this->orangTuaSession($b['anak'])
            ->postJson(route('chat.consultation.request'))
            ->assertStatus(422);

        $closed = app(ConsultationService::class)->autoCloseInactive();

        $this->assertEquals(1, $closed);

        $this->assertEquals(
            'selesai',
            KonsultasiBidan::first()->fresh()->status
        );
    }

    public function test_bidan_hanya_akses_konsultasi_sedang_ditangani_dan_superadmin_tidak_bisa_baca(): void
    {
        $b = $this->seedBase();

        $p = Percakapan::create([
            'nik_anak' => $b['anak']->nik_anak,
            'id_posyandu' => $b['posyandu']->id_posyandu,
            'last_activity_at' => now(),
        ]);

        $k = KonsultasiBidan::create([
            'percakapan_id' => $p->id,
            'nik_anak' => $b['anak']->nik_anak,
            'id_posyandu' => $b['posyandu']->id_posyandu,
            'nip_bidan' => $b['bidan']->nip,
            'status' => 'selesai',
            'diminta_at' => now(),
            'diterima_at' => now(),
            'selesai_at' => now(),
            'last_activity_at' => now(),
        ]);

        $this->actingAs($b['userBidan']);

        $this->get(route('bidan.konsultasi.show', $k->id))
            ->assertStatus(403);

        $admin = Pengguna::create([
            'username' => 'admin',
            'password' => Hash::make('pass'),
            'role' => 'SuperAdmin',
        ]);

        $this->actingAs($admin);

        $response = $this->get(route('bidan.konsultasi.index'));

        $this->assertTrue(
            in_array($response->getStatusCode(), [401, 403, 302], true)
        );
    }

    public function test_upload_foto_ditolak_saat_kirim_hanya_teks(): void
    {
        Storage::fake('local');

        $b = $this->seedBase();

        $this->addSchedule($b['bidan'], true);

        $p = Percakapan::create([
            'nik_anak' => $b['anak']->nik_anak,
            'id_posyandu' => $b['posyandu']->id_posyandu,
            'last_activity_at' => now(),
        ]);

        $k = KonsultasiBidan::create([
            'percakapan_id' => $p->id,
            'nik_anak' => $b['anak']->nik_anak,
            'id_posyandu' => $b['posyandu']->id_posyandu,
            'nip_bidan' => $b['bidan']->nip,
            'status' => 'sedang_dilayani',
            'diminta_at' => now(),
            'diterima_at' => now(),
            'last_activity_at' => now(),
        ]);

        $big = UploadedFile::fake()->create(
            'big.jpg',
            6000,
            'image/jpeg'
        );

        $res = $this->orangTuaSession($b['anak'])
            ->post(route('chat.consultation.message'), [
                'photo' => $big,
            ]);

        $res->assertStatus(422);
        $res->assertJsonValidationErrors(['message' => 'Pesan wajib diisi.']);

        $ok = UploadedFile::fake()
            ->image('foto.jpg')
            ->size(1000);

        $res = $this->orangTuaSession($b['anak'])
            ->post(route('chat.consultation.message'), [
                'message' => 'Hello',
            ]);

        $res->assertOk();

        $this->assertDatabaseMissing('lampiran_pesan');
    }

    public function test_retensi_hapus_percakapan_dan_file_setelah_30_hari_tanpa_aktivitas(): void
    {
        Storage::fake('local');

        $b = $this->seedBase();

        $p = Percakapan::create([
            'nik_anak' => $b['anak']->nik_anak,
            'id_posyandu' => $b['posyandu']->id_posyandu,
            'last_activity_at' => now()->subDays(31),
        ]);

        $msg = PesanPercakapan::create([
            'percakapan_id' => $p->id,
            'pengirim' => 'orang_tua',
            'isi' => 'x',
        ]);

        $path = UploadedFile::fake()
            ->image('a.jpg')
            ->store('chat/attachments', 'local');

        LampiranPesan::create([
            'pesan_id' => $msg->id,
            'disk' => 'local',
            'path' => $path,
            'nama_asli' => 'a.jpg',
            'mime_type' => 'image/jpeg',
            'ukuran' => 123,
        ]);

        $this->assertTrue(
            Storage::disk('local')->exists($path)
        );

        $deleted = app(ConversationRetentionService::class)
            ->cleanupInactive();

        $this->assertEquals(1, $deleted);

        $this->assertDatabaseMissing('percakapan', [
            'id' => $p->id,
        ]);

        $this->assertFalse(
            Storage::disk('local')->exists($path)
        );
    }

    public function test_sapaan_singkat_dijawab_ramah_tanpa_kb_dump_dan_tanpa_gemini(): void
    {
        $b = $this->seedBase();

        $this->mockAi(function ($gemini) {
            $gemini->shouldNotReceive('chat');
        });

        foreach (['halo', 'hallo', 'assalamualaikum', 'pagi min'] as $sapa) {
            $res = $this->orangTuaSession($b['anak'])
                ->postJson(route('chat.send'), [
                    'message' => $sapa,
                ]);

            $res->assertOk();

            $msg = PesanPercakapan::where('pengirim', 'ai')->latest('id')->first();
            $this->assertNotNull($msg);
            $this->assertStringContainsString('bantu', strtolower($msg->isi));
            $this->assertStringNotContainsString('maaf, saya hanya dapat membantu topik', strtolower($msg->isi));
            $this->assertStringNotContainsString('berikut jawaban singkat terkait', strtolower($msg->isi));
            $this->assertSame([], $msg->sumber ?? []);
        }
    }

    public function test_keluhan_umum_anak_setelah_imunisasi_tidak_diblokir_privasi(): void
    {
        $b = $this->seedBase();

        $this->mockAi(function ($gemini) {
            $gemini->shouldReceive('chat')
                ->once()
                ->andReturn([
                    'content' => 'Badan hangat setelah imunisasi bisa terjadi. Pantau suhu anak dan beri cukup cairan. Jika demam tinggi atau berlanjut, segera hubungi Bidan.',
                    'provider' => 'gemini',
                    'model' => 'g',
                ]);
        });

        $res = $this->orangTuaSession($b['anak'])
            ->postJson(route('chat.send'), [
                'message' => 'anak saya badannya hangat setelah suntik imunisasi, normal gak?',
            ]);

        $res->assertOk();

        $msg = PesanPercakapan::where('pengirim', 'ai')->latest('id')->first();
        $this->assertNotNull($msg);
        $this->assertStringNotContainsString('belum dapat mengakses atau menganalisis data pribadi', strtolower($msg->isi));
        $this->assertStringContainsString('hangat', strtolower($msg->isi));
    }
}
