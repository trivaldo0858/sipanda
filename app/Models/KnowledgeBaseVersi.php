<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KnowledgeBaseVersi extends Model
{
    protected $table = 'knowledge_base_versi';

    protected $fillable = [
        'status',
        'is_active',
        'started_at',
        'finished_at',
        'meta',
        'error_message',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
        'meta' => 'array',
    ];

    public function dokumen()
    {
        return $this->hasMany(KnowledgeBaseDokumen::class, 'versi_id');
    }
}
