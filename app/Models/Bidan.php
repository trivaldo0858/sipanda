<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Bidan extends Model
{
    protected $table = 'bidan';
    protected $primaryKey = 'nip';
    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'nip',
        'id_user',
        'nama_bidan',
        'no_telp',
        'alamat_praktik',
    ];

    public function getAlamatPraktikAttribute($value): ?string
    {
        return $value !== null ? Str::title($value) : null;
    }

    public function pengguna()
    {
        return $this->belongsTo(Pengguna::class, 'id_user', 'id_user');
    }

    public function posyandu()
    {
        return $this->hasMany(Posyandu::class, 'id_bidan', 'nip');
    }

    public function imunisasi()
    {
        return $this->hasMany(Imunisasi::class, 'nip_bidan', 'nip');
    }
}
