<?php

namespace Tests\Unit;

use App\Services\PredictionService;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use UnexpectedValueException;

class PredictionServiceTest extends TestCase
{
    /**
     * Memanggil validasi probabilitas privat tanpa mengubah hasil model.
     */
    private function validasiProbabilitas(array $probabilities): array
    {
        $method = new ReflectionMethod(
            PredictionService::class,
            'validasiProbabilitas'
        );

        $method->setAccessible(true);

        return $method->invoke(
            new PredictionService,
            $probabilities
        );
    }

    public function test_probabilitas_desimal_dikembalikan_tanpa_konversi_persen(): void
    {
        $hasil = $this->validasiProbabilitas([
            'sedang' => 0.2,
            'rendah' => 0.5,
            'tinggi' => 0.3,
        ]);

        $this->assertSame(
            ['rendah', 'sedang', 'tinggi'],
            array_keys($hasil)
        );

        $this->assertSame(0.5, $hasil['rendah']);
        $this->assertSame(0.2, $hasil['sedang']);
        $this->assertSame(0.3, $hasil['tinggi']);

        // Service tidak boleh mengubah nilai desimal menjadi persen.
        $this->assertEqualsWithDelta(1.0, array_sum($hasil), 0.000001);
    }

    public function test_total_probabilitas_tidak_valid_ditolak(): void
    {
        $this->expectException(UnexpectedValueException::class);

        $this->validasiProbabilitas([
            'rendah' => 0.01,
            'sedang' => 0.0,
            'tinggi' => 0.0,
        ]);
    }

    public function test_kelas_probabilitas_tidak_lengkap_ditolak(): void
    {
        $this->expectException(UnexpectedValueException::class);

        $this->validasiProbabilitas([
            'rendah' => 0.6,
            'sedang' => 0.4,
        ]);
    }

    public function test_kelas_probabilitas_tidak_dikenal_ditolak(): void
    {
        $this->expectException(UnexpectedValueException::class);

        $this->validasiProbabilitas([
            'rendah' => 0.4,
            'sedang' => 0.3,
            'tinggi' => 0.2,
            'lainnya' => 0.1,
        ]);
    }

    public function test_nilai_probabilitas_di_luar_rentang_ditolak(): void
    {
        $this->expectException(UnexpectedValueException::class);

        $this->validasiProbabilitas([
            'rendah' => 50.0,
            'sedang' => 0.25,
            'tinggi' => 0.25,
        ]);
    }
}
