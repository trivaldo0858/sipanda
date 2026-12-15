<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JadwalPelayananBidan extends Model
{
    protected $table = 'jadwal_pelayanan_bidan';

    protected $fillable = [
        'nip_bidan',
        'hari',
        'jam_mulai',
        'jam_selesai',
    ];

    protected $casts = [
        'hari' => 'integer',
    ];

    public function bidan()
    {
        return $this->belongsTo(Bidan::class, 'nip_bidan', 'nip');
    }
}
