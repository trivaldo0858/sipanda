<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Laporan extends Model
{
    protected $table = 'laporan';

    protected $primaryKey = 'id_laporan';

    protected $fillable = [
        'id_user',
        'id_posyandu',
        'jenis_laporan',
        'periode_awal',
        'periode_akhir',
        'tgl_cetak',
    ];

    protected $casts = [
        'id_user' => 'integer',
        'id_posyandu' => 'integer',
        'periode_awal' => 'date',
        'periode_akhir' => 'date',
        'tgl_cetak' => 'date',
    ];

    public function pengguna()
    {
        return $this->belongsTo(
            Pengguna::class,
            'id_user',
            'id_user'
        );
    }

    public function posyandu()
    {
        return $this->belongsTo(
            Posyandu::class,
            'id_posyandu',
            'id_posyandu'
        );
    }

    public function bidan()
    {
        return $this->hasOneThrough(
            Bidan::class,
            Pengguna::class,
            'id_user',
            'id_user',
            'id_user',
            'id_user'
        );
    }
}
