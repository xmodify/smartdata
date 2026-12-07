<?php

namespace Tests\Feature;

use App\Models\AiChatMessage;
use App\Models\AiChatSession;
use App\Models\AiFailureLog;
use App\Models\AiSetting;
use App\Models\User;
use App\Services\Ai\AiFailureLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AiFailureLogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.url' => 'http://localhost']);
        \Illuminate\Support\Facades\URL::forceRootUrl('http://localhost');
    }

    public function test_classifies_only_real_quality_problems(): void
    {
        $l = app(AiFailureLogger::class);

        $this->assertSame('error', $l->classify(['success' => false, 'mode' => 'sql', 'raw_error' => "Unknown column 'x'", 'content' => 'ขออภัยครับ ระบบไม่พบข้อมูล']));
        $this->assertSame('refused', $l->classify(['success' => false, 'mode' => 'sql', 'raw_error' => 'x', 'content' => 'ไม่ผ่านเกณฑ์ความปลอดภัย']));
        $this->assertSame('repaired', $l->classify(['success' => true, 'mode' => 'sql', 'repair_rounds' => 1, 'count' => 3, 'sql' => 'SELECT 1']));
        $this->assertSame('repaired', $l->classify(['success' => true, 'mode' => 'sql', 'empty_review' => 'fixed', 'count' => 2, 'sql' => 'SELECT 1']));
        $this->assertSame('empty', $l->classify(['success' => true, 'mode' => 'sql', 'count' => 0, 'sql' => 'SELECT 1']));
        // ปกติ / โควตา / redirect / ไม่ใช่ SQL → ไม่เก็บ
        $this->assertNull($l->classify(['success' => true, 'mode' => 'sql', 'count' => 5, 'sql' => 'SELECT 1']));
        $this->assertNull($l->classify(['success' => false, 'mode' => 'sql', 'content' => 'โควตาการใช้งาน AI เต็ม']));
        $this->assertNull($l->classify(['success' => true, 'mode' => 'redirect']));
        $this->assertNull($l->classify(['success' => true, 'mode' => 'rag']));
    }

    public function test_record_masks_pii_and_never_stores_result_rows(): void
    {
        app(AiFailureLogger::class)->recordFromResult([
            'success' => true, 'mode' => 'sql', 'count' => 2, 'repair_rounds' => 1,
            'first_sql' => 'SELECT bad FROM t', 'sql' => 'SELECT good FROM t', 'model' => 'gemini-3.5-flash-lite',
            'rows' => [['cid' => '1234567890123']],
        ], ['message_id' => 9, 'user_id' => 1, 'module_code' => 'complain', 'provider' => 'gemini',
            'question' => 'ผู้ป่วยเลขบัตร 1-2345-67890-12-3 โทร 081-234-5678 มีกี่ราย']);

        $log = AiFailureLog::first();
        $this->assertSame('repaired', $log->kind);
        $this->assertStringNotContainsString('67890', $log->question);
        $this->assertStringNotContainsString('234-5678', $log->question);
        $this->assertStringContainsString('[เลขบัตร]', $log->question);
        $this->assertStringContainsString('[เบอร์โทร]', $log->question);
        $this->assertSame('SELECT bad FROM t', $log->first_sql);
        $this->assertStringNotContainsString('1234567890123', json_encode($log->toArray()));
    }

    private function chat(User $owner): AiChatMessage
    {
        $session = AiChatSession::create(['user_id' => $owner->id, 'session_uuid' => 'u-' . $owner->id, 'module_code' => 'complain']);
        AiChatMessage::create(['session_id' => $session->id, 'role' => 'user', 'content' => 'ขอสถิติเรื่องร้องเรียน']);

        return AiChatMessage::create(['session_id' => $session->id, 'role' => 'assistant', 'content' => 'คำตอบ', 'generated_sql' => 'SELECT 1']);
    }

    public function test_thumbs_down_saves_question_for_owner_only(): void
    {
        AiSetting::set('copilot_enabled', 'Y');
        $owner = User::factory()->create(['role' => 'admin', 'username' => 'owner1', 'active' => 'Y']);
        $other = User::factory()->create(['role' => 'admin', 'username' => 'other1', 'active' => 'Y']);
        $msg = $this->chat($owner);

        $this->actingAs($other)->postJson(route('ai.chat.feedback'), ['message_id' => $msg->id])->assertStatus(404);
        $this->assertSame(0, AiFailureLog::count());

        $this->actingAs($owner)->postJson(route('ai.chat.feedback'), ['message_id' => $msg->id, 'note' => 'ตัวเลขไม่ตรง'])
            ->assertOk()->assertJson(['success' => true]);
        $this->actingAs($owner)->postJson(route('ai.chat.feedback'), ['message_id' => $msg->id, 'note' => 'ตัวเลขไม่ตรง'])->assertOk();

        $this->assertSame(1, AiFailureLog::count()); // กดซ้ำไม่เพิ่มแถว
        $log = AiFailureLog::first();
        $this->assertSame('thumbs_down', $log->kind);
        $this->assertSame('ขอสถิติเรื่องร้องเรียน', $log->question);
        $this->assertSame('complain', $log->module_code);
    }

    public function test_admin_page_lists_and_updates_expected_sql_admin_only(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'username' => \App\Services\PermissionService::SUPER_ADMIN_USERNAME, 'active' => 'Y']);
        $user = User::factory()->create(['role' => 'user', 'username' => 'usr', 'active' => 'Y']);
        $log = AiFailureLog::create(['kind' => 'empty', 'question' => 'ทดสอบคำถามว่าง', 'module_code' => 'complain']);

        $this->actingAs($user)->get(route('admin.ai.failures'))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.ai.failures'))->assertOk()->assertSee('ทดสอบคำถามว่าง');

        $this->actingAs($admin)->put(route('admin.ai.failures.update', $log->id), [
            'status' => 'fixed', 'expected_sql' => 'SELECT COUNT(*) FROM customer_complains', 'admin_note' => 'ตรวจแล้ว',
        ])->assertRedirect();
        $log->refresh();
        $this->assertSame('fixed', $log->status);
        $this->assertSame($admin->id, (int) $log->reviewed_by);
        $this->assertStringContainsString('customer_complains', $log->expected_sql);
    }
}
