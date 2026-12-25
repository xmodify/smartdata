<?php

namespace App\Http\Controllers\Smartdata;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\WelfareAccount;
use App\Models\WelfareCategory;
use App\Models\WelfareOfficer;
use App\Models\WelfareSetting;
use Illuminate\Http\Request;

class WelfareSettingController extends Controller
{
    public function index()
    {
        WelfareCategory::ensureDefaults();
        WelfareAccount::ensureBothDefaultAccounts();

        $settings = WelfareSetting::allMap();
        $accounts = WelfareAccount::orderBy('account_scope')->orderByDesc('is_default')->orderBy('id')->get();
        $categories = WelfareCategory::orderBy('type')->orderBy('sort_order')->orderBy('name')->get();
        $officers = WelfareOfficer::with('user')->orderByDesc('is_primary')->orderBy('id')->get();
        $systemUsers = User::where('active', 'Y')->orderBy('name')->get(['id', 'name', 'username', 'role']);
        [$welfareNotifications, $unreadNotificationCount] = WelfareController::loadUserNotifications();

        return view('smartdata.welfare.settings', compact(
            'settings',
            'accounts',
            'categories',
            'officers',
            'systemUsers',
            'welfareNotifications',
            'unreadNotificationCount'
        ));
    }

    /**
     * บันทึกการตั้งค่าทั่วไป: หัวเอกสาร, ชื่อ ผอ., ดอกเบี้ย/งวด, และ MOPH Alert
     */
    public function updateGeneral(Request $request)
    {
        $validated = $request->validate([
            'hospital_name'         => 'required|string|max:200',
            'document_title'        => 'required|string|max:200',
            'claim_document_title'  => 'nullable|string|max:200',
            'director_name'         => 'nullable|string|max:200',
            'director_position'     => 'nullable|string|max:200',
            'loan_terms'            => 'nullable|string|max:3000',
            'due_remind_days'       => 'required|integer|min:1|max:30',
            'overdue_repeat_days'   => 'required|integer|min:1|max:30',
        ]);

        // ดอกเบี้ย/งวด/วันครบกำหนด ย้ายไปบันทึกที่การ์ด "ตั้งค่าเงินยืมและดอกเบี้ย" (updateLoanPlans)
        WelfareSetting::saveMany([
            'hospital_name'         => $validated['hospital_name'],
            'document_title'        => $validated['document_title'],
            'claim_document_title'  => ($validated['claim_document_title'] ?? null) ?: 'ใบขอเบิกเงินสวัสดิการโรงพยาบาล',
            'director_name'         => $validated['director_name'] ?? '',
            'director_position'     => $validated['director_position'] ?? 'ผู้อำนวยการโรงพยาบาล',
            'loan_terms'            => $validated['loan_terms'] ?? '',
            'enable_moph_alert'     => $request->boolean('enable_moph_alert') ? '1' : '0',
            'notify_book_movement'  => $request->boolean('notify_book_movement') ? '1' : '0',
            'due_remind_days'       => (string) $validated['due_remind_days'],
            'overdue_repeat_days'   => (string) $validated['overdue_repeat_days'],
        ]);

        return back()->with('success', 'บันทึกการตั้งค่าระบบสวัสดิการเรียบร้อยแล้ว');
    }

    /**
     * บันทึกการตั้งค่าเงินยืมและดอกเบี้ย: แผนเงินยืม, บังคับเลือกแผน, วันครบกำหนดชำระ, ดอกเบี้ยแบบกำหนดเอง (ร้อยละ)
     */
    public function updateLoanPlans(Request $request)
    {
        $validated = $request->validate([
            'plans'                   => 'required|array|min:1',
            'plans.*.id'              => 'nullable|string|max:40',
            'plans.*.name'            => 'required|string|max:150',
            'plans.*.amount'          => 'required|numeric|min:1',
            'plans.*.installments'    => 'required|integer|min:1|max:60',
            'plans.*.interest_amount' => 'required|numeric|min:0',
            'plans.*.interest_timing' => 'nullable|in:last,even',
            'plans.*.active'          => 'nullable|boolean',
            'interest_type'           => 'required|in:flat_per_month,flat_per_year,flat_fixed',
            'default_interest_rate'   => 'nullable|numeric|min:0|max:100',
            'default_installments'    => 'required|integer|min:1|max:60',
            'max_installments'        => 'required|integer|min:1|max:60',
            'installment_due_day'     => 'nullable|integer|min:1|max:31',
        ], [], [
            'plans.*.name'            => 'ชื่อแผน',
            'plans.*.amount'          => 'วงเงิน',
            'plans.*.installments'    => 'จำนวนงวด',
            'plans.*.interest_amount' => 'ดอกเบี้ย',
        ]);

        $plans = [];
        foreach (array_values($validated['plans']) as $row) {
            $plans[] = [
                'id'              => ($row['id'] ?? '') !== '' ? $row['id'] : 'p' . \Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(8)),
                'name'            => trim($row['name']),
                'amount'          => round((float) $row['amount'], 2),
                'installments'    => (int) $row['installments'],
                'interest_amount' => round((float) $row['interest_amount'], 2),
                'interest_timing' => ($row['interest_timing'] ?? 'last') === 'even' ? 'even' : 'last',
                'active'          => (bool) ($row['active'] ?? false),
            ];
        }

        WelfareSetting::setValue('loan_plans', json_encode($plans, JSON_UNESCAPED_UNICODE));
        WelfareSetting::saveMany([
            'require_loan_plan'     => $request->boolean('require_loan_plan') ? '1' : '0',
            'installment_due_day'   => (string) ($validated['installment_due_day'] ?? 25),
            // ดอกเบี้ยกรณีไม่เลือกแผน (กำหนดเอง) คิดเป็นร้อยละ
            'enable_interest'       => $request->boolean('enable_interest') ? '1' : '0',
            'interest_type'         => $validated['interest_type'],
            'default_interest_rate' => number_format((float) ($validated['default_interest_rate'] ?? 0), 2, '.', ''),
            'default_installments'  => (string) $validated['default_installments'],
            'max_installments'      => (string) max((int) $validated['default_installments'], (int) $validated['max_installments']),
        ]);

        return back()->with('success', 'บันทึกการตั้งค่าเงินยืมและดอกเบี้ยเรียบร้อยแล้ว');
    }

    public function storeAccount(Request $request)
    {
        $validated = $request->validate([
            'bank_name'       => 'required|string|max:120',
            'account_name'    => 'required|string|max:200',
            'account_no'      => 'nullable|string|max:60',
            'account_scope'   => 'required|in:general,loan,cash',
            'opening_balance' => 'required|numeric',
            'opening_date'    => 'nullable|date',
            'note'            => 'nullable|string|max:500',
        ]);

        $scope = $validated['account_scope'];
        $isDefault = $request->boolean('is_default') || WelfareAccount::where('account_scope', $scope)->count() === 0;
        if ($isDefault) {
            WelfareAccount::where('account_scope', $scope)->update(['is_default' => false]);
        }

        WelfareAccount::create([
            'bank_name'       => $validated['bank_name'],
            'account_name'    => $validated['account_name'],
            'account_no'      => $validated['account_no'] ?? null,
            'account_scope'   => $scope,
            'opening_balance' => round((float) $validated['opening_balance'], 2),
            'opening_date'    => $validated['opening_date'] ?? now()->toDateString(),
            'is_default'      => $isDefault,
            'active'          => 'Y',
            'note'            => $validated['note'] ?? null,
        ]);

        return back()->with('success', 'เพิ่มบัญชีธนาคารสวัสดิการเรียบร้อยแล้ว');
    }

    public function updateAccount(Request $request, int $id)
    {
        $account = WelfareAccount::findOrFail($id);

        $validated = $request->validate([
            'bank_name'       => 'required|string|max:120',
            'account_name'    => 'required|string|max:200',
            'account_no'      => 'nullable|string|max:60',
            'account_scope'   => 'required|in:general,loan,cash',
            'opening_balance' => 'required|numeric',
            'opening_date'    => 'nullable|date',
            'active'          => 'required|in:Y,N',
            'note'            => 'nullable|string|max:500',
        ]);

        $scope = $validated['account_scope'];
        $isDefault = $request->boolean('is_default');
        if ($isDefault) {
            WelfareAccount::where('account_scope', $scope)->where('id', '!=', $account->id)->update(['is_default' => false]);
        }

        $account->update([
            'bank_name'       => $validated['bank_name'],
            'account_name'    => $validated['account_name'],
            'account_no'      => $validated['account_no'] ?? null,
            'account_scope'   => $scope,
            'opening_balance' => round((float) $validated['opening_balance'], 2),
            'opening_date'    => $validated['opening_date'] ?? $account->opening_date,
            'is_default'      => $isDefault,
            'active'          => $validated['active'],
            'note'            => $validated['note'] ?? null,
        ]);

        return back()->with('success', 'อัปเดตข้อมูลบัญชีธนาคารเรียบร้อยแล้ว');
    }

    public function storeCategory(Request $request)
    {
        $validated = $request->validate([
            'name'       => 'required|string|max:150',
            'type'       => 'required|in:income,expense',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        WelfareCategory::create([
            'name'       => $validated['name'],
            'type'       => $validated['type'],
            'sort_order' => (int) ($validated['sort_order'] ?? 50),
            'active'     => 'Y',
        ]);

        return back()->with('success', 'เพิ่มหมวดหมู่รับ-จ่ายเรียบร้อยแล้ว');
    }

    public function updateCategory(Request $request, int $id)
    {
        $category = WelfareCategory::findOrFail($id);

        $validated = $request->validate([
            'name'       => 'required|string|max:150',
            'active'     => 'required|in:Y,N',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        $active = $category->system_code ? 'Y' : $validated['active'];

        $category->update([
            'name'       => $validated['name'],
            'active'     => $active,
            'sort_order' => (int) ($validated['sort_order'] ?? $category->sort_order),
        ]);

        return back()->with('success', 'อัปเดตหมวดหมู่เรียบร้อยแล้ว');
    }

    public function storeOfficer(Request $request)
    {
        $validated = $request->validate([
            'user_id'   => 'nullable|exists:users,id',
            'cid'       => 'nullable|string|max:20',
            'full_name' => 'required|string|max:200',
            'position'  => 'nullable|string|max:200',
            'phone'     => 'nullable|string|max:30',
        ]);

        $cid = trim((string) ($validated['cid'] ?? ''));
        $userId = $validated['user_id'] ?? null;
        if ($userId && $cid === '') {
            $cid = trim((string) User::where('id', $userId)->value('username'));
        } elseif (!$userId && $cid !== '') {
            $userId = User::where('username', $cid)->value('id');
        }

        $isPrimary = $request->boolean('is_primary') || WelfareOfficer::active()->count() === 0;
        if ($isPrimary) {
            WelfareOfficer::query()->update(['is_primary' => false]);
        }

        WelfareOfficer::create([
            'user_id'           => $userId,
            'cid'               => $cid !== '' ? $cid : null,
            'full_name'         => $validated['full_name'],
            'position'          => $validated['position'] ?? null,
            'phone'             => $validated['phone'] ?? null,
            'is_primary'        => $isPrimary,
            'notify_in_app'     => $request->boolean('notify_in_app', true),
            'notify_moph_alert' => $request->boolean('notify_moph_alert', true),
            'active'            => 'Y',
        ]);

        return back()->with('success', 'เพิ่มรายชื่อผู้รับผิดชอบเงินสวัสดิการเรียบร้อยแล้ว');
    }

    public function updateOfficer(Request $request, int $id)
    {
        $officer = WelfareOfficer::findOrFail($id);

        $validated = $request->validate([
            'user_id'   => 'nullable|exists:users,id',
            'cid'       => 'nullable|string|max:20',
            'full_name' => 'required|string|max:200',
            'position'  => 'nullable|string|max:200',
            'phone'     => 'nullable|string|max:30',
            'active'    => 'required|in:Y,N',
        ]);

        $isPrimary = $request->boolean('is_primary');
        if ($isPrimary) {
            WelfareOfficer::where('id', '!=', $officer->id)->update(['is_primary' => false]);
        }

        $officer->update([
            'user_id'           => $validated['user_id'] ?? null,
            'cid'               => trim((string) ($validated['cid'] ?? '')) ?: null,
            'full_name'         => $validated['full_name'],
            'position'          => $validated['position'] ?? null,
            'phone'             => $validated['phone'] ?? null,
            'is_primary'        => $isPrimary,
            'notify_in_app'     => $request->boolean('notify_in_app'),
            'notify_moph_alert' => $request->boolean('notify_moph_alert'),
            'active'            => $validated['active'],
        ]);

        return back()->with('success', 'อัปเดตข้อมูลผู้รับผิดชอบเรียบร้อยแล้ว');
    }

    public function destroyOfficer(int $id)
    {
        $officer = WelfareOfficer::findOrFail($id);
        $officer->delete();

        return back()->with('success', 'ลบรายชื่อผู้รับผิดชอบเรียบร้อยแล้ว');
    }
}
