<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;

class Anak extends Authenticatable
{
    use HasApiTokens;

    protected $table = 'anak';

    protected $primaryKey = 'nik_anak';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = [
        'nik_anak',
        'id_posyandu',
        'nama_anak',
        'tgl_lahir',
        'jenis_kelamin',
        'nama_ayah',
        'nama_ibu',
        'alamat',
    ];

    protected $casts = [
        'tgl_lahir' => 'date',
    ];

    public function getNamaAnakAttribute($value): ?string
    {
        return $value !== null ? Str::title($value) : null;
    }

    public function getNamaAyahAttribute($value): ?string
    {
        return $value !== null ? Str::title($value) : null;
    }

    public function getNamaIbuAttribute($value): ?string
    {
        return $value !== null ? Str::title($value) : null;
    }

    public function getAlamatAttribute($value): ?string
    {
        return $value !== null ? Str::title($value) : null;
    }

    public function posyandu()
    {
        return $this->belongsTo(
            Posyandu::class,
            'id_posyandu',
            'id_posyandu'
        );
    }

    public function pemeriksaan()
    {
        return $this->hasMany(
            Pemeriksaan::class,
            'nik_anak',
            'nik_anak'
        )->orderBy('tgl_periksa', 'desc');
    }

    public function imunisasi()
    {
        return $this->hasMany(
            Imunisasi::class,
            'nik_anak',
            'nik_anak'
        )->orderBy('tgl_pemberian', 'desc');
    }

    public function notifikasi()
    {
        return $this->hasMany(
            Notifikasi::class,
            'nik_anak',
            'nik_anak'
        );
    }

    public function getUmurBulanAttribute(): int
    {
        return (int) $this->tgl_lahir->diffInMonths(now());
    }

    public function getUmurFormatAttribute(): string
    {
        $bulanTotal = $this->umur_bulan;
        $tahun = intdiv($bulanTotal, 12);
        $bulan = $bulanTotal % 12;

        if ($tahun === 0) {
            return "$bulan Bulan";
        }

        if ($bulan === 0) {
            return "$tahun Tahun";
        }

        return "$tahun Tahun $bulan Bulan";
    }

    public function getJenisKelaminLabelAttribute(): string
    {
        return $this->jenis_kelamin === 'L'
            ? 'Laki-laki'
            : 'Perempuan';
    }
}
