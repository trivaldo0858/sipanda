<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Percakapan extends Model
{
    protected $table = 'percakapan';

    protected $fillable = [
        'nik_anak',
        'id_posyandu',
        'judul',
        'kategori_awal',
        'last_activity_at',
    ];

    protected $casts = [
        'last_activity_at' => 'datetime',
    ];

    public function anak()
    {
        return $this->belongsTo(Anak::class, 'nik_anak', 'nik_anak');
    }

    public function posyandu()
    {
        return $this->belongsTo(Posyandu::class, 'id_posyandu', 'id_posyandu');
    }

    public function pesan()
    {
        return $this->hasMany(PesanPercakapan::class, 'percakapan_id');
    }

    public function konsultasi()
    {
        return $this->hasMany(KonsultasiBidan::class, 'percakapan_id');
    }

    public function konsultasiAktif()
    {
        return $this->hasOne(KonsultasiBidan::class, 'percakapan_id')
            ->whereIn('status', ['menunggu', 'sedang_dilayani'])
            ->latestOfMany();
    }

    public function ringkasanKonteks()
    {
        return $this->hasOne(RingkasanKonteksPercakapan::class, 'percakapan_id');
    }
}
