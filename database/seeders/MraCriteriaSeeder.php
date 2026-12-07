<?php

namespace Database\Seeders;

use App\Models\MraCriteria;
use App\Models\MraSection;
use Illuminate\Database\Seeder;

/**
 * เกณฑ์ประเมินความสมบูรณ์เวชระเบียน (MRA) ตามคู่มือ Medical Record Audit Guideline สปสช. 2563
 * (docs/mra/nhso_mra_guideline_2563.pdf — ผู้ป่วยนอก หน้า 15–30, ผู้ป่วยใน หน้า 33–58)
 *
 * แหล่งข้อมูลเดียว: database/seeders/mra_criteria_seeds.json
 *  - Production: ปุ่มอัปเกรดโครงสร้าง (DatabaseSeeder::syncJsonSeeds) — mra_sections / mra_criteria
 *    อยู่ใน $masterReferenceTables จึงอัปเดตถ้อยคำ/ลำดับ/active ของแถวเดิมด้วย
 *  - Local: รันคลาสนี้เพื่ออัปเดตถ้อยคำเกณฑ์ที่มีอยู่แล้วด้วย (updateOrCreate)
 *      php artisan db:seed --class=MraCriteriaSeeder
 */
class MraCriteriaSeeder extends Seeder
{
    public function run(): void
    {
        $json = json_decode(file_get_contents(database_path('seeders/mra_criteria_seeds.json')), true);

        foreach (['mra_sections' => MraSection::class, 'mra_criteria' => MraCriteria::class] as $table => $model) {
            foreach ($json[$table] ?? [] as $record) {
                $data = $record['data'];
                $match = array_intersect_key($data, array_flip($record['match_by']));
                $model::updateOrCreate($match, $data);
            }
        }
    }
}
