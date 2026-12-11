<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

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
        $foreignKey = Schema::hasColumn('anak', 'nik_orang_tua')
            && Schema::hasColumn('orang_tua', 'nik_orang_tua')
                ? 'nik_orang_tua'
                : 'id_user';

        return $this->hasMany(Anak::class, $foreignKey, $foreignKey);
    }
}
