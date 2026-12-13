<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pemeriksaan extends Model
{
    protected $table = 'pemeriksaan';
    protected $primaryKey = 'id_periksa';

    protected $fillable = [
        'nik_anak',
        'id_posyandu',
        'tgl_periksa',
        'berat_badan',
        'tinggi_badan',
        'lingkar_kepala',
        'keluhan',
    ];

    protected $casts = [
        'tgl_periksa' => 'date',
        'berat_badan' => 'float',
        'tinggi_badan' => 'float',
        'lingkar_kepala' => 'float',
    ];

    public function anak()
    {
        return $this->belongsTo(
            Anak::class,
            'nik_anak',
            'nik_anak'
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
}
