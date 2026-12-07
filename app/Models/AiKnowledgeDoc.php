<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class AiKnowledgeDoc extends Model
{
    /** ที่เก็บไฟล์ต้นฉบับ: storage/app/private — เปิดได้ผ่านปุ่มที่ตรวจสิทธิ์เท่านั้น */
    public const DISK = 'local';

    protected $table = 'ai_knowledge_docs';
    protected $fillable = [
        'title',
        'category',
        'module_code',
        'filename',
        'file_path',
        'file_size',
        'file_type',
        'status',
        'error_message',
        'chunks_count',
        'embedded_model',
        'uploaded_by'
    ];

    public function chunks(): HasMany
    {
        return $this->hasMany(AiKnowledgeChunk::class, 'doc_id')->orderBy('chunk_index', 'asc');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function getFormattedFileSizeAttribute(): string
    {
        $bytes = $this->file_size;
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        } elseif ($bytes >= 1024) {
            return number_format($bytes / 1024, 2) . ' KB';
        }
        return $bytes . ' B';
    }

    public function getStoragePathAttribute(): string
    {
        $private = Storage::disk(self::DISK)->path($this->file_path);
        $legacy = Storage::disk('public')->path($this->file_path);

        // ไฟล์ที่อัปไว้ก่อนย้ายมาเก็บแบบส่วนตัว ยังอ่านได้จนกว่าจะถูกย้าย
        return !file_exists($private) && file_exists($legacy) ? $legacy : $private;
    }

    /**
     * ย้ายไฟล์ที่เคยเก็บในโฟลเดอร์ public (เปิดผ่าน URL ได้โดยไม่ล็อกอิน) ไปพื้นที่ส่วนตัว — รันซ้ำได้
     * ลบต้นทางเมื่อคัดลอกครบขนาดแล้วเท่านั้น
     *
     * @return array{moved: int, failed: int}
     */
    public static function moveFilesToPrivate(): array
    {
        $from = Storage::disk('public');
        $to = Storage::disk(self::DISK);
        $result = ['moved' => 0, 'failed' => 0];

        foreach ($from->allFiles('knowledge') as $path) {
            $stream = $from->readStream($path);
            if ($stream) {
                $to->writeStream($path, $stream);
                if (is_resource($stream)) {
                    fclose($stream);
                }
            }
            clearstatcache();

            $copied = $stream && $to->exists($path) && $to->size($path) === $from->size($path);
            $result[$copied && $from->delete($path) ? 'moved' : 'failed']++;
        }

        return $result;
    }

    /**
     * Cascade delete: storage file + chunks + record
     */
    public function deleteWithFiles(): bool
    {
        // 1. Delete physical file from storage
        foreach ([self::DISK, 'public'] as $disk) {
            if ($this->file_path && Storage::disk($disk)->exists($this->file_path)) {
                Storage::disk($disk)->delete($this->file_path);
            }
        }

        // 2. Delete all related chunks
        $this->chunks()->delete();

        // 3. Delete this doc record
        return $this->delete();
    }
}
