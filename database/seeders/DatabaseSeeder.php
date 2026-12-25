<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Seed default users if not exist
        if (!User::where('username', '1341800003078')->exists()) {
            User::factory()->create([
                'name' => 'นายศิริฤกษ์ คณาดี',
                'username' => '1341800003078',
                'password' => bcrypt('12345678'),
                'role' => 'admin',
                'active' => 'Y',
                'email' => 'admin@example.com',
            ]);
        }

        if (!User::where('username', 'user01')->exists()) {
            User::factory()->create([
                'name' => 'User Test',
                'username' => 'user01',
                'password' => bcrypt('12345678'),
                'role' => 'user',
                'active' => 'Y',
                'email' => 'user@example.com',
            ]);
        }

        // 2. Auto-seed all JSON files matching database/seeders/*_seeds.json
        $this->syncJsonSeeds();
    }

    /**
     * Scan and sync all *_seeds.json files into database
     */
    public function syncJsonSeeds(): array
    {
        $seedFiles = array_unique(array_merge(
            glob(database_path('seeders/*_seeds.json')) ?: [],
            glob(database_path('*_seeds.json')) ?: []
        ));

        $today = date('Y-m-d');
        $log = [];

        foreach ($seedFiles as $file) {
            $content = json_decode(file_get_contents($file), true);
            if (!is_array($content)) {
                continue;
            }

            foreach ($content as $table => $records) {
                if (!Schema::hasTable($table) || !is_array($records)) {
                    continue;
                }

                // ชุดเริ่มต้นที่ผู้ใช้จัดการต่อเองทั้งหมด: ใส่ครั้งเดียวตอนตารางยังว่าง จะได้ไม่เติมของที่ลบ/ย้ายกลับมา
                if (in_array($table, ['kpi_teams', 'kpi_categories'], true) && DB::table($table)->exists()) {
                    continue;
                }

                $seededCount = 0;
                $updatedCount = 0;

                foreach ($records as $record) {
                    $matchBy = $record['match_by'] ?? [];
                    $data = $record['data'] ?? [];

                    if ($table === 'budget_year' && isset($data['DATE_BEGIN'], $data['DATE_END'])) {
                        $data['ACTIVE'] = ($today >= $data['DATE_BEGIN'] && $today <= $data['DATE_END']) ? 'True' : 'False';
                    }

                    if (empty($matchBy)) {
                        continue;
                    }

                    $matchCondition = [];
                    foreach ($matchBy as $key) {
                        if (isset($data[$key])) {
                            $matchCondition[$key] = $data[$key];
                        }
                    }

                    if (empty($matchCondition)) {
                        continue;
                    }

                    // SAFE-BY-DEFAULT POLICY:
                    // Only explicit master/dictionary lookup tables are allowed to update reference data.
                    // All other tables (configurations, user data, transactions, and ANY future tables) are strictly INSERT-ONLY if not exist.
                    $masterReferenceTables = ['budget_year', 'lookup_hospcode', 'icd10', 'mra_sections', 'mra_criteria', 'ai_knowledge_categories'];
                    // mra_sections / mra_criteria: เกณฑ์ตามคู่มือ MRA สปสช. — ต้องอัปเดตถ้อยคำ/ลำดับ/active บน production ได้
                    // ai_knowledge_categories: ประเภทเอกสารคลังความรู้ดองกี้ — มาตรฐานกลาง แก้ได้ที่ default_seeds.json เท่านั้น (ไม่มีหน้าจัดการ)
                    $isMasterTable = in_array($table, $masterReferenceTables);

                    $existing = DB::table($table)->where($matchCondition)->first();
                    if ($existing) {
                        // If it's a master reference table, sync updated definitions/active status only if changed
                        if ($isMasterTable) {
                            $needsUpdate = false;
                            foreach ($data as $k => $v) {
                                if (property_exists($existing, $k) && strval($existing->$k) !== strval($v)) {
                                    $needsUpdate = true;
                                    break;
                                }
                            }

                            if ($needsUpdate) {
                                $updateData = $data;
                                if (Schema::hasColumn($table, 'updated_at')) {
                                    $updateData['updated_at'] = now();
                                }
                                DB::table($table)->where($matchCondition)->update($updateData);
                                $updatedCount++;
                            }
                        }
                        // For all other tables (present and future): PRESERVE EXISTING DATA, NEVER OVERWRITE!
                    } else {
                        // Record does not exist -> Safe initial insertion
                        $insertData = $data;
                        if (Schema::hasColumn($table, 'created_at')) {
                            $insertData['created_at'] = now();
                        }
                        if (Schema::hasColumn($table, 'updated_at')) {
                            $insertData['updated_at'] = now();
                        }
                        DB::table($table)->insert($insertData);
                        $seededCount++;
                    }
                }

                if ($seededCount > 0 || $updatedCount > 0) {
                    $msgParts = [];
                    if ($seededCount > 0) $msgParts[] = "เพิ่ม {$seededCount} รายการ";
                    if ($updatedCount > 0) $msgParts[] = "อัปเดต {$updatedCount} รายการ";
                    $log[] = "{$table} (" . implode(', ', $msgParts) . ")";
                }
            }
        }

        // Sync 9-module RBAC registry & default roles safely (idempotent)
        try {
            if (Schema::hasTable('sys_modules') && Schema::hasTable('sys_sub_modules')) {
                (new ModuleRegistrySeeder())->run();
                \App\Services\PermissionService::clearAllCaches();
                $log[] = 'sys_modules & RBAC registry (ซิงค์เรียบร้อย)';
            }
        } catch (\Throwable $e) {
            $log[] = 'sys_modules warning: ' . $e->getMessage();
        }

        // One-time idempotent migration: move legacy welfare.my_loans assignments into welfare_loan_queues
        try {
            $migratedLoans = \App\Models\WelfareLoanQueue::migrateLegacySubModuleAssignments();
            if ($migratedLoans > 0) {
                $log[] = "welfare_loan_queues (ย้ายสิทธิ์เดิม {$migratedLoans} รายการ)";
            }
        } catch (\Throwable $e) {
            $log[] = 'welfare_loan_queues warning: ' . $e->getMessage();
        }

        // One-time idempotent migration: merge bundled passbook permissions (welfare.cash_book/loan_book -> welfare.index)
        try {
            $mergedSubs = \App\Services\PermissionService::migrateBundledSubModules();
            if ($mergedSubs > 0) {
                $log[] = "sys_user_sub_modules (ยุบรวมสิทธิ์สมุดบัญชี {$mergedSubs} รายการ)";
            }
        } catch (\Throwable $e) {
            $log[] = 'bundled sub-modules warning: ' . $e->getMessage();
        }

        return $log;
    }
}
