<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RingkasanKonteksPercakapan extends Model
{
    protected $table = 'ringkasan_konteks_percakapan';

    protected $fillable = [
        'percakapan_id',
        'ringkasan',
        'pesan_terakhir_id',
    ];

    public function percakapan()
    {
        return $this->belongsTo(Percakapan::class, 'percakapan_id');
    }
}
