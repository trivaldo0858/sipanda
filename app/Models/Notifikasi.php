<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class Notifikasi extends Model
{
    protected $table = 'notifikasi';
    protected $primaryKey = 'id_notifikasi';

    protected $fillable = [
        'id_user',
        'nik_anak',
        'pesan',
        'tgl_kirim',
        'status',
        'jenis_notif',
    ];

    protected $casts = [
        'tgl_kirim' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $notifikasi): void {
            // Skema notifikasi SIPANDA memakai nik_anak (tanpa kolom id_user).
            // Jangan menyisipkan id_user agar kompatibel dengan DB aktual.
            if (! array_key_exists('id_user', $notifikasi->getAttributes())) {
                return;
            }

            // Jika kolom id_user memang tidak ada di tabel, buang atributnya.
            try {
                if (! \Illuminate\Support\Facades\Schema::hasColumn($notifikasi->getTable(), 'id_user')) {
                    unset($notifikasi->attributes['id_user']);
                }
            } catch (\Throwable $e) {
                unset($notifikasi->attributes['id_user']);
            }
        });
    }

    public static function resolveRecipientId(?string $nikAnak): int|string|null
    {
        if ($nikAnak !== null) {
            $anak = Anak::query()->find($nikAnak);

            if ($anak && method_exists($anak, 'orangTua')) {
                $idUser = $anak->orangTua?->id_user;

                if ($idUser !== null) {
                    return $idUser;
                }
            }
        }

        return Auth::id();
    }

    public function anak()
    {
        return $this->belongsTo(Anak::class, 'nik_anak', 'nik_anak');
    }

    public function isBelumDibaca(): bool
    {
        return $this->status === 'Belum Dibaca';
    }
}
