<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * ดึงตำแหน่ง/หน่วยงานของผู้ใช้จาก backoffice.hrd_person (อ่านอย่างเดียว)
 *
 * - จับคู่ users.username = hrd_person.HR_CID (ใช้เป็นเงื่อนไขเท่านั้น ไม่เก็บและไม่ส่งออก)
 * - ไม่เปลี่ยนสิทธิ์ใด ๆ · จับคู่ไม่ได้จะคงข้อมูลเดิม
 * - ออกแบบ: docs/pdpa/design.md ข้อ 4
 */
class StaffProfileSyncService
{
    /** คอลัมน์ที่คัดลอกมา => ป้ายที่แสดงในรายการเปลี่ยนแปลง (null = ไม่ต้องแสดง) */
    private const FIELDS = [
        'hr_person_id' => null,
        'position_name' => 'ตำแหน่ง',
        'department_id' => null,
        'department_name' => 'หน่วยงาน',
        'person_type_name' => 'ประเภทบุคลากร',
        'hr_status_name' => 'สถานะการทำงาน',
        'profession_code' => 'วิชาชีพ',
    ];

    public static function professionFromPosition(?string $position): ?string
    {
        $position = trim((string) $position);
        if ($position === '') {
            return null;
        }
        foreach (config('professions') as $code => $profession) {
            if ($profession['pattern'] !== null && preg_match($profession['pattern'], $position)) {
                return $code;
            }
        }

        return 'other';
    }

    public static function professionLabel(?string $code): string
    {
        return config("professions.{$code}.label") ?? '-';
    }

    /**
     * @param Collection<int, User> $users
     * @param bool $apply false = ดูว่าจะเปลี่ยนอะไรเท่านั้น
     * @return array{changes: array<int, array>, unmatched: array<int, array>, unchanged: int}
     *
     * @throws \Throwable เมื่อติดต่อ Backoffice ไม่ได้ (ไม่มีการแก้ข้อมูลใด ๆ)
     */
    public function sync(Collection $users, bool $apply = true): array
    {
        $staff = $this->fetchStaff($users->pluck('username')->all());
        $result = ['changes' => [], 'unmatched' => [], 'unchanged' => 0];

        foreach ($users as $user) {
            $row = $staff[(string) $user->username] ?? null;
            if ($row === null) {
                $result['unmatched'][] = ['user_id' => $user->id, 'name' => $user->name];
                continue;
            }

            $new = [
                'hr_person_id' => (int) $row->hr_person_id,
                'position_name' => $row->position_name,
                'department_id' => $row->department_id !== null ? (int) $row->department_id : null,
                'department_name' => $row->department_name,
                'person_type_name' => $row->person_type_name,
                'hr_status_name' => $row->hr_status_name,
                // วิชาชีพที่ผู้ดูแลแก้เองต้องไม่ถูกเขียนทับ
                'profession_code' => $user->profession_is_manual
                    ? $user->profession_code
                    : self::professionFromPosition($row->position_name),
            ];

            $diff = [];
            $changed = false;
            foreach (self::FIELDS as $field => $label) {
                if ((string) $user->{$field} === (string) $new[$field]) {
                    continue;
                }
                $changed = true;
                if ($label !== null) {
                    $isProfession = $field === 'profession_code';
                    $diff[] = [
                        'label' => $label,
                        'old' => $isProfession ? self::professionLabel($user->{$field}) : ($user->{$field} ?: '-'),
                        'new' => $isProfession ? self::professionLabel($new[$field]) : ($new[$field] ?: '-'),
                    ];
                }
            }

            if ($changed) {
                $result['changes'][] = ['user_id' => $user->id, 'name' => $user->name, 'fields' => $diff];
            } else {
                $result['unchanged']++;
            }

            if ($apply) {
                $user->forceFill($new + ['hr_synced_at' => now()])->save();
            }
        }

        return $result;
    }

    /**
     * @param array<int, string> $usernames
     * @return array<string, object> keyed by username
     */
    private function fetchStaff(array $usernames): array
    {
        $cids = array_values(array_filter($usernames, fn ($u) => preg_match('/^\d{13}$/', (string) $u) === 1));
        $staff = [];

        foreach (array_chunk($cids, 500) as $chunk) {
            $in = implode(',', array_fill(0, count($chunk), '?'));
            // คนเดียวมีหลายแถวได้ (กลับเข้าทำงานใหม่): เรียงให้แถวที่ทำงานปกติและใหม่สุดถูกเขียนทับเป็นลำดับสุดท้าย
            $rows = DB::connection('backoffice')->select(
                "SELECT p.HR_CID AS match_key, p.ID AS hr_person_id, pos.HR_POSITION_NAME AS position_name,
                        d.HR_DEPARTMENT_SUB_SUB_ID AS department_id, d.HR_DEPARTMENT_SUB_SUB_NAME AS department_name,
                        t.HR_PERSON_TYPE_NAME AS person_type_name, s.HR_STATUS_NAME AS hr_status_name
                 FROM hrd_person p
                 LEFT JOIN hrd_position pos ON pos.HR_POSITION_ID = p.HR_POSITION_ID
                 LEFT JOIN hrd_department_sub_sub d ON d.HR_DEPARTMENT_SUB_SUB_ID = p.HR_DEPARTMENT_SUB_SUB_ID
                 LEFT JOIN hrd_person_type t ON t.HR_PERSON_TYPE_ID = p.HR_PERSON_TYPE_ID
                 LEFT JOIN hrd_status s ON s.HR_STATUS_ID = p.HR_STATUS_ID
                 WHERE p.HR_CID IN ($in)
                 ORDER BY CASE WHEN p.HR_STATUS_ID = 1 THEN 1 ELSE 0 END, p.ID",
                $chunk
            );
            foreach ($rows as $row) {
                $staff[(string) $row->match_key] = $row;
            }
        }

        return $staff;
    }
}
