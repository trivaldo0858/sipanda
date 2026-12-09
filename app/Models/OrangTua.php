<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrangTua extends Model
{
    protected $table = 'orang_tua';

    protected $primaryKey = 'id_user';

    protected $keyType = 'int';

    public $incrementing = false;

    protected $fillable = [
        'id_user',
        'nama_ibu',
        'nama_ayah',
        'alamat',
    ];

    public function pengguna()
    {
        return $this->belongsTo(
            Pengguna::class,
            'id_user',
            'id_user'
        );
    }

    public function anak()
    {
        return $this->hasOne(
            Anak::class,
            'id_user',
            'id_user'
        );
    }
}
