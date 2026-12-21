<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PesanPercakapan extends Model
{
    protected $table = 'pesan_percakapan';

    protected $fillable = [
        'percakapan_id',
        'pengirim',
        'id_user_bidan',
        'isi',
        'sumber',
        'tipe_pesan',
        'meta',
        'dibaca_orang_tua_at',
        'dibaca_bidan_at',
    ];

    protected $casts = [
        'sumber' => 'array',
        'meta' => 'array',
        'dibaca_orang_tua_at' => 'datetime',
        'dibaca_bidan_at' => 'datetime',
    ];

    public function percakapan()
    {
        return $this->belongsTo(Percakapan::class, 'percakapan_id');
    }

    public function bidanPengguna()
    {
        return $this->belongsTo(Pengguna::class, 'id_user_bidan', 'id_user');
    }

    public function lampiran()
    {
        return $this->hasMany(LampiranPesan::class, 'pesan_id');
    }

    public function scopeVisibleToOrangTua($query)
    {
        return $query->where(function ($q) {
            $q->whereNull('tipe_pesan')
                ->orWhereNotIn('tipe_pesan', [
                    'consultation_request',
                    'consultation_summary',
                ]);
        });
    }

}
