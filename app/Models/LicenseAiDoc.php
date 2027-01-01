<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LicenseAiDoc extends Model
{
    use HasFactory;

    protected $table = 'license_ai_docs';

    protected $fillable = [
        'program_id',
        'title',
        'filename',
        'file_path',
        'file_type',
        'file_size',
        'status',
        'chunk_count',
        'embed_model',
        'error_message',
        'uploaded_by',
    ];

    public function program()
    {
        return $this->belongsTo(LicenseProgram::class, 'program_id');
    }

    public function chunks()
    {
        return $this->hasMany(LicenseAiChunk::class, 'doc_id')->orderBy('chunk_index');
    }
}
