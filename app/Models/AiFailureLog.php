<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * คำถามที่ดองกี้ตอบพลาด/ต้องแก้ — ไม่เก็บผลลัพธ์ข้อมูล (PDPA) เก็บเฉพาะคำถาม SQL และสาเหตุ
 */
class AiFailureLog extends Model
{
    public const KINDS = [
        'error' => 'SQL ผิดพลาด',
        'refused' => 'ถูกปฏิเสธ (ความปลอดภัย)',
        'empty' => 'ผลว่าง',
        'repaired' => 'ต้องแก้ SQL',
        'thumbs_down' => 'ผู้ใช้ไม่พอใจ',
    ];

    public const STATUSES = [
        'new' => 'ใหม่',
        'reviewed' => 'ตรวจแล้ว',
        'fixed' => 'แก้แล้ว',
        'ignored' => 'ไม่ต้องแก้',
    ];

    protected $table = 'ai_failure_logs';

    protected $fillable = [
        'message_id', 'user_id', 'module_code', 'kind', 'provider', 'model', 'question', 'reason',
        'first_sql', 'final_sql', 'repair_rounds', 'execution_ms', 'expected_sql', 'status', 'admin_note', 'reviewed_by',
    ];
}
