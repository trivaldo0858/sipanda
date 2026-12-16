<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Notifikasi extends Model
{
    protected $table = 'notifikasi';
    protected $primaryKey = 'id_notifikasi';

    protected $fillable = [
        'nik_anak',
        'pesan',
        'tgl_kirim',
        'status',
        'jenis_notif',
    ];

    protected $casts = [
        'tgl_kirim' => 'datetime',
    ];

    public function anak()
    {
        return $this->belongsTo(Anak::class, 'nik_anak', 'nik_anak');
    }

    public function isBelumDibaca(): bool
    {
        return $this->status === 'Belum Dibaca';
    }
}
