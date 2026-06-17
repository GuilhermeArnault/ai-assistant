<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class DocumentChunk extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'content',
        'embeddings',
    ];

    protected $casts = [
        'embeddings' => 'string',
    ];
}
