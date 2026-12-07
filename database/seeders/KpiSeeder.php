<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * ใช้บน local เท่านั้น — อ่านจาก kpi_seeds.json ชุดเดียวกับที่ production ใช้ผ่าน syncJsonSeeds() (insert-only)
 */
class KpiSeeder extends Seeder
{
    public function run(): void
    {
        $content = json_decode(file_get_contents(database_path('seeders/kpi_seeds.json')), true);

        foreach ($content as $table => $records) {
            foreach ($records as $record) {
                $match = array_intersect_key($record['data'], array_flip($record['match_by']));
                if (!DB::table($table)->where($match)->exists()) {
                    DB::table($table)->insert($record['data'] + ['created_at' => now(), 'updated_at' => now()]);
                }
            }
        }
    }
}
