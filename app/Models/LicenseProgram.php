<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LicenseProgram extends Model
{
    use HasFactory;

    protected $table = 'license_programs';

    protected $fillable = [
        'name',
        'code',
        'description',
        'language',
        'github_token',
        'ai_provider',
        'ai_api_url',
        'ai_api_key',
        'ai_model_fast',
        'ai_model_deep',
    ];

    protected $hidden = [
        'ai_api_key',
    ];

    protected $casts = [
        'ai_api_key' => 'encrypted',
    ];

    public function getMaskedAiKeyAttribute(): string
    {
        try {
            $k = (string) ($this->ai_api_key ?? '');
        } catch (\Throwable) {
            return 'ตั้งค่าแล้ว (อ่านไม่ได้)';
        }
        if ($k === '') {
            return '';
        }
        return '••••' . mb_substr($k, -4);
    }

    public function aiDocs()
    {
        return $this->hasMany(LicenseAiDoc::class, 'program_id');
    }

    public function aiChunks()
    {
        return $this->hasMany(LicenseAiChunk::class, 'program_id');
    }

    /**
     * Get the licenses for the program.
     */
    public function licenses()
    {
        return $this->hasMany(License::class, 'program_id');
    }

    /**
     * Get the modules for the program.
     */
    public function modules()
    {
        return $this->hasMany(LicenseModule::class, 'program_id');
    }
}
