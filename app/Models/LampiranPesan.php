<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LampiranPesan extends Model
{
    protected $table = 'lampiran_pesan';

    protected $fillable = [
        'pesan_id',
        'disk',
        'path',
        'nama_asli',
        'mime_type',
        'ukuran',
    ];

    public function pesan()
    {
        return $this->belongsTo(PesanPercakapan::class, 'pesan_id');
    }
}
