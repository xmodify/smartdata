<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class StaffSearchService
{
    /**
     * Search active hospital staff across `backoffice.hrd_person` and SmartData `users`.
     * Empty query returns the first N active staff so focus/click shows immediate suggestions.
     *
     * @return array<int, array{cid:string, user_id:?int, name:string, position:string, department:string, phone:string, source:string}>
     */
    public static function search(string $query = '', int $limit = 20): array
    {
        $q = trim($query);
        $limit = max(1, min(50, $limit));
        $results = [];
        $seenCids = [];

        // 1. Primary source: backoffice.hrd_person (active staff)
        try {
            if ($q === '') {
                $rows = DB::connection('backoffice')->select("
                    SELECT hr.HR_CID as cid,
                           TRIM(CONCAT(COALESCE(hrp.HR_PREFIX_NAME, ''), COALESCE(hr.HR_FNAME, ''), ' ', COALESCE(hr.HR_LNAME, ''))) as full_name,
                           COALESCE(hr.POSITION_IN_WORK, '') as position,
                           COALESCE(hrds.HR_DEPARTMENT_SUB_SUB_NAME, hrd.HR_DEPARTMENT_NAME, '') as department,
                           COALESCE(hr.HR_PHONE, '') as phone
                    FROM hrd_person hr
                    LEFT JOIN hrd_prefix hrp ON hrp.HR_PREFIX_ID = hr.HR_PREFIX_ID
                    LEFT JOIN hrd_department hrd ON hrd.HR_DEPARTMENT_ID = hr.HR_DEPARTMENT_ID
                    LEFT JOIN hrd_department_sub_sub hrds ON hrds.HR_DEPARTMENT_SUB_SUB_ID = hr.HR_DEPARTMENT_SUB_SUB_ID
                    WHERE hr.HR_STATUS_ID = 1
                    ORDER BY hr.HR_FNAME, hr.HR_LNAME
                    LIMIT {$limit}
                ");
            } else {
                $like = "%{$q}%";
                $rows = DB::connection('backoffice')->select("
                    SELECT hr.HR_CID as cid,
                           TRIM(CONCAT(COALESCE(hrp.HR_PREFIX_NAME, ''), COALESCE(hr.HR_FNAME, ''), ' ', COALESCE(hr.HR_LNAME, ''))) as full_name,
                           COALESCE(hr.POSITION_IN_WORK, '') as position,
                           COALESCE(hrds.HR_DEPARTMENT_SUB_SUB_NAME, hrd.HR_DEPARTMENT_NAME, '') as department,
                           COALESCE(hr.HR_PHONE, '') as phone
                    FROM hrd_person hr
                    LEFT JOIN hrd_prefix hrp ON hrp.HR_PREFIX_ID = hr.HR_PREFIX_ID
                    LEFT JOIN hrd_department hrd ON hrd.HR_DEPARTMENT_ID = hr.HR_DEPARTMENT_ID
                    LEFT JOIN hrd_department_sub_sub hrds ON hrds.HR_DEPARTMENT_SUB_SUB_ID = hr.HR_DEPARTMENT_SUB_SUB_ID
                    WHERE hr.HR_STATUS_ID = 1
                      AND (
                          hr.HR_FNAME LIKE ?
                          OR hr.HR_LNAME LIKE ?
                          OR CONCAT(COALESCE(hrp.HR_PREFIX_NAME, ''), COALESCE(hr.HR_FNAME, ''), ' ', COALESCE(hr.HR_LNAME, '')) LIKE ?
                          OR CONCAT(COALESCE(hr.HR_FNAME, ''), ' ', COALESCE(hr.HR_LNAME, '')) LIKE ?
                          OR hr.HR_CID LIKE ?
                          OR hr.POSITION_IN_WORK LIKE ?
                          OR hrds.HR_DEPARTMENT_SUB_SUB_NAME LIKE ?
                          OR hrd.HR_DEPARTMENT_NAME LIKE ?
                      )
                    ORDER BY hr.HR_FNAME, hr.HR_LNAME
                    LIMIT {$limit}
                ", [$like, $like, $like, $like, $like, $like, $like, $like]);
            }

            $cidsToLookup = array_values(array_filter(array_map(fn ($r) => trim((string) ($r->cid ?? '')), $rows)));
            $userMap = !empty($cidsToLookup)
                ? User::whereIn('username', $cidsToLookup)->pluck('id', 'username')->toArray()
                : [];

            foreach ($rows as $r) {
                $cid = trim((string) ($r->cid ?? ''));
                $results[] = [
                    'cid'        => $cid,
                    'user_id'    => ($cid !== '' && isset($userMap[$cid])) ? (int) $userMap[$cid] : null,
                    'name'       => trim((string) ($r->full_name ?? '')),
                    'position'   => trim((string) ($r->position ?? '')),
                    'department' => trim((string) ($r->department ?? '')),
                    'phone'      => trim((string) ($r->phone ?? '')),
                    'source'     => 'HRD',
                ];
                if ($cid !== '') {
                    $seenCids[$cid] = true;
                }
            }
        } catch (\Throwable $e) {
            // fallback gracefully to SmartData users table
        }

        // 2. Supplement from SmartData users table (deduplicated by CID)
        $userQuery = User::where('active', 'Y');
        if ($q !== '') {
            $userQuery->where(function ($query) use ($q) {
                $query->where('name', 'like', "%{$q}%")
                    ->orWhere('username', 'like', "%{$q}%");
            });
        }
        $users = $userQuery->orderBy('name')->limit($limit)->get();

        foreach ($users as $u) {
            $cid = trim((string) $u->username);
            if ($cid !== '' && isset($seenCids[$cid])) {
                continue;
            }
            $results[] = [
                'cid'        => $cid,
                'user_id'    => $u->id,
                'name'       => $u->name,
                'position'   => '',
                'department' => '',
                'phone'      => '',
                'source'     => 'User',
            ];
        }

        return array_slice($results, 0, $limit);
    }
}
