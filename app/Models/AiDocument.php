<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AiDocument extends Model
{
    protected $table = 'ai_documents';

    protected $fillable = [
        'source_table', 'source_id', 'title', 'content', 'embedding', 'access',
    ];

    protected $casts = [
        'embedding' => 'array',
    ];
}
