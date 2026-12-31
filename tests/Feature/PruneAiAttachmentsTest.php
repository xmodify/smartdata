<?php

namespace Tests\Feature;

use App\Models\AiChatMessage;
use App\Models\AiChatSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class PruneAiAttachmentsTest extends TestCase
{
    use RefreshDatabase;

    public function test_prunes_old_and_orphan_attachments_and_keeps_recent(): void
    {
        Storage::fake('local');
        $disk = Storage::disk('local');

        $user = User::factory()->create(['username' => 'prune_u', 'role' => 'user', 'active' => 'Y']);
        $session = AiChatSession::create([
            'user_id' => $user->id,
            'session_uuid' => (string) Str::uuid(),
            'title' => 'test',
            'target_db' => 'mysql',
            'module_code' => 'warehouse',
        ]);

        $oldPath = "ai_attachments/{$user->id}/old.jpg";
        $newPath = "ai_attachments/{$user->id}/new.jpg";
        $orphanPath = "ai_attachments/{$user->id}/orphan.png";

        $disk->put($oldPath, str_repeat('a', 1024));
        $disk->put($newPath, str_repeat('b', 1024));
        $disk->put($orphanPath, str_repeat('c', 1024));

        // ย้อนเวลาไฟล์เก่าและไฟล์กำพร้าเป็น 45 วันก่อน
        $oldTs = now()->subDays(45)->timestamp;
        touch($disk->path($oldPath), $oldTs);
        touch($disk->path($orphanPath), $oldTs);

        $oldMsg = AiChatMessage::create([
            'session_id' => $session->id,
            'role' => 'user',
            'content' => 'old image',
            'message_type' => 'image',
            'attachments' => [['path' => $oldPath, 'mime_type' => 'image/jpeg', 'filename' => 'old.jpg']],
        ]);
        AiChatMessage::whereKey($oldMsg->id)->update(['created_at' => now()->subDays(45)]);

        $newMsg = AiChatMessage::create([
            'session_id' => $session->id,
            'role' => 'user',
            'content' => 'new image',
            'message_type' => 'image',
            'attachments' => [['path' => $newPath, 'mime_type' => 'image/jpeg', 'filename' => 'new.jpg']],
        ]);

        // 1. Dry run must not delete anything
        $this->artisan('ai:prune-attachments --days=30 --dry-run')->assertSuccessful();
        $this->assertTrue($disk->exists($oldPath));
        $this->assertTrue($disk->exists($orphanPath));
        $this->assertNotNull($oldMsg->fresh()->attachments);

        // 2. Real run deletes old + orphan, clears old metadata, keeps recent intact
        $this->artisan('ai:prune-attachments --days=30')->assertSuccessful();
        $this->assertFalse($disk->exists($oldPath));
        $this->assertFalse($disk->exists($orphanPath));
        $this->assertTrue($disk->exists($newPath));
        $this->assertNull($oldMsg->fresh()->attachments);
        $this->assertNotNull($newMsg->fresh()->attachments);
    }
}
