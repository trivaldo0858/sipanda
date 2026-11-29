<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KnowledgeBaseDokumen extends Model
{
    protected $table = 'knowledge_base_dokumen';

    protected $fillable = [
        'versi_id',
        'topik',
        'judul',
        'institusi',
        'tanggal_publikasi',
        'url_sumber',
        'konten',
        'ringkasan',
        'terverifikasi',
    ];

    protected $casts = [
        'tanggal_publikasi' => 'date',
        'terverifikasi' => 'boolean',
    ];

    public function versi()
    {
        return $this->belongsTo(KnowledgeBaseVersi::class, 'versi_id');
    }
}
