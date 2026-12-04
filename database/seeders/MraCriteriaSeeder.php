<?php

namespace Database\Seeders;

use App\Models\MraCriteria;
use Illuminate\Database\Seeder;

/**
 * เกณฑ์ประเมินความสมบูรณ์เวชระเบียน (MRA)
 *
 * แหล่งข้อมูลเดียว: database/seeders/mra_criteria_seeds.json
 *  - Production: ปุ่มอัปเกรดโครงสร้าง (DatabaseSeeder::syncJsonSeeds) เพิ่มเฉพาะข้อที่ยังไม่มี (insert-only)
 *  - Local: รันคลาสนี้เพื่ออัปเดตถ้อยคำเกณฑ์ที่มีอยู่แล้วด้วย (updateOrCreate)
 *      php artisan db:seed --class=MraCriteriaSeeder
 *
 * ⚠ ถ้อยคำเกณฑ์ควรตรวจทานให้ตรงกับคู่มือ MRA ฉบับที่โรงพยาบาลใช้จริง
 */
class MraCriteriaSeeder extends Seeder
{
    public function run(): void
    {
        $json = json_decode(file_get_contents(database_path('seeders/mra_criteria_seeds.json')), true);

        foreach ($json['mra_criteria'] ?? [] as $record) {
            $data = $record['data'];
            $match = array_intersect_key($data, array_flip($record['match_by']));
            MraCriteria::updateOrCreate($match, $data);
        }
    }
}
