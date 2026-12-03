<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SysModule extends Model
{
    protected $table = 'sys_modules';

    protected $fillable = [
        'code',
        'name',
        'short_name',
        'description',
        'group_code',
        'icon',
        'color',
        'entry_route',
        'ai_system_prompt',
        'ai_target_db',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function subModules(): HasMany
    {
        return $this->hasMany(SysSubModule::class, 'module_id')->orderBy('sort_order');
    }

    public function activeSubModules(): HasMany
    {
        return $this->hasMany(SysSubModule::class, 'module_id')
            ->where('is_active', true)
            ->orderBy('sort_order');
    }

    public static function groupLabels(): array
    {
        return [
            'analytics' => [
                'title' => 'ระบบรายงานและวิเคราะห์ข้อมูล',
                'subtitle' => 'รายงานสถิติและข้อมูลเชิงลึกจากฐานข้อมูล HOSxP, BackOffice และจอแสดงผลแบบเรียลไทม์',
                'icon' => 'fas fa-chart-pie',
                'badge_color' => '#0268c7',
            ],
            'operations' => [
                'title' => 'ระบบงานปฏิบัติการ',
                'subtitle' => 'ระบบบันทึก จัดการ แก้ไขข้อมูล และปฏิบัติงานเฉพาะด้านภายในโรงพยาบาล',
                'icon' => 'fas fa-layer-group',
                'badge_color' => '#0d9488',
            ],
            'admin' => [
                'title' => 'ผู้ดูแลระบบและโครงสร้างพื้นฐาน',
                'subtitle' => 'ตั้งค่าระบบ จัดการผู้ใช้งาน สิทธิ์โมดูล เฝ้าระวังระบบ และฐานความรู้ AI (RAG)',
                'icon' => 'fas fa-shield-halved',
                'badge_color' => '#475569',
            ],
        ];
    }
}
