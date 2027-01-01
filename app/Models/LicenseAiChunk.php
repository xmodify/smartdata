<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LicenseAiChunk extends Model
{
    use HasFactory;

    protected $table = 'license_ai_chunks';

    protected $fillable = [
        'doc_id',
        'program_id',
        'chunk_index',
        'page_number',
        'content',
        'embedding',
        'embedding_dim',
        'embed_model',
    ];

    protected $casts = [
        'embedding' => 'array',
    ];

    public function document()
    {
        return $this->belongsTo(LicenseAiDoc::class, 'doc_id');
    }

    public function program()
    {
        return $this->belongsTo(LicenseProgram::class, 'program_id');
    }
}
