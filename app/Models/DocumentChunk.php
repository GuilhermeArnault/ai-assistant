<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class DocumentChunk extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'user_id',
        'document_id',
        'chunk_index',
        'content',
        'token_count',
        'meta_data',
        'embeddings',
    ];

    protected $casts = [
        'embeddings' => 'string',
    ];
}
