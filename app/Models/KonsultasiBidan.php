<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KonsultasiBidan extends Model
{
    protected $table = 'konsultasi_bidan';

    protected $fillable = [
        'percakapan_id',
        'nik_anak',
        'id_posyandu',
        'nip_bidan',
        'status',
        'diminta_at',
        'diterima_at',
        'selesai_at',
        'dibatalkan_otomatis_at',
        'last_activity_at',
    ];

    protected $casts = [
        'diminta_at' => 'datetime',
        'diterima_at' => 'datetime',
        'selesai_at' => 'datetime',
        'dibatalkan_otomatis_at' => 'datetime',
        'last_activity_at' => 'datetime',
    ];

    public function percakapan()
    {
        return $this->belongsTo(Percakapan::class, 'percakapan_id');
    }

    public function anak()
    {
        return $this->belongsTo(Anak::class, 'nik_anak', 'nik_anak');
    }

    public function posyandu()
    {
        return $this->belongsTo(Posyandu::class, 'id_posyandu', 'id_posyandu');
    }

    public function bidan()
    {
        return $this->belongsTo(Bidan::class, 'nip_bidan', 'nip');
    }

    public function isAktif(): bool
    {
        return in_array($this->status, ['menunggu', 'sedang_dilayani'], true);
    }
}
