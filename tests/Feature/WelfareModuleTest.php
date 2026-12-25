<?php

namespace Tests\Feature;

use App\Models\SysModule;
use App\Models\SysSubModule;
use App\Models\User;
use App\Models\WelfareAccount;
use App\Models\WelfareClaim;
use App\Models\WelfareLoan;
use App\Models\WelfareLoanQueue;
use App\Models\WelfareNotification;
use App\Models\WelfareOfficer;
use App\Models\WelfareSetting;
use App\Models\WelfareTransaction;
use App\Models\WelfareTransactionLog;
use App\Services\PermissionService;
use Database\Seeders\ModuleRegistrySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class WelfareModuleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.url' => 'http://localhost']);
        \Illuminate\Support\Facades\URL::forceRootUrl('http://localhost');
        (new ModuleRegistrySeeder())->run();
        PermissionService::clearAllCaches();

        // Disable actual outbound MOPH Alert HTTP calls during automated tests
        WelfareSetting::setValue('enable_moph_alert', '0');
    }

    private function createUser(string $username, string $name, string $role = 'user'): User
    {
        return User::create([
            'name'     => $name,
            'username' => $username,
            'email'    => "{$username}@example.com",
            'password' => Hash::make('password123'),
            'role'     => $role,
            'active'   => 'Y',
        ]);
    }

    private function grantSubModules(User $user, array $subCodes, bool $withCrud = false): void
    {
        $welfareMod = SysModule::where('code', 'welfare')->firstOrFail();
        $user->sysModules()->sync([$welfareMod->id]);

        $sync = [];
        foreach ($subCodes as $code) {
            $sub = SysSubModule::where('code', $code)->firstOrFail();
            $sync[$sub->id] = [
                'can_create' => $withCrud,
                'can_edit'   => $withCrud,
                'can_delete' => $withCrud,
            ];
        }
        $user->sysSubModules()->sync($sync);
        PermissionService::clearUserCache($user->id);
    }

    private function openLoanQueue(User $user, int $queueNo = 1): WelfareLoanQueue
    {
        return WelfareLoanQueue::create([
            'user_id'   => $user->id,
            'cid'       => $user->username,
            'full_name' => $user->name,
            'queue_no'  => $queueNo,
            'status'    => WelfareLoanQueue::STATUS_OPEN,
            'opened_at' => now(),
        ]);
    }

    public function test_borrower_sub_module_controls_who_can_borrow_and_isolates_records(): void
    {
        $allowedBorrower = $this->createUser('1100100100101', 'พยาบาล ก.');
        $blockedStaff    = $this->createUser('1100100100102', 'เจ้าหน้าที่ ข.');
        $otherBorrower   = $this->createUser('1100100100103', 'เจ้าหน้าที่ ค.');

        $this->openLoanQueue($allowedBorrower, 1);
        $this->openLoanQueue($otherBorrower, 2);

        // Every active staff can view /welfare/my-loans to check history & queue status,
        // but staff without an open queue slot cannot submit a loan request.
        $this->actingAs($blockedStaff)->get('/welfare/my-loans')->assertStatus(200)->assertSee('ยังไม่ได้รับเปิดสิทธิ์');
        $this->actingAs($blockedStaff)->post('/welfare/my-loans', [
            'borrower_name'    => 'เจ้าหน้าที่ ข.',
            'requested_amount' => 3000,
            'purpose'          => 'ทดสอบ',
        ])->assertStatus(403);

        // Allowed borrower can view my-loans, submit request, and print own form, but gets 403 on officer screens
        $this->actingAs($allowedBorrower)->get('/welfare/my-loans')->assertStatus(200)->assertSee('เปิดสิทธิ์ให้คุณยื่นขอยืมเงินแล้ว');
        $this->actingAs($allowedBorrower)->get('/welfare')->assertStatus(403);
        $this->actingAs($allowedBorrower)->get('/welfare/loans')->assertStatus(403);
        $this->actingAs($allowedBorrower)->get('/welfare/settings')->assertStatus(403);

        $this->actingAs($allowedBorrower)->post('/welfare/my-loans', [
            'borrower_name'       => 'พยาบาล ก.',
            'borrower_position'   => 'พยาบาลวิชาชีพ',
            'borrower_department' => 'กลุ่มงานการพยาบาล',
            'requested_amount'    => 5000,
            'installments'        => 2,
            'purpose'             => 'ค่าใช้จ่ายจำเป็นเร่งด่วน',
        ])->assertRedirect(route('welfare.my_loans'));

        $loan = WelfareLoan::firstOrFail();
        $this->assertEquals('pending', $loan->status);
        $this->assertEquals(5000.00, (float) $loan->requested_amount);
        $this->assertNull($loan->approved_amount);

        // Owner can print; other borrower cannot print someone else's loan
        $this->actingAs($allowedBorrower)->get("/welfare/loans/{$loan->id}/print")->assertStatus(200)->assertSee($loan->loan_no);
        $this->actingAs($otherBorrower)->get("/welfare/loans/{$loan->id}/print")->assertStatus(403);
    }

    public function test_loan_queue_settings_controls_submission_notification_cancel_reopen_and_mode_toggle(): void
    {
        $officer      = $this->createUser('1100900900901', 'เหรัญญิกสวัสดิการ');
        $settingsOnly = $this->createUser('1100900900904', 'ผู้ตั้งค่าระบบอย่างเดียว');
        $staffA       = $this->createUser('1100900900902', 'เจ้าหน้าที่ ก.');
        $staffB       = $this->createUser('1100900900903', 'เจ้าหน้าที่ ข.');

        $this->grantSubModules($officer, ['welfare.loan_queues', 'welfare.loans'], true);
        $this->grantSubModules($settingsOnly, ['welfare.settings'], true);

        // welfare.my_loans is auto-assigned and hidden from user permission dropdown
        $this->assertContains('welfare.my_loans', PermissionService::AUTO_SUB_MODULES);
        $myLoansSub = SysSubModule::where('code', 'welfare.my_loans')->firstOrFail();
        $this->assertFalse(PermissionService::isAssignableSubModule($myLoansSub));

        // welfare.loan_queues is separate from welfare.settings
        $this->actingAs($settingsOnly)->get('/welfare/loan-queues')->assertStatus(403);
        $this->actingAs($officer)->get('/welfare/settings')->assertStatus(403);
        $this->actingAs($officer)->get('/welfare/loan-queues')->assertStatus(200);

        // Officer adds staffA as waiting, then opens and notifies
        $this->actingAs($officer)->post('/welfare/loan-queues', [
            'user_id'    => $staffA->id,
            'cid'        => $staffA->username,
            'full_name'  => $staffA->name,
            'department' => 'งานการเงิน',
            'queue_no'   => 1,
            'status'     => 'waiting',
            'note'       => 'รอบ ม.ค. 2570',
        ])->assertRedirect();

        $queue = WelfareLoanQueue::where('user_id', $staffA->id)->firstOrFail();
        $this->assertEquals('waiting', $queue->status);

        // Waiting staff sees queue number banner and still gets 403 on POST
        $this->actingAs($staffA)->get('/welfare/my-loans')->assertStatus(200)->assertSee('คิวที่ 1')->assertSee('รอผู้รับผิดชอบเปิดสิทธิ์');
        $this->actingAs($staffA)->post('/welfare/my-loans', [
            'borrower_name'    => $staffA->name,
            'requested_amount' => 3000,
            'purpose'          => 'ทดสอบ',
        ])->assertStatus(403);

        // Officer opens slot and clicks Notify
        $this->actingAs($officer)->put("/welfare/loan-queues/{$queue->id}/status", [
            'status' => 'open',
        ])->assertRedirect();
        $this->actingAs($officer)->post("/welfare/loan-queues/{$queue->id}/notify")
            ->assertRedirect()->assertSessionHas('success');

        $queue->refresh();
        $this->assertNotNull($queue->notified_at);
        $this->assertEquals(1, $queue->notify_count);
        $this->assertTrue(WelfareNotification::where('recipient_user_id', $staffA->id)->where('event_type', 'loan_queue_opened')->exists());

        // Loan queue page must NOT expose raw CID of queued staff
        $this->actingAs($officer)->get('/welfare/loan-queues')->assertStatus(200)->assertDontSee($staffA->username);

        // Staff A sees unread notification banner on my-loans
        $this->actingAs($staffA)->get('/welfare/my-loans')->assertStatus(200)->assertSee('เปิดสิทธิ์ขอยืมเงินสวัสดิการแล้ว (คิวที่ 1)');

        // Staff A submits loan -> queue becomes used, unread queue notif marked read, second POST blocked
        $this->actingAs($staffA)->post('/welfare/my-loans', [
            'borrower_name'    => $staffA->name,
            'requested_amount' => 4000,
            'purpose'          => 'ทดสอบคิว',
        ])->assertRedirect(route('welfare.my_loans'));

        $loan = WelfareLoan::firstOrFail();
        $queue->refresh();
        $this->assertEquals('used', $queue->status);
        $this->assertEquals($loan->id, $queue->loan_id);
        $this->assertFalse(WelfareNotification::where('recipient_user_id', $staffA->id)->where('event_type', 'loan_queue_opened')->unread()->exists());

        $this->actingAs($staffA)->post('/welfare/my-loans', [
            'borrower_name'    => $staffA->name,
            'requested_amount' => 2000,
            'purpose'          => 'ขอยืมซ้ำ',
        ])->assertStatus(403);

        // Cancelling pending loan reopens queue slot automatically
        $this->actingAs($staffA)->put("/welfare/my-loans/{$loan->id}/cancel")->assertRedirect();
        $queue->refresh();
        $this->assertEquals('open', $queue->status);
        $this->assertNull($queue->loan_id);

        // Disabling queue mode lets any active staff submit freely
        $this->actingAs($officer)->put('/welfare/loan-queues/mode', [
            'require_loan_queue' => '0',
        ])->assertRedirect();
        $this->actingAs($staffB)->post('/welfare/my-loans', [
            'borrower_name'    => $staffB->name,
            'requested_amount' => 1500,
            'purpose'          => 'โหมดเปิดเสรี',
        ])->assertRedirect(route('welfare.my_loans'));

        // Legacy sys_user_sub_modules migration copies user to open queue and deletes stale row
        $legacyUser = $this->createUser('1100900900909', 'เจ้าหน้าที่เดิม');
        $legacyUser->sysSubModules()->attach($myLoansSub->id);
        $migrated = WelfareLoanQueue::migrateLegacySubModuleAssignments();
        $this->assertEquals(1, $migrated);
        $this->assertTrue(WelfareLoanQueue::where('user_id', $legacyUser->id)->where('status', 'open')->exists());
        $this->assertFalse($legacyUser->fresh()->sysSubModules()->where('code', 'welfare.my_loans')->exists());

        // Bundled passbook permissions: cash_book & loan_book are hidden from dropdown and granted via welfare.index
        $indexSub = SysSubModule::where('code', 'welfare.index')->firstOrFail();
        $cashSub  = SysSubModule::where('code', 'welfare.cash_book')->firstOrFail();
        $loanSub  = SysSubModule::where('code', 'welfare.loan_book')->firstOrFail();
        $this->assertTrue(PermissionService::isAssignableSubModule($indexSub));
        $this->assertFalse(PermissionService::isAssignableSubModule($cashSub));
        $this->assertFalse(PermissionService::isAssignableSubModule($loanSub));
        $this->assertEquals('สมุดบัญชี (รับ-จ่าย / เงินสด / เงินยืม)', PermissionService::assignableSubLabel($indexSub));

        $accountant = $this->createUser('1100900900910', 'เหรัญญิกบัญชี');
        $this->grantSubModules($accountant, ['welfare.index'], true);
        $this->assertTrue(PermissionService::can($accountant, 'welfare.index', 'create'));
        $this->assertTrue(PermissionService::can($accountant, 'welfare.cash_book', 'create'));
        $this->assertTrue(PermissionService::can($accountant, 'welfare.loan_book', 'edit'));
        $this->assertFalse(PermissionService::can($accountant, 'welfare.loans', 'view'));

        // Legacy bundled child rows merge cleanly into welfare.index
        $legacyAcc = $this->createUser('1100900900911', 'บัญชีเดิม');
        $legacyAcc->sysSubModules()->attach($cashSub->id, ['can_create' => true, 'can_edit' => false, 'can_delete' => false]);
        $legacyAcc->sysSubModules()->attach($loanSub->id, ['can_create' => false, 'can_edit' => true, 'can_delete' => false]);
        $merged = PermissionService::migrateBundledSubModules();
        $this->assertEquals(2, $merged);
        $this->assertTrue(PermissionService::can($legacyAcc->fresh(), 'welfare.index', 'create'));
        $this->assertTrue(PermissionService::can($legacyAcc->fresh(), 'welfare.index', 'edit'));
        $this->assertTrue(PermissionService::can($legacyAcc->fresh(), 'welfare.cash_book', 'view'));
        $this->assertTrue(PermissionService::can($legacyAcc->fresh(), 'welfare.loan_book', 'view'));
        $this->assertFalse($legacyAcc->fresh()->sysSubModules()->whereIn('code', ['welfare.cash_book', 'welfare.loan_book'])->exists());
    }

    public function test_full_welfare_loan_lifecycle_with_custom_approved_amount_interest_and_passbook_sync(): void
    {
        $officer  = $this->createUser('1100200200201', 'เหรัญญิกสวัสดิการ');
        $borrower = $this->createUser('1100200200202', 'นายสมชาย รักงาน');

        $this->grantSubModules($officer, ['welfare.index', 'welfare.claims', 'welfare.my_claims', 'welfare.loan_book', 'welfare.loans', 'welfare.settings'], true);
        $this->openLoanQueue($borrower, 1);

        // 1. Officer configures loan bank account, officer recipient, director name, and 1%/month flat interest
        $account = WelfareAccount::create([
            'bank_name'       => 'ธนาคารกรุงไทย',
            'account_name'    => 'บัญชีเงินยืมสวัสดิการหลัก',
            'account_no'      => '123-4-56789-0',
            'account_scope'   => WelfareAccount::SCOPE_LOAN,
            'opening_balance' => 100000,
            'opening_date'    => now()->toDateString(),
            'is_default'      => true,
            'active'          => 'Y',
        ]);

        WelfareOfficer::create([
            'user_id'           => $officer->id,
            'cid'               => $officer->username,
            'full_name'         => $officer->name,
            'position'          => 'เจ้าพนักงานการเงินและบัญชี',
            'is_primary'        => true,
            'notify_in_app'     => true,
            'notify_moph_alert' => false,
            'active'            => 'Y',
        ]);

        $this->actingAs($officer)->put('/welfare/settings/general', [
            'hospital_name'         => 'โรงพยาบาลทดสอบ',
            'document_title'        => 'ใบคำขอและสัญญายืมเงินสวัสดิการ',
            'director_name'         => 'นพ.ผู้อำนวยการ ทดสอบ',
            'director_position'     => 'ผู้อำนวยการโรงพยาบาลทดสอบ',
            'due_remind_days'       => '3',
            'overdue_repeat_days'   => '3',
        ])->assertRedirect();

        // ดอกเบี้ยกรณีกำหนดเอง (ร้อยละ) บันทึกที่การ์ด "ตั้งค่าเงินยืมและดอกเบี้ย"
        $this->actingAs($officer)->put('/welfare/settings/loan-plans', [
            'plans'                 => WelfareSetting::loanPlans(),
            'require_loan_plan'     => '0',
            'enable_interest'       => '1',
            'interest_type'         => 'flat_per_month',
            'default_interest_rate' => '1.00',
            'default_installments'  => '4',
            'max_installments'      => '12',
            'installment_due_day'   => '25',
        ])->assertRedirect()->assertSessionHas('success');
        $this->assertEquals('1', WelfareSetting::getValue('enable_interest'));

        // 2. Borrower requests 10,000 THB over 4 installments
        $this->actingAs($borrower)->post('/welfare/my-loans', [
            'borrower_name'    => $borrower->name,
            'requested_amount' => 10000,
            'installments'     => 4,
            'due_date'         => now()->addMonths(4)->toDateString(),
            'purpose'          => 'ซ่อมแซมบ้านพัก',
        ])->assertRedirect(route('welfare.my_loans'));

        $loan = WelfareLoan::firstOrFail();
        // Officer and borrower both received in-module notifications
        $this->assertTrue(WelfareNotification::where('recipient_user_id', $officer->id)->where('event_type', 'loan_requested')->exists());
        $this->assertTrue(WelfareNotification::where('recipient_user_id', $borrower->id)->where('event_type', 'loan_requested')->exists());

        // 3. Officer approves only 6,000 THB (out of 10,000 requested) at 1%/month for 4 installments, disbursed immediately
        // Expected: principal=6000, interest=6000*1%*4=240, total_payable=6240, per_inst=1560
        $this->actingAs($officer)->put("/welfare/loans/{$loan->id}/approve", [
            'account_id'      => $account->id,
            'approved_amount' => 6000,
            'has_interest'    => '1',
            'interest_type'   => 'flat_per_month',
            'interest_rate'   => 1.00,
            'installments'    => 4,
            'due_date'        => now()->addMonths(4)->toDateString(),
            'disburse_now'    => '1',
            'disbursed_date'  => now()->toDateString(),
            'approval_note'   => 'ผอ.อนุมัติ 6,000 บาท',
        ])->assertRedirect();

        $loan->refresh();
        $this->assertEquals('borrowed', $loan->status);
        $this->assertEquals(10000.00, (float) $loan->requested_amount);
        $this->assertEquals(6000.00, (float) $loan->approved_amount);
        $this->assertEquals(240.00, (float) $loan->interest_amount);
        $this->assertEquals(6240.00, (float) $loan->total_payable);
        $this->assertEquals(1560.00, (float) $loan->installment_amount);

        // Passbook automatically deducted 6,000 -> book balance = 94,000
        $this->assertEquals(94000.00, $account->fresh()->current_balance);
        $this->assertTrue(WelfareNotification::where('recipient_user_id', $borrower->id)->where('event_type', 'loan_disbursed')->exists());

        // Print view reflects director name, requested & approved amounts, and Thai baht text
        $this->actingAs($officer)->get("/welfare/loans/{$loan->id}/print")
            ->assertStatus(200)
            ->assertSee('นพ.ผู้อำนวยการ ทดสอบ')
            ->assertSee('6,000.00')
            ->assertSee('หกพันบาทถ้วน');

        // 4. Partial repayment: 1,560 THB
        $this->actingAs($officer)->post("/welfare/loans/{$loan->id}/repay", [
            'account_id'  => $account->id,
            'paid_amount' => 1560,
            'tx_date'     => now()->toDateString(),
            'note'        => 'งวดที่ 1',
        ])->assertRedirect();

        $loan->refresh();
        $this->assertEquals('partial', $loan->status);
        $this->assertEquals(1560.00, (float) $loan->returned_amount);
        $this->assertEquals(4680.00, $loan->remainingBalance());
        // ดอกเบี้ย 60 สะสมในสมุดเงินยืมก่อน (ยังไม่โอน) จนกว่าจะชำระครบ: 94,000 + 1,560 = 95,560
        $this->assertEquals(95560.00, $account->fresh()->current_balance);
        $this->assertEquals(60.00, $loan->interestPendingTransfer());
        $this->actingAs($officer)->get('/welfare/loans')->assertStatus(200)->assertSee('ดอกเบี้ยยังไม่โอน');

        // 5. Final repayment: 4,680 THB -> fully returned!
        $this->actingAs($officer)->post("/welfare/loans/{$loan->id}/repay", [
            'account_id'  => $account->id,
            'paid_amount' => 4680,
            'tx_date'     => now()->toDateString(),
            'note'        => 'ปิดยอดทั้งหมด',
        ])->assertRedirect();

        $loan->refresh();
        $this->assertEquals('returned', $loan->status);
        $this->assertEquals(0.00, $loan->remainingBalance());
        // สมุดเงินยืม = 100,000 - 6,000 จ่ายยืม + 6,000 เงินต้นคืน = 100,000 / ดอกเบี้ย 240 เข้าสมุดรับ-จ่าย หมวดดอกเบี้ยเงินยืม
        $this->assertEquals(100000.00, $account->fresh()->current_balance);
        $interestCatId = \App\Models\WelfareCategory::where('system_code', 'loan_interest')->value('id');
        $interestTxs = WelfareTransaction::where('transfer_group', 'like', WelfareLoan::INTEREST_TRANSFER_PREFIX . $loan->id . '-%')->where('category_id', $interestCatId)->get();
        $this->assertEquals(240.00, round((float) $interestTxs->sum('amount'), 2));
        $this->assertTrue($interestTxs->every(fn ($tx) => $tx->account->account_scope === WelfareAccount::SCOPE_GENERAL));
        $this->assertTrue(WelfareNotification::where('recipient_user_id', $borrower->id)->where('event_type', 'loan_returned')->exists());

        // Passbook, loan book, loans management, and settings pages all render cleanly
        $this->actingAs($officer)->get('/welfare')->assertStatus(200);
        $this->actingAs($officer)->get('/welfare/loan-book')->assertStatus(200)->assertSee('100,000.00');
        $this->actingAs($officer)->get('/welfare/loans')->assertStatus(200)->assertSee($loan->loan_no);
        $this->actingAs($officer)->get('/welfare/settings')->assertStatus(200)->assertSee('นพ.ผู้อำนวยการ ทดสอบ');
    }

    public function test_all_staff_can_submit_welfare_claims_while_loan_and_general_books_stay_separated(): void
    {
        $regularStaff = $this->createUser('1100400400401', 'เจ้าหน้าที่ทั่วไป จ.');
        $officer      = $this->createUser('1100400400402', 'ผู้รับผิดชอบสวัสดิการ');
        $this->grantSubModules($officer, ['welfare.index', 'welfare.claims', 'welfare.loan_book', 'welfare.loans', 'welfare.settings'], true);

        $generalAcc = WelfareAccount::create([
            'bank_name'       => 'ธนาคารกรุงไทย',
            'account_name'    => 'บัญชีรับ-จ่ายสวัสดิการ',
            'account_scope'   => WelfareAccount::SCOPE_GENERAL,
            'opening_balance' => 50000,
            'is_default'      => true,
            'active'          => 'Y',
        ]);

        $loanAcc = WelfareAccount::create([
            'bank_name'       => 'ธนาคารกรุงไทย',
            'account_name'    => 'บัญชีเงินยืมสวัสดิการ',
            'account_scope'   => WelfareAccount::SCOPE_LOAN,
            'opening_balance' => 80000,
            'is_default'      => true,
            'active'          => 'Y',
        ]);

        // Even with ZERO explicit module grants, regular staff can access & submit welfare claims (เบิก)
        // and view /welfare/my-loans queue status, but CANNOT submit loan requests (ยืม) or access officer pages
        $this->actingAs($regularStaff)->get('/welfare/my-claims')->assertStatus(200);
        $this->actingAs($regularStaff)->get('/welfare/my-loans')->assertStatus(200)->assertSee('ยังไม่ได้รับเปิดสิทธิ์');
        $this->actingAs($regularStaff)->post('/welfare/my-loans', [
            'borrower_name'    => $regularStaff->name,
            'requested_amount' => 3000,
            'purpose'          => 'ทดสอบ',
        ])->assertStatus(403);
        $this->actingAs($regularStaff)->get('/welfare')->assertStatus(403);
        $this->actingAs($regularStaff)->get('/welfare/loan-book')->assertStatus(403);

        // Checking ONLY main module `welfare` (no sub-modules) also restricts regular user strictly to self-service screens
        $welfareMod = SysModule::where('code', 'welfare')->firstOrFail();
        $regularStaff->sysModules()->sync([$welfareMod->id]);
        $regularStaff->sysSubModules()->sync([]);
        PermissionService::clearUserCache($regularStaff->id);

        $this->actingAs($regularStaff)->get('/welfare/my-claims')->assertStatus(200);
        $this->actingAs($regularStaff)->get('/welfare/my-loans')->assertStatus(200)->assertSee('ยังไม่ได้รับเปิดสิทธิ์');
        $this->actingAs($regularStaff)->get('/welfare')->assertStatus(403);
        $this->actingAs($regularStaff)->get('/welfare/claims')->assertStatus(403);
        $this->actingAs($regularStaff)->get('/welfare/loan-book')->assertStatus(403);
        $this->actingAs($regularStaff)->get('/welfare/cash-book')->assertStatus(403);

        $this->actingAs($regularStaff)->post('/welfare/my-claims', [
            'requester_name'   => $regularStaff->name,
            'requested_amount' => 2000,
            'purpose'          => 'เบิกค่าสวัสดิการเยี่ยมไข้ผู้ป่วยใน',
        ])->assertRedirect(route('welfare.my_claims'));

        $claim = WelfareClaim::firstOrFail();
        $this->assertEquals('pending', $claim->status);
        $this->actingAs($regularStaff)->get("/welfare/claims/{$claim->id}/print")
            ->assertStatus(200)
            ->assertSee($claim->claim_no)
            ->assertSee('สองพันบาทถ้วน');

        // Officer approves 1,500 THB (out of 2,000 requested) and pays immediately from general account
        $this->actingAs($officer)->put("/welfare/claims/{$claim->id}/approve", [
            'account_id'      => $generalAcc->id,
            'approved_amount' => 1500,
            'pay_now'         => '1',
            'paid_date'       => now()->toDateString(),
            'approval_note'   => 'อนุมัติตามเกณฑ์สวัสดิการ',
        ])->assertRedirect();

        $claim->refresh();
        $this->assertEquals('paid', $claim->status);
        $this->assertEquals(1500.00, (float) $claim->approved_amount);

        // General passbook deducted 1,500 -> 48,500; Loan passbook remains untouched at 80,000!
        $this->assertEquals(48500.00, $generalAcc->fresh()->current_balance);
        $this->assertEquals(80000.00, $loanAcc->fresh()->current_balance);
        $this->assertTrue(WelfareNotification::where('recipient_user_id', $regularStaff->id)->where('claim_id', $claim->id)->where('event_type', 'claim_paid')->exists());

        $this->actingAs($officer)->get('/welfare')->assertStatus(200)->assertSee('48,500.00');
        $this->actingAs($officer)->get('/welfare/claims')->assertStatus(200)->assertSee($claim->claim_no);
        $this->actingAs($officer)->get('/welfare/loan-book')->assertStatus(200)->assertSee('80,000.00');
    }

    public function test_rejection_and_due_reminder_command(): void
    {
        $admin = $this->createUser('1341800003078', 'Admin Welfare', 'admin');
        $borrower = $this->createUser('1100300300301', 'เจ้าหน้าที่ ง.');
        $account = WelfareAccount::ensureDefaultAccount();

        $pendingLoan = WelfareLoan::create([
            'loan_no'          => 'WLF-69-099',
            'account_id'       => $account->id,
            'borrower_user_id' => $borrower->id,
            'borrower_cid'     => $borrower->username,
            'borrower_name'    => $borrower->name,
            'requested_amount' => 8000,
            'total_payable'    => 8000,
            'loan_date'        => now()->toDateString(),
            'purpose'          => 'ทดสอบไม่อนุมัติ',
            'status'           => WelfareLoan::STATUS_PENDING,
        ]);

        $this->actingAs($admin)->put("/welfare/loans/{$pendingLoan->id}/reject", [
            'approval_note' => 'งบประมาณไม่เพียงพอในเดือนนี้',
        ])->assertRedirect();

        $this->assertEquals('rejected', $pendingLoan->fresh()->status);
        $this->assertEquals(0, WelfareTransaction::where('loan_id', $pendingLoan->id)->count());
        $this->assertTrue(WelfareNotification::where('recipient_user_id', $borrower->id)->where('event_type', 'loan_rejected')->exists());

        // Overdue loan check via Artisan command
        $overdueLoan = WelfareLoan::create([
            'loan_no'          => 'WLF-69-100',
            'account_id'       => $account->id,
            'borrower_user_id' => $borrower->id,
            'borrower_cid'     => $borrower->username,
            'borrower_name'    => $borrower->name,
            'requested_amount' => 3000,
            'approved_amount'  => 3000,
            'total_payable'    => 3000,
            'loan_date'        => now()->subMonths(2)->toDateString(),
            'disbursed_date'   => now()->subMonths(2)->toDateString(),
            'due_date'         => now()->subDays(5)->toDateString(),
            'purpose'          => 'ทดสอบเกินกำหนด',
            'status'           => WelfareLoan::STATUS_BORROWED,
        ]);

        $this->artisan('welfare:check-due-loans')->assertSuccessful();
        $this->assertTrue(WelfareNotification::where('loan_id', $overdueLoan->id)->where('event_type', 'loan_overdue')->exists());

        // Baht text sanity check
        $this->assertEquals('หนึ่งหมื่นบาทถ้วน', WelfareLoan::bahtText(10000));
        $this->assertEquals('สองพันห้าร้อยยี่สิบเอ็ดบาทห้าสิบสตางค์', WelfareLoan::bahtText(2521.50));
    }

    public function test_monthly_deduction_list_groups_unpaid_installments_per_borrower(): void
    {
        $this->travelTo(\Carbon\Carbon::parse('2026-12-14 09:00:00'));

        $officer = $this->createUser('1100500500501', 'เหรัญญิกสวัสดิการ');
        $blocked = $this->createUser('1100500500502', 'เจ้าหน้าที่ทั่วไป');
        $this->grantSubModules($officer, ['welfare.loans']);
        $this->openLoanQueue($blocked, 1);

        $make = function (string $loanNo, string $cid, string $name, string $status, string $firstDue): WelfareLoan {
            $loan = WelfareLoan::create([
                'loan_no'             => $loanNo,
                'borrower_cid'        => $cid,
                'borrower_name'       => $name,
                'borrower_department' => 'งานการเงิน',
                'borrower_phone'      => '0899999999',
                'requested_amount'    => 2000,
                'approved_amount'     => 2000,
                'total_payable'       => 2000,
                'installments'        => 2,
                'loan_date'           => '2026-08-01', // ปีงบประมาณก่อนหน้า ต้องยังติดมาในรายชื่อ
                'purpose'             => 'ทดสอบ',
                'status'              => $status,
            ]);
            $loan->generateInstallmentSchedule($firstDue, 31);

            return $loan;
        };

        $make('WLF-T-001', '1111111111111', 'นางสมหญิง ใจดี', WelfareLoan::STATUS_BORROWED, '2026-11-30');
        $make('WLF-T-002', '1111111111111', 'นางสมหญิง ใจดี', WelfareLoan::STATUS_BORROWED, '2026-12-31');
        $make('WLF-T-003', '2222222222222', 'นายยกเลิก แล้ว', WelfareLoan::STATUS_CANCELLED, '2026-12-31');
        $paid = $make('WLF-T-004', '3333333333333', 'นายจ่าย ครบแล้ว', WelfareLoan::STATUS_PARTIAL, '2026-12-31');
        $paid->installmentRows()->where('installment_no', 1)->update(['paid_amount' => 1000, 'status' => 'paid']);

        $response = $this->actingAs($officer)->get('/welfare/loans/due-print');
        $response->assertStatus(200)
            ->assertSee('ประจำเดือน ธ.ค. 2569')
            ->assertSee('WLF-T-001')
            ->assertSee('1,2/2')
            ->assertSee('WLF-T-002')
            ->assertSee('ค้างเก่า')
            ->assertDontSee('WLF-T-003')
            ->assertDontSee('WLF-T-004')
            ->assertDontSee('1111111111111')
            ->assertDontSee('0899999999');

        // คนเดียว 2 สัญญารวมเป็นแถวเดียว: ธ.ค. = 1,000 + 1,000 และค้างเก่า พ.ย. = 1,000
        $people = $response->viewData('people');
        $this->assertCount(1, $people);
        $this->assertEquals(2000.0, $people[0]['current']);
        $this->assertEquals(1000.0, $people[0]['arrears']);

        $this->actingAs($officer)->get('/welfare/loans')->assertSee(route('welfare.loans.due_print'));
        $this->actingAs($blocked)->get('/welfare/loans/due-print')->assertStatus(403);
    }

    public function test_installment_schedule_overpayment_rollover_early_closure_and_installment_reminders(): void
    {
        $officer  = $this->createUser('1100500500501', 'เจ้าหน้าที่การเงินสวัสดิการ');
        $borrower = $this->createUser('1100500500502', 'ผู้ยืมทดสอบงวด');

        $this->grantSubModules($officer, ['welfare.index', 'welfare.claims', 'welfare.loan_book', 'welfare.loans', 'welfare.settings'], true);
        $this->openLoanQueue($borrower, 1);

        $loanAcc = WelfareAccount::create([
            'bank_name'       => 'ธนาคารกรุงไทย',
            'account_name'    => 'บัญชีเงินยืมสวัสดิการ',
            'account_scope'   => WelfareAccount::SCOPE_LOAN,
            'opening_balance' => 50000,
            'is_default'      => true,
            'active'          => 'Y',
        ]);

        // Borrower submits simple request intent (no manual due_date required)
        $this->actingAs($borrower)->post('/welfare/my-loans', [
            'borrower_name'    => $borrower->name,
            'requested_amount' => 4000,
            'purpose'          => 'ทดสอบผ่อนชำระรายงวด',
        ])->assertRedirect(route('welfare.my_loans'));

        $loan = WelfareLoan::firstOrFail();

        // Officer approves 4,000 THB over 4 installments at 1%/month flat (interest=160, total=4160, 1040/installment)
        $firstDue = now()->addDays(2)->toDateString(); // within 3-day reminder window
        $this->actingAs($officer)->put("/welfare/loans/{$loan->id}/approve", [
            'account_id'      => $loanAcc->id,
            'approved_amount' => 4000,
            'has_interest'    => '1',
            'interest_type'   => 'flat_per_month',
            'interest_rate'   => 1.00,
            'installments'    => 4,
            'first_due_date'  => $firstDue,
            'disburse_now'    => '1',
            'disbursed_date'  => now()->toDateString(),
        ])->assertRedirect();

        $loan->refresh();
        $rows = $loan->installmentRows()->orderBy('installment_no')->get();
        $this->assertCount(4, $rows);
        $this->assertEquals(4000.00, round((float) $rows->sum('principal_due'), 2));
        $this->assertEquals(160.00, round((float) $rows->sum('interest_due'), 2));
        $this->assertEquals(1040.00, (float) $rows[0]->total_due);

        // Per-installment reminder fires for upcoming installment #1 (due in 2 days)
        $this->artisan('welfare:check-due-loans')->assertSuccessful();
        $this->assertTrue(
            WelfareNotification::where('loan_id', $loan->id)
                ->where('recipient_user_id', $borrower->id)
                ->where('event_type', 'loan_due_soon')
                ->where('title', 'like', '%งวดที่ 1/4%')
                ->exists()
        );

        // Overpayment (จ่ายเกิน): pay 1,540 THB (covers installment 1 = 1,040 fully + rolls 500 into installment 2!)
        $this->actingAs($officer)->post("/welfare/loans/{$loan->id}/repay", [
            'account_id'  => $loanAcc->id,
            'paid_amount' => 1540,
            'tx_date'     => now()->toDateString(),
            'tx_time'     => '10:30',
        ])->assertRedirect();

        $rows = $loan->installmentRows()->orderBy('installment_no')->get();
        $this->assertEquals('paid', $rows[0]->status);
        $this->assertEquals(1040.00, (float) $rows[0]->paid_amount);
        $this->assertEquals('partial', $rows[1]->status);
        $this->assertEquals(500.00, (float) $rows[1]->paid_amount);
        $this->assertEquals(540.00, $rows[1]->remainingAmount());
        $this->assertEquals(2620.00, $loan->fresh()->remainingBalance());

        // Early account closure (ปิดบัญชี) with 80 THB interest discount -> net payoff = 2,540 THB
        $this->actingAs($officer)->post("/welfare/loans/{$loan->id}/close", [
            'account_id'        => $loanAcc->id,
            'tx_date'           => now()->toDateString(),
            'tx_time'           => '14:15',
            'interest_discount' => 80,
            'note'              => 'ปิดบัญชีก่อนกำหนด ยกเว้นดอกเบี้ย 2 งวดสุดท้าย',
        ])->assertRedirect();

        $loan->refresh();
        $this->assertEquals('returned', $loan->status);
        $this->assertTrue((bool) $loan->closed_early);
        $this->assertEquals(80.00, (float) $loan->interest_discount);
        $this->assertEquals(0.00, $loan->remainingBalance());

        // สมุดเงินยืมรับคืนเฉพาะเงินต้น: 50,000 - 4,000 + 4,000 = 50,000 / ดอกเบี้ยสุทธิ 80 (160 - ส่วนลด 80) ไปสมุดรับ-จ่าย
        $this->assertEquals(50000.00, $loanAcc->fresh()->current_balance);
        $this->assertEquals(80.00, round((float) WelfareTransaction::where('loan_id', $loan->id)->where('tx_type', 'income')->sum('interest_part'), 2));

        // Both borrower and officer views render with installment schedules cleanly
        $this->actingAs($borrower)->get('/welfare/my-loans')->assertStatus(200)->assertSee('ปิดบัญชีแล้ว');
        $this->actingAs($officer)->get('/welfare/loans')->assertStatus(200)->assertSee($loan->loan_no);
        $this->actingAs($officer)->get("/welfare/loans/{$loan->id}/print")->assertStatus(200)->assertSee('ตารางกำหนดผ่อนชำระรายงวด');

        // ยกเลิกการปิดบัญชี (บันทึกผิด) -> คืนส่วนลด กลับเป็นคืนบางส่วน งวดกลับเป็นสถานะก่อนปิดบัญชี
        $this->actingAs($officer)->post("/welfare/loans/{$loan->id}/undo-repayment", [
            'undo_reason' => 'ปิดบัญชีผิดใบ',
        ])->assertRedirect()->assertSessionHas('success');

        $loan->refresh();
        $this->assertEquals('partial', $loan->status);
        $this->assertFalse((bool) $loan->closed_early);
        $this->assertEquals(0.00, (float) $loan->interest_discount);
        $this->assertEquals(2620.00, $loan->remainingBalance());
        $rows = $loan->installmentRows()->orderBy('installment_no')->get();
        $this->assertEquals(['paid', 'partial', 'pending', 'pending'], $rows->pluck('status')->all());
        $this->assertEquals(500.00, (float) $rows[1]->paid_amount);
        $this->assertEquals(47540.00, $loanAcc->fresh()->current_balance); // ดอกเบี้ย 59.23 ยังสะสมในสมุดเงินยืม

        // ยกเลิกการรับคืนครั้งล่าสุด (1,540) -> กลับเป็นกำลังยืม ทุกงวดรอชำระ
        $repayTx = WelfareTransaction::where('loan_id', $loan->id)->where('tx_type', 'income')->firstOrFail();
        $this->actingAs($officer)->post("/welfare/loans/{$loan->id}/undo-repayment", [
            'undo_reason' => 'บันทึกจำนวนเงินผิด',
        ])->assertRedirect()->assertSessionHas('success');

        $loan->refresh();
        $this->assertEquals('borrowed', $loan->status);
        $this->assertEquals(0.00, (float) $loan->returned_amount);
        $this->assertEquals(4160.00, $loan->remainingBalance());
        $this->assertEquals(['pending', 'pending', 'pending', 'pending'], $loan->installmentRows()->orderBy('installment_no')->pluck('status')->all());
        $this->assertEquals(46000.00, $loanAcc->fresh()->current_balance);
        $this->assertSoftDeleted('welfare_transactions', ['id' => $repayTx->id]);
        $this->assertStringContainsString('บันทึกจำนวนเงินผิด', WelfareTransaction::withTrashed()->find($repayTx->id)->note);

        // ไม่มีรายการรับคืนเหลือแล้ว -> ยกเลิกซ้ำไม่ได้
        $this->actingAs($officer)->post("/welfare/loans/{$loan->id}/undo-repayment", [
            'undo_reason' => 'ซ้ำ',
        ])->assertRedirect()->assertSessionHas('error');

        // บันทึกรับคืนใหม่ด้วยยอดที่ถูกต้องได้ตามปกติ
        $this->actingAs($officer)->post("/welfare/loans/{$loan->id}/repay", [
            'account_id'  => $loanAcc->id,
            'paid_amount' => 1040,
            'tx_date'     => now()->toDateString(),
        ])->assertRedirect();
        $this->assertEquals('paid', $loan->installmentRows()->where('installment_no', 1)->value('status'));
        $this->assertEquals(3120.00, $loan->fresh()->remainingBalance());
    }

    public function test_cash_book_and_atomic_inter_account_transfers(): void
    {
        $officer = $this->createUser('1100600600601', 'เหรัญญิกเงินสด');
        $this->grantSubModules($officer, ['welfare.index', 'welfare.loan_book', 'welfare.cash_book', 'welfare.settings'], true);

        $generalAcc = WelfareAccount::create([
            'bank_name'       => 'ธนาคารกรุงไทย',
            'account_name'    => 'บัญชีรับ-จ่ายสวัสดิการ',
            'account_scope'   => WelfareAccount::SCOPE_GENERAL,
            'opening_balance' => 30000,
            'is_default'      => true,
            'active'          => 'Y',
        ]);

        $cashAcc = WelfareAccount::create([
            'bank_name'       => 'เงินสดในมือ',
            'account_name'    => 'สมุดบัญชีเงินสดสวัสดิการ',
            'account_scope'   => WelfareAccount::SCOPE_CASH,
            'opening_balance' => 2000,
            'is_default'      => true,
            'active'          => 'Y',
        ]);

        // Transfer 5,000 THB from general bank account -> cash book (เบิกเงินสดมาถือไว้)
        $this->actingAs($officer)->post('/welfare/transfers', [
            'from_account_id' => $generalAcc->id,
            'to_account_id'   => $cashAcc->id,
            'amount'          => 5000,
            'tx_date'         => now()->toDateString(),
            'tx_time'         => '09:15',
            'note'            => 'ถอนเงินสดมาถือไว้จ่ายหน้างาน',
        ])->assertRedirect();

        $this->assertEquals(25000.00, $generalAcc->fresh()->current_balance);
        $this->assertEquals(7000.00, $cashAcc->fresh()->current_balance);

        $transferGroup = WelfareTransaction::whereNotNull('transfer_group')->value('transfer_group');
        $this->assertNotNull($transferGroup);
        $this->assertEquals(2, WelfareTransaction::where('transfer_group', $transferGroup)->count());

        // Cash book page renders cleanly showing new balance 7,000.00
        $this->actingAs($officer)->get('/welfare/cash-book')
            ->assertStatus(200)
            ->assertSee('7,000.00')
            ->assertSee('โอนระหว่างบัญชี')
            ->assertSee('id="cash_category_id"', false)
            ->assertSee('id="cash_edit_category_id"', false);

        // Deleting the transfer deletes BOTH legs atomically and restores original balances!
        $this->actingAs($officer)->delete("/welfare/transfers/{$transferGroup}")->assertRedirect();
        $this->assertEquals(0, WelfareTransaction::where('transfer_group', $transferGroup)->count());
        $this->assertEquals(30000.00, $generalAcc->fresh()->current_balance);
        $this->assertEquals(2000.00, $cashAcc->fresh()->current_balance);

        // Standard shared staff search works with both empty query and partial Thai name
        $this->actingAs($officer)->getJson('/staff/search?q=เหรัญญิก')
            ->assertStatus(200)
            ->assertJsonFragment(['name' => 'เหรัญญิกเงินสด']);
        $this->actingAs($officer)->getJson('/welfare/loans/search-staff?q=เหรัญญิก')
            ->assertStatus(200)
            ->assertJsonFragment(['name' => 'เหรัญญิกเงินสด']);
    }

    public function test_transaction_edit_delete_are_audited_restorable_and_movable_between_books(): void
    {
        $officer = $this->createUser('1100700700701', 'เหรัญญิกตรวจสอบ');
        $this->grantSubModules($officer, ['welfare.index', 'welfare.loan_book', 'welfare.cash_book'], true);

        $generalAcc = WelfareAccount::create([
            'bank_name' => 'ธนาคารกรุงไทย', 'account_name' => 'บัญชีรับ-จ่ายสวัสดิการ',
            'account_scope' => WelfareAccount::SCOPE_GENERAL, 'opening_balance' => 10000, 'is_default' => true, 'active' => 'Y',
        ]);
        $loanAcc = WelfareAccount::create([
            'bank_name' => 'ธนาคารกรุงไทย', 'account_name' => 'บัญชีเงินยืมสวัสดิการ',
            'account_scope' => WelfareAccount::SCOPE_LOAN, 'opening_balance' => 0, 'is_default' => true, 'active' => 'Y',
        ]);

        // บันทึกรายรับลงสมุดเงินยืม (ผิดสมุด)
        $this->actingAs($officer)->post('/welfare/loan-book/transactions', [
            'account_id' => $loanAcc->id, 'tx_type' => 'income', 'tx_date' => now()->toDateString(),
            'amount' => 8000, 'title' => 'สำรองจ่ายค่าสลากกาชาด',
        ])->assertRedirect();
        $tx = WelfareTransaction::where('title', 'สำรองจ่ายค่าสลากกาชาด')->firstOrFail();
        $this->assertEquals(8000.00, $loanAcc->fresh()->current_balance);

        // (ข) แก้ไขย้ายไปสมุดรับ-จ่าย พร้อมแก้จำนวนเงิน
        $this->actingAs($officer)->put("/welfare/transactions/{$tx->id}", [
            'account_id' => $generalAcc->id, 'tx_type' => 'income', 'tx_date' => now()->toDateString(),
            'amount' => 7500, 'title' => 'สำรองจ่ายค่าสลากกาชาด',
        ])->assertRedirect()->assertSessionHas('success');
        $this->assertEquals(0.00, $loanAcc->fresh()->current_balance);
        $this->assertEquals(17500.00, $generalAcc->fresh()->current_balance);

        $updateLog = WelfareTransactionLog::where('transaction_id', $tx->id)->where('action', 'update')->firstOrFail();
        $this->assertEquals($officer->id, $updateLog->user_id);
        $this->assertEquals($loanAcc->id, $updateLog->old_values['account_id']);
        $this->assertEquals($generalAcc->id, $updateLog->new_values['account_id']);
        $this->assertEquals(8000, (float) $updateLog->old_values['amount']);

        // ผู้ที่ไม่มีสิทธิ์แก้ไขสมุดบัญชี (มีเฉพาะสิทธิ์ดู หรือมีเฉพาะสิทธิ์จัดการคำขอยืม) ย้ายรายการไม่ได้
        $limited = $this->createUser('1100700700702', 'เจ้าหน้าที่ดูสมุดอย่างเดียว');
        $this->grantSubModules($limited, ['welfare.index'], false);
        $this->actingAs($limited)->put("/welfare/transactions/{$tx->id}", [
            'account_id' => $loanAcc->id, 'tx_type' => 'income', 'tx_date' => now()->toDateString(),
            'amount' => 7500, 'title' => 'สำรองจ่ายค่าสลากกาชาด',
        ])->assertStatus(403);
        $this->assertEquals($generalAcc->id, $tx->fresh()->account_id);

        $loansOnly = $this->createUser('1100700700703', 'เจ้าหน้าที่คำขอยืมอย่างเดียว');
        $this->grantSubModules($loansOnly, ['welfare.loans'], true);
        $this->actingAs($loansOnly)->put("/welfare/transactions/{$tx->id}", [
            'account_id' => $loanAcc->id, 'tx_type' => 'income', 'tx_date' => now()->toDateString(),
            'amount' => 7500, 'title' => 'สำรองจ่ายค่าสลากกาชาด',
        ])->assertStatus(403);
        $this->assertEquals($generalAcc->id, $tx->fresh()->account_id);

        // (ก) ลบ = soft delete + บันทึกประวัติ ยอดคงเหลือไม่นับรายการที่ลบ
        $this->actingAs($officer)->delete("/welfare/transactions/{$tx->id}")->assertRedirect();
        $this->assertSoftDeleted('welfare_transactions', ['id' => $tx->id]);
        $this->assertEquals(10000.00, $generalAcc->fresh()->current_balance);
        $this->assertTrue(WelfareTransactionLog::where('transaction_id', $tx->id)->where('action', 'delete')->where('user_id', $officer->id)->exists());

        $this->actingAs($officer)->get('/welfare/transaction-logs')
            ->assertStatus(200)
            ->assertSee('สำรองจ่ายค่าสลากกาชาด')
            ->assertSee('กู้คืน');

        // กู้คืน
        $this->actingAs($officer)->post("/welfare/transactions/{$tx->id}/restore")->assertRedirect()->assertSessionHas('success');
        $this->assertNotSoftDeleted('welfare_transactions', ['id' => $tx->id]);
        $this->assertEquals(17500.00, $generalAcc->fresh()->current_balance);
        $this->assertTrue(WelfareTransactionLog::where('transaction_id', $tx->id)->where('action', 'restore')->exists());

        // ลบคู่รายการโอน -> soft delete ทั้ง 2 ฝั่ง มีประวัติ และกู้คืนได้ทั้งคู่
        $this->actingAs($officer)->post('/welfare/transfers', [
            'from_account_id' => $generalAcc->id, 'to_account_id' => $loanAcc->id,
            'amount' => 1000, 'tx_date' => now()->toDateString(),
        ])->assertRedirect();
        $group = WelfareTransaction::whereNotNull('transfer_group')->value('transfer_group');
        $this->actingAs($officer)->delete("/welfare/transfers/{$group}")->assertRedirect();
        $legIds = WelfareTransaction::onlyTrashed()->where('transfer_group', $group)->pluck('id');
        $this->assertCount(2, $legIds);
        $this->assertEquals(2, WelfareTransactionLog::whereIn('transaction_id', $legIds)->where('action', 'delete')->count());

        $this->actingAs($officer)->post("/welfare/transactions/{$legIds->first()}/restore")->assertRedirect();
        $this->assertEquals(2, WelfareTransaction::where('transfer_group', $group)->count());
        $this->assertEquals(16500.00, $generalAcc->fresh()->current_balance);
        $this->assertEquals(1000.00, $loanAcc->fresh()->current_balance);
    }

    public function test_claims_and_loans_can_be_edited_according_to_status(): void
    {
        $staff   = $this->createUser('1100800800801', 'เจ้าหน้าที่ขอเบิก');
        $other   = $this->createUser('1100800800803', 'เจ้าหน้าที่คนอื่น');
        $officer = $this->createUser('1100800800802', 'ผู้รับผิดชอบสวัสดิการแก้ไข');
        $this->grantSubModules($officer, ['welfare.index', 'welfare.claims', 'welfare.loan_book', 'welfare.loans'], true);

        $generalAcc = WelfareAccount::create([
            'bank_name' => 'ธนาคารกรุงไทย', 'account_name' => 'บัญชีรับ-จ่ายสวัสดิการ',
            'account_scope' => WelfareAccount::SCOPE_GENERAL, 'opening_balance' => 20000, 'is_default' => true, 'active' => 'Y',
        ]);
        $loanAcc = WelfareAccount::create([
            'bank_name' => 'ธนาคารกรุงไทย', 'account_name' => 'บัญชีเงินยืมสวัสดิการ',
            'account_scope' => WelfareAccount::SCOPE_LOAN, 'opening_balance' => 50000, 'is_default' => true, 'active' => 'Y',
        ]);

        // ---------- คำขอเบิก ----------
        $this->actingAs($staff)->post('/welfare/my-claims', [
            'requester_name' => $staff->name, 'requested_amount' => 2000, 'purpose' => 'เยี่ยมไข้',
        ])->assertRedirect();
        $claim = WelfareClaim::firstOrFail();

        // เจ้าตัวแก้คำขอที่รอพิจารณาได้ คนอื่นแก้ไม่ได้
        $this->actingAs($staff)->put("/welfare/my-claims/{$claim->id}", [
            'requested_amount' => 2500, 'purpose' => 'เยี่ยมไข้ผู้ป่วยใน',
        ])->assertRedirect()->assertSessionHas('success');
        $this->assertEquals(2500.00, (float) $claim->fresh()->requested_amount);
        $this->actingAs($other)->put("/welfare/my-claims/{$claim->id}", [
            'requested_amount' => 9999, 'purpose' => 'x',
        ])->assertStatus(403);

        // ผู้รับผิดชอบแก้ได้ทุกช่องตอนรอพิจารณา
        $this->actingAs($officer)->put("/welfare/claims/{$claim->id}", [
            'requester_name' => $staff->name, 'requested_amount' => 2400,
            'claim_date' => now()->toDateString(), 'purpose' => 'เยี่ยมไข้ผู้ป่วยใน (แก้โดยเจ้าหน้าที่)',
        ])->assertRedirect()->assertSessionHas('success');
        $this->assertEquals(2400.00, (float) $claim->fresh()->requested_amount);

        // อนุมัติ (ยังไม่จ่าย) -> แก้ยอดอนุมัติต้องมีเหตุผล
        $this->actingAs($officer)->put("/welfare/claims/{$claim->id}/approve", [
            'account_id' => $generalAcc->id, 'approved_amount' => 2000,
        ])->assertRedirect();
        $this->assertEquals('approved', $claim->fresh()->status);
        $this->actingAs($staff)->put("/welfare/my-claims/{$claim->id}", [
            'requested_amount' => 5000, 'purpose' => 'x',
        ])->assertSessionHas('error');

        $this->actingAs($officer)->put("/welfare/claims/{$claim->id}", [
            'approved_amount' => 1800, 'purpose' => 'เยี่ยมไข้ผู้ป่วยใน',
        ])->assertSessionHas('error');
        $this->assertEquals(2000.00, (float) $claim->fresh()->approved_amount);

        $this->actingAs($officer)->put("/welfare/claims/{$claim->id}", [
            'approved_amount' => 1800, 'edit_reason' => 'ปรับตามระเบียบ', 'purpose' => 'เยี่ยมไข้ผู้ป่วยใน',
            'requested_amount' => 99999, // สถานะนี้แก้ยอดขอเบิกไม่ได้ ต้องถูกละเลย
        ])->assertSessionHas('success');
        $claim->refresh();
        $this->assertEquals(1800.00, (float) $claim->approved_amount);
        $this->assertEquals(2400.00, (float) $claim->requested_amount);
        $this->assertStringContainsString('ปรับตามระเบียบ', $claim->approval_note);

        // จ่ายแล้ว -> แก้ได้เฉพาะรายละเอียด ยอดเงินคงเดิม และชื่อรายการในสมุดบัญชีปรับตาม
        $this->actingAs($officer)->put("/welfare/claims/{$claim->id}/pay", [
            'account_id' => $generalAcc->id, 'paid_date' => now()->toDateString(),
        ])->assertRedirect();
        $this->actingAs($officer)->put("/welfare/claims/{$claim->id}", [
            'approved_amount' => 100, 'purpose' => 'เยี่ยมไข้ผู้ป่วยใน ตึกพิเศษ',
        ])->assertSessionHas('success');
        $claim->refresh();
        $this->assertEquals(1800.00, (float) $claim->approved_amount);
        $tx = WelfareTransaction::where('claim_id', $claim->id)->firstOrFail();
        $this->assertEquals(1800.00, (float) $tx->amount);
        $this->assertEquals('เยี่ยมไข้ผู้ป่วยใน ตึกพิเศษ', $tx->note);
        $this->assertTrue(WelfareTransactionLog::where('transaction_id', $tx->id)->where('action', 'update')->exists());
        $this->actingAs($officer)->get('/welfare/claims')->assertStatus(200)->assertSee('แก้ไขคำขอเบิก');

        // ---------- คำขอยืม ----------
        $this->actingAs($officer)->post('/welfare/loans', [
            'borrower_name' => 'ผู้ยืมทดสอบแก้ไข', 'requested_amount' => 3000,
            'loan_date' => now()->toDateString(), 'purpose' => 'ค่ารักษาพยาบาล',
        ])->assertRedirect();
        $loan = WelfareLoan::firstOrFail();

        // รอพิจารณา: แก้ยอดและจำนวนงวดได้ ยอดต่องวดคำนวณใหม่
        $this->actingAs($officer)->put("/welfare/loans/{$loan->id}", [
            'borrower_name' => 'ผู้ยืมทดสอบแก้ไข', 'requested_amount' => 6000, 'installments' => 3,
            'loan_date' => now()->toDateString(), 'purpose' => 'ค่ารักษาพยาบาลบุตร',
        ])->assertSessionHas('success');
        $loan->refresh();
        $this->assertEquals(6000.00, (float) $loan->requested_amount);
        $this->assertEquals(3, (int) $loan->installments);
        $this->assertEquals(2000.00, (float) $loan->installment_amount);

        // อนุมัติแบบยังไม่จ่าย แล้วแก้เงื่อนไขอนุมัติ -> ตารางงวดสร้างใหม่ ยังไม่ลงบัญชี
        $this->actingAs($officer)->put("/welfare/loans/{$loan->id}/approve", [
            'account_id' => $loanAcc->id, 'approved_amount' => 6000, 'installments' => 3,
        ])->assertRedirect();
        $this->assertEquals('approved', $loan->fresh()->status);
        $this->actingAs($officer)->put("/welfare/loans/{$loan->id}/approve", [
            'account_id' => $loanAcc->id, 'approved_amount' => 4000, 'installments' => 4,
        ])->assertSessionHas('success');
        $loan->refresh();
        $this->assertEquals('approved', $loan->status);
        $this->assertEquals(4000.00, (float) $loan->approved_amount);
        $this->assertCount(4, $loan->installmentRows);
        $this->assertEquals(0, WelfareTransaction::where('loan_id', $loan->id)->count());

        // จ่ายเงินแล้ว: แก้ยอดไม่ได้ (ไม่ถูกนำไปใช้) แต่แก้รายละเอียดได้ และแก้เงื่อนไขอนุมัติไม่ได้แล้ว
        $this->actingAs($officer)->put("/welfare/loans/{$loan->id}/disburse", [
            'account_id' => $loanAcc->id, 'disbursed_date' => now()->toDateString(),
        ])->assertRedirect();
        $this->assertEquals('borrowed', $loan->fresh()->status);
        $this->actingAs($officer)->put("/welfare/loans/{$loan->id}", [
            'requested_amount' => 99999, 'purpose' => 'ค่ารักษาพยาบาลบุตร (แนบใบเสร็จแล้ว)', 'borrower_phone' => '0800000000',
        ])->assertSessionHas('success');
        $loan->refresh();
        $this->assertEquals(6000.00, (float) $loan->requested_amount);
        $this->assertEquals('0800000000', $loan->borrower_phone);
        $this->actingAs($officer)->put("/welfare/loans/{$loan->id}/approve", [
            'account_id' => $loanAcc->id, 'approved_amount' => 100, 'installments' => 1,
        ])->assertSessionHas('error');
        $this->actingAs($officer)->get('/welfare/loans')->assertStatus(200)->assertSee('แก้ไขคำขอยืม');
    }

    public function test_hospital_loan_plan_with_even_interest_charges_equal_installments_and_splits_each_payment(): void
    {
        $officer = $this->createUser('1100900900902', 'เหรัญญิกดอกเฉลี่ยทุกงวด');
        $this->grantSubModules($officer, ['welfare.index', 'welfare.loan_book', 'welfare.cash_book', 'welfare.loans', 'welfare.settings'], true);

        $loanAcc = WelfareAccount::create([
            'bank_name' => 'ธนาคารกรุงไทย', 'account_name' => 'บัญชีเงินยืมสวัสดิการ',
            'account_scope' => WelfareAccount::SCOPE_LOAN, 'opening_balance' => 50000, 'is_default' => true, 'active' => 'Y',
        ]);
        $cashAcc = WelfareAccount::create([
            'bank_name' => 'เงินสดในมือ', 'account_name' => 'สมุดบัญชีเงินสด',
            'account_scope' => WelfareAccount::SCOPE_CASH, 'opening_balance' => 0, 'is_default' => true, 'active' => 'Y',
        ]);

        // แผน 10,000 เฉลี่ยทุกงวด · แผน 4,000 ชำระงวดสุดท้าย
        $this->actingAs($officer)->put('/welfare/settings/loan-plans', [
            'interest_type' => 'flat_per_month', 'default_interest_rate' => '0', 'default_installments' => '1', 'max_installments' => '12', 'installment_due_day' => '25',
            'plans' => [
                ['id' => 'p4000', 'name' => 'วงเงิน 4,000 บาท ผ่อน 5 เดือน', 'amount' => 4000, 'installments' => 5, 'interest_amount' => 100, 'interest_timing' => 'last', 'active' => 1],
                ['id' => 'p10000', 'name' => 'วงเงิน 10,000 บาท ผ่อน 6 เดือน', 'amount' => 10000, 'installments' => 6, 'interest_amount' => 200, 'interest_timing' => 'even', 'active' => 1],
            ],
        ])->assertSessionHas('success');
        $this->assertEquals('even', WelfareSetting::findLoanPlan('p10000')['interest_timing']);
        $this->assertEquals('last', WelfareSetting::findLoanPlan('p4000')['interest_timing']);

        $this->actingAs($officer)->post('/welfare/loans', [
            'loan_plan' => 'p10000', 'borrower_name' => 'ผู้ยืมดอกเฉลี่ย', 'requested_amount' => 1, 'installments' => 1,
            'loan_date' => now()->toDateString(), 'purpose' => 'ค่าใช้จ่ายจำเป็น',
        ])->assertRedirect();
        $loan = WelfareLoan::firstOrFail();
        $this->assertEquals(WelfareLoan::INTEREST_FIXED_EVEN, $loan->interest_type);

        $this->actingAs($officer)->put("/welfare/loans/{$loan->id}/approve", [
            'loan_plan' => 'p10000', 'account_id' => $loanAcc->id, 'approved_amount' => 1, 'installments' => 1,
            'disburse_now' => '1', 'disbursed_date' => now()->toDateString(),
        ])->assertRedirect();
        $loan->refresh();
        $this->assertEquals(10200.00, (float) $loan->total_payable);
        $this->assertEquals(1700.00, (float) $loan->installment_amount);

        // ทุกงวด 1,700.00 · ดอกเบี้ยรวม 200.00 · เงินต้นรวม 10,000.00
        $rows = $loan->installmentRows()->orderBy('installment_no')->get();
        $this->assertEquals([1700.0, 1700.0, 1700.0, 1700.0, 1700.0, 1700.0], $rows->map(fn ($r) => (float) $r->total_due)->all());
        $this->assertEquals([33.33, 33.33, 33.33, 33.33, 33.33, 33.35], $rows->map(fn ($r) => (float) $r->interest_due)->all());
        $this->assertEquals(10000.00, round((float) $rows->sum('principal_due'), 2));
        $this->assertEquals(200.00, round((float) $rows->sum('interest_due'), 2));

        // จ่ายงวดละ 1,700 -> ไม่มีรายการ "โปะ" และดอกเบี้ย 33.33 เข้าบัญชีเงินสดที่เลือกทุกครั้ง
        $this->actingAs($officer)->post("/welfare/loans/{$loan->id}/repay", [
            'account_id' => $loanAcc->id, 'interest_account_id' => $cashAcc->id,
            'paid_amount' => 1700, 'tx_date' => now()->toDateString(),
        ])->assertRedirect();
        // ระหว่างผ่อน ดอกเบี้ยสะสมในสมุดเงินยืม ยังไม่โอน
        $this->assertEquals(0.00, $cashAcc->fresh()->current_balance);
        $this->assertEquals(41700.00, $loanAcc->fresh()->current_balance);
        $this->assertEquals(33.33, $loan->fresh()->interestPendingTransfer());
        $this->actingAs($officer)->get('/welfare/loans')->assertStatus(200)->assertSee('ดอกเบี้ยยังไม่โอน 33.33');
        $this->assertSame('paid', $loan->installmentRows()->where('installment_no', 1)->value('status'));
        $this->assertSame('pending', $loan->installmentRows()->where('installment_no', 2)->value('status'));
        $this->assertSame(0, WelfareTransaction::where('loan_id', $loan->id)->where('title', 'like', '%โปะ%')->count());

        for ($i = 0; $i < 5; $i++) {
            $this->actingAs($officer)->post("/welfare/loans/{$loan->id}/repay", [
                'account_id' => $loanAcc->id, 'interest_account_id' => $cashAcc->id,
                'paid_amount' => 1700, 'tx_date' => now()->toDateString(),
            ])->assertRedirect();
        }
        $this->assertEquals('returned', $loan->fresh()->status);
        // ชำระครบ -> โอนดอกเบี้ยรวม 200 ไปบัญชีที่เลือกครั้งเดียว
        $this->assertEquals(200.00, $cashAcc->fresh()->current_balance);
        $this->assertEquals(50000.00, $loanAcc->fresh()->current_balance);
        $this->assertEquals(0.00, $loan->fresh()->interestPendingTransfer());
        $this->assertSame(1, WelfareTransaction::where('account_id', $cashAcc->id)->count());
        $this->actingAs($officer)->get('/welfare/loans')->assertStatus(200)->assertSee('โอนดอกเบี้ยแล้ว 200.00');

        $this->actingAs($officer)->get("/welfare/loans/{$loan->id}/print")->assertStatus(200)->assertSee('ดอกเบี้ยคงที่ เฉลี่ยทุกงวด');
    }

    public function test_hospital_loan_plan_fixed_interest_on_last_installment_is_split_into_chosen_account(): void
    {
        $officer = $this->createUser('1100900900901', 'เหรัญญิกแผนเงินยืม');
        $this->grantSubModules($officer, ['welfare.index', 'welfare.loan_book', 'welfare.cash_book', 'welfare.loans', 'welfare.settings'], true);

        $loanAcc = WelfareAccount::create([
            'bank_name' => 'ธนาคารกรุงไทย', 'account_name' => 'บัญชีเงินยืมสวัสดิการ',
            'account_scope' => WelfareAccount::SCOPE_LOAN, 'opening_balance' => 50000, 'is_default' => true, 'active' => 'Y',
        ]);
        $cashAcc = WelfareAccount::create([
            'bank_name' => 'เงินสดในมือ', 'account_name' => 'สมุดบัญชีเงินสด',
            'account_scope' => WelfareAccount::SCOPE_CASH, 'opening_balance' => 0, 'is_default' => true, 'active' => 'Y',
        ]);

        // หน้าตั้งค่าแสดงแผนเริ่มต้น และแก้/เพิ่มแผนได้
        $this->actingAs($officer)->get('/welfare/settings')->assertStatus(200)->assertSee('วงเงิน 4,000 บาท ผ่อน 5 เดือน');
        $this->actingAs($officer)->put('/welfare/settings/loan-plans', [
            'interest_type' => 'flat_per_month', 'default_interest_rate' => '0', 'default_installments' => '1', 'max_installments' => '12', 'installment_due_day' => '25',
            'plans' => [
            ['id' => 'p4000', 'name' => 'วงเงิน 4,000 บาท ผ่อน 5 เดือน', 'amount' => 4000, 'installments' => 5, 'interest_amount' => 100, 'active' => 1],
            ['id' => 'p10000', 'name' => 'วงเงิน 10,000 บาท ผ่อน 6 เดือน', 'amount' => 10000, 'installments' => 6, 'interest_amount' => 200, 'active' => 1],
            ['id' => '', 'name' => 'วงเงิน 20,000 บาท ผ่อน 10 เดือน', 'amount' => 20000, 'installments' => 10, 'interest_amount' => 400, 'active' => 1],
        ]])->assertRedirect()->assertSessionHas('success');
        $this->assertCount(3, WelfareSetting::loanPlans(true));

        // สร้างคำขอด้วยแผน (ยอดที่ client แก้มาจะถูกแทนด้วยค่าจากแผน)
        $this->actingAs($officer)->post('/welfare/loans', [
            'loan_plan' => 'p4000', 'borrower_name' => 'ผู้ยืมตามแผน', 'requested_amount' => 99999, 'installments' => 1,
            'loan_date' => now()->toDateString(), 'purpose' => 'ค่าใช้จ่ายจำเป็น',
        ])->assertRedirect();
        $loan = WelfareLoan::firstOrFail();
        $this->assertEquals(4000.00, (float) $loan->requested_amount);
        $this->assertEquals(5, (int) $loan->installments);
        $this->assertEquals(WelfareLoan::INTEREST_FIXED_LAST, $loan->interest_type);
        $this->assertEquals(100.00, (float) $loan->interest_amount);

        // อนุมัติตามแผนและจ่ายทันที -> งวด 800 x4 และงวดสุดท้าย 900
        $this->actingAs($officer)->put("/welfare/loans/{$loan->id}/approve", [
            'loan_plan' => 'p4000', 'account_id' => $loanAcc->id, 'approved_amount' => 1, 'installments' => 1,
            'disburse_now' => '1', 'disbursed_date' => now()->toDateString(),
        ])->assertRedirect();
        $loan->refresh();
        $this->assertEquals(4000.00, (float) $loan->approved_amount);
        $rows = $loan->installmentRows()->orderBy('installment_no')->get();
        $this->assertEquals([800.0, 800.0, 800.0, 800.0, 900.0], $rows->map(fn ($r) => (float) $r->total_due)->all());
        $this->assertEquals([0.0, 0.0, 0.0, 0.0, 100.0], $rows->map(fn ($r) => (float) $r->interest_due)->all());
        $this->assertEquals(46000.00, $loanAcc->fresh()->current_balance);

        // งวด 1-4 ไม่มีดอกเบี้ย -> ลงสมุดเงินยืมอย่างเดียว
        for ($i = 0; $i < 4; $i++) {
            $this->actingAs($officer)->post("/welfare/loans/{$loan->id}/repay", [
                'account_id' => $loanAcc->id, 'interest_account_id' => $cashAcc->id,
                'paid_amount' => 800, 'tx_date' => now()->toDateString(),
            ])->assertRedirect();
        }
        $this->assertEquals(49200.00, $loanAcc->fresh()->current_balance);
        $this->assertEquals(0.00, $cashAcc->fresh()->current_balance);

        // งวดสุดท้าย 900 -> เงินต้น 800 เข้าเงินยืม / ดอกเบี้ย 100 เข้าบัญชีเงินสดที่เลือก หมวดดอกเบี้ยเงินยืมสวัสดิการ
        $this->actingAs($officer)->post("/welfare/loans/{$loan->id}/repay", [
            'account_id' => $loanAcc->id, 'interest_account_id' => $cashAcc->id,
            'paid_amount' => 900, 'tx_date' => now()->toDateString(),
        ])->assertRedirect();
        $loan->refresh();
        $this->assertEquals('returned', $loan->status);
        $this->assertEquals(50000.00, $loanAcc->fresh()->current_balance);
        $this->assertEquals(100.00, $cashAcc->fresh()->current_balance);
        $interestTx = WelfareTransaction::where('account_id', $cashAcc->id)->firstOrFail();
        $this->assertEquals('loan_interest', $interestTx->category->system_code);
        $this->assertStringStartsWith(WelfareLoan::INTEREST_TRANSFER_PREFIX . $loan->id . '-', $interestTx->transfer_group);
        $this->assertEquals($loanAcc->id, $interestTx->counterpart_account_id);

        // ยกเลิกการรับคืนงวดสุดท้าย -> ลบทั้งเงินต้นและดอกเบี้ยในชุดเดียวกัน
        $this->actingAs($officer)->post("/welfare/loans/{$loan->id}/undo-repayment", ['undo_reason' => 'รับผิดงวด'])
            ->assertSessionHas('success');
        $loan->refresh();
        $this->assertEquals('partial', $loan->status);
        $this->assertEquals(900.00, $loan->remainingBalance());
        $this->assertEquals(49200.00, $loanAcc->fresh()->current_balance);
        $this->assertEquals(0.00, $cashAcc->fresh()->current_balance);

        // ปิดบัญชีพร้อมลดดอกเบี้ย 50 -> เงินต้น 800 เข้าเงินยืม / ดอกเบี้ย 50 เข้าบัญชีรับ-จ่ายหลัก (ค่าเริ่มต้น)
        $this->actingAs($officer)->post("/welfare/loans/{$loan->id}/close", [
            'account_id' => $loanAcc->id, 'tx_date' => now()->toDateString(), 'interest_discount' => 50,
        ])->assertRedirect();
        $this->assertEquals('returned', $loan->fresh()->status);
        $this->assertEquals(50000.00, $loanAcc->fresh()->current_balance);
        $generalAcc = WelfareAccount::where('account_scope', WelfareAccount::SCOPE_GENERAL)->firstOrFail();
        $this->assertEquals(50.00, (float) WelfareTransaction::where('account_id', $generalAcc->id)->where('transfer_group', 'like', WelfareLoan::INTEREST_TRANSFER_PREFIX . $loan->id . '-%')->sum('amount'));

        // หน้าที่เกี่ยวข้อง render ได้
        $this->actingAs($officer)->get('/welfare/loans')->assertStatus(200)->assertSee('ชำระงวดสุดท้าย');
        $this->actingAs($officer)->get("/welfare/loans/{$loan->id}/print")->assertStatus(200)->assertSee('ดอกเบี้ยคงที่ ชำระงวดสุดท้าย');

        // แผนที่ปิดใช้งาน/ไม่มีอยู่ ใช้ไม่ได้
        $this->actingAs($officer)->post('/welfare/loans', [
            'loan_plan' => 'not-exist', 'borrower_name' => 'x', 'requested_amount' => 1000,
            'loan_date' => now()->toDateString(), 'purpose' => 'x',
        ])->assertSessionHasErrors('loan_plan');

        // เปิด "บังคับเลือกแผนเงินยืม" -> กำหนดเองไม่ได้ ต้องเลือกแผน
        $this->actingAs($officer)->put('/welfare/settings/loan-plans', [
            'interest_type' => 'flat_per_month', 'default_interest_rate' => '0', 'default_installments' => '1', 'max_installments' => '12', 'installment_due_day' => '25',
            'require_loan_plan' => '1',
            'plans' => [['id' => 'p4000', 'name' => 'วงเงิน 4,000 บาท ผ่อน 5 เดือน', 'amount' => 4000, 'installments' => 5, 'interest_amount' => 100, 'active' => 1]],
        ])->assertSessionHas('success');
        $this->assertEquals('1', WelfareSetting::getValue('require_loan_plan'));
        $this->actingAs($officer)->get('/welfare/settings')->assertStatus(200)
            ->assertSee('ดอกเบี้ยกรณีไม่เลือกแผน (กำหนดเอง)')
            ->assertSee('บังคับเลือกแผนเงินยืม');
        $countBefore = WelfareLoan::count();
        $this->actingAs($officer)->post('/welfare/loans', [
            'borrower_name' => 'กำหนดเอง', 'requested_amount' => 1000,
            'loan_date' => now()->toDateString(), 'purpose' => 'x',
        ])->assertSessionHasErrors('loan_plan');
        $this->assertEquals($countBefore, WelfareLoan::count());
        $this->actingAs($officer)->post('/welfare/loans', [
            'loan_plan' => 'p4000', 'borrower_name' => 'ตามแผน', 'requested_amount' => 1000,
            'loan_date' => now()->toDateString(), 'purpose' => 'x',
        ])->assertSessionHasNoErrors();
        $this->assertEquals($countBefore + 1, WelfareLoan::count());
        $this->actingAs($officer)->get('/welfare/loans')->assertStatus(200)->assertSee('-- เลือกแผนเงินยืม --');
    }

    public function test_refundable_claim_is_returned_in_parts_and_reported_by_type(): void
    {
        $staff   = $this->createUser('1100800900901', 'เจ้าหน้าที่เบิกแบบต้องคืน');
        $officer = $this->createUser('1100800900902', 'ผู้รับผิดชอบเบิก');
        $this->grantSubModules($officer, ['welfare.index', 'welfare.claims'], true);

        $generalAcc = WelfareAccount::create([
            'bank_name' => 'ธนาคารกรุงไทย', 'account_name' => 'บัญชีรับ-จ่ายสวัสดิการ',
            'account_scope' => WelfareAccount::SCOPE_GENERAL, 'opening_balance' => 100000, 'is_default' => true, 'active' => 'Y',
        ]);

        // คำขอ 1: เบิกแบบต้องคืน 47,000 (ผู้ขอไม่ได้เลือก เจ้าหน้าที่เลือกตอนอนุมัติ)
        $this->actingAs($staff)->post('/welfare/my-claims', [
            'requester_name' => $staff->name, 'requested_amount' => 47000, 'purpose' => 'สำรองงานประชุม',
        ])->assertRedirect();
        $refund = WelfareClaim::latest('id')->firstOrFail();
        $this->assertEquals('outright', $refund->claim_type);

        $this->actingAs($officer)->put("/welfare/claims/{$refund->id}/approve", [
            'account_id' => $generalAcc->id, 'approved_amount' => 47000, 'pay_now' => 1,
            'paid_date' => now()->toDateString(), 'claim_type' => 'refundable',
        ])->assertSessionHas('success');
        $refund->refresh();
        $this->assertTrue($refund->isRefundable());
        $this->assertEquals('pending', $refund->returnStatus());
        $payTx = $refund->transactions()->firstOrFail();
        $this->assertEquals('claim_refundable_out', $payTx->category->system_code);
        $this->assertStringContainsString('จ่ายเบิกแบบต้องคืน', $payTx->title);

        // คำขอ 2: เบิกจ่ายขาด 3,000 (ค่าเริ่มต้น)
        $this->actingAs($staff)->post('/welfare/my-claims', [
            'requester_name' => $staff->name, 'requested_amount' => 3000, 'purpose' => 'เยี่ยมไข้',
        ])->assertRedirect();
        $outright = WelfareClaim::latest('id')->firstOrFail();
        $this->actingAs($officer)->put("/welfare/claims/{$outright->id}/approve", [
            'account_id' => $generalAcc->id, 'approved_amount' => 3000, 'pay_now' => 1, 'paid_date' => now()->toDateString(),
        ])->assertSessionHas('success');
        $this->assertEquals('outright', $outright->fresh()->claim_type);
        $this->assertNull($outright->fresh()->returnStatus());

        // รับคืนบางส่วน และห้ามเกินยอดค้าง
        $this->actingAs($officer)->post("/welfare/claims/{$refund->id}/return", [
            'account_id' => $generalAcc->id, 'amount' => 20000, 'tx_date' => now()->toDateString(),
        ])->assertSessionHas('success');
        $refund->refresh();
        $this->assertEquals(20000.00, (float) $refund->returned_amount);
        $this->assertEquals(27000.00, $refund->outstandingReturn());
        $this->assertEquals('partial', $refund->returnStatus());

        $this->actingAs($officer)->post("/welfare/claims/{$refund->id}/return", [
            'account_id' => $generalAcc->id, 'amount' => 30000, 'tx_date' => now()->toDateString(),
        ])->assertSessionHasErrors('amount');

        // เปลี่ยนเป็นเบิกจ่ายขาดไม่ได้เมื่อมีการรับคืนแล้ว
        $this->actingAs($officer)->put("/welfare/claims/{$refund->id}", [
            'purpose' => 'สำรองงานประชุม', 'claim_type' => 'outright',
        ])->assertSessionHas('error');
        $this->assertTrue($refund->fresh()->isRefundable());

        // รายงานตามตัวกรอง
        $this->actingAs($officer)->get('/welfare/claims?claim_type=refundable')
            ->assertStatus(200)->assertSee($refund->claim_no)->assertDontSee($outright->claim_no)
            ->assertSee('27,000.00');
        $this->actingAs($officer)->get('/welfare/claims?claim_type=outright')
            ->assertStatus(200)->assertSee($outright->claim_no)->assertDontSee($refund->claim_no);
        $this->actingAs($officer)->get('/welfare/claims?return_status=partial')
            ->assertStatus(200)->assertSee($refund->claim_no)->assertDontSee($outright->claim_no);
        $this->actingAs($officer)->get('/welfare/claims?return_status=full')
            ->assertStatus(200)->assertDontSee($refund->claim_no);
        $this->actingAs($staff)->get('/welfare/my-claims')->assertStatus(200)->assertSee('ค้างคืน 27,000.00');

        // คืนครบ
        $this->actingAs($officer)->post("/welfare/claims/{$refund->id}/return", [
            'account_id' => $generalAcc->id, 'amount' => 27000, 'tx_date' => now()->toDateString(),
        ])->assertSessionHas('success');
        $refund->refresh();
        $this->assertEquals('full', $refund->returnStatus());
        $this->assertNotNull($refund->returned_at);
        $this->assertEquals(47000.00, (float) $refund->transactions()->where('tx_type', 'income')->sum('amount'));
        $this->actingAs($officer)->post("/welfare/claims/{$refund->id}/return", [
            'account_id' => $generalAcc->id, 'amount' => 1, 'tx_date' => now()->toDateString(),
        ])->assertSessionHas('error');

        // ยกเลิกการรับคืนครั้งล่าสุด -> กลับเป็นคืนบางส่วน
        $this->actingAs($officer)->post("/welfare/claims/{$refund->id}/undo-return", ['reason' => 'บันทึกผิด'])
            ->assertSessionHas('success');
        $refund->refresh();
        $this->assertEquals(20000.00, (float) $refund->returned_amount);
        $this->assertNull($refund->returned_at);
        $this->assertEquals('partial', $refund->returnStatus());

        // ยอดบัญชี: 100000 - 47000 - 3000 + 20000
        $balance = 100000
            + (float) WelfareTransaction::where('account_id', $generalAcc->id)->where('tx_type', 'income')->sum('amount')
            - (float) WelfareTransaction::where('account_id', $generalAcc->id)->where('tx_type', 'expense')->sum('amount');
        $this->assertEquals(70000.00, round($balance, 2));

        // ยกเลิกคำขอ -> ลบรายการจ่ายและรับคืนทั้งหมด
        $this->actingAs($officer)->put("/welfare/claims/{$refund->id}/cancel", ['cancelled_reason' => 'ทดสอบ'])
            ->assertSessionHas('success');
        $this->assertEquals(0, $refund->transactions()->count());
    }

    public function test_book_movement_and_transfer_notify_active_officers(): void
    {
        $actor    = $this->createUser('1101101101101', 'เจ้าหน้าที่บันทึกบัญชี');
        $receiver = $this->createUser('1101101101102', 'เหรัญญิกผู้รับแจ้งเตือน');
        $inactive = $this->createUser('1101101101103', 'ผู้รับผิดชอบปิดใช้งาน');

        $this->grantSubModules($actor, ['welfare.index', 'welfare.settings'], true);

        WelfareOfficer::create([
            'user_id'           => $receiver->id,
            'cid'               => $receiver->username,
            'full_name'         => $receiver->name,
            'notify_in_app'     => true,
            'notify_moph_alert' => false,
            'active'            => 'Y',
        ]);
        WelfareOfficer::create([
            'user_id'           => $inactive->id,
            'cid'               => $inactive->username,
            'full_name'         => $inactive->name,
            'notify_in_app'     => true,
            'notify_moph_alert' => false,
            'active'            => 'N',
        ]);

        $generalAcc = WelfareAccount::create([
            'bank_name'       => 'ธนาคารกรุงไทย',
            'account_name'    => 'บัญชีรับ-จ่ายหลัก',
            'account_scope'   => WelfareAccount::SCOPE_GENERAL,
            'opening_balance' => 10000,
            'is_default'      => true,
            'active'          => 'Y',
        ]);
        $cashAcc = WelfareAccount::create([
            'bank_name'       => 'เงินสด',
            'account_name'    => 'บัญชีเงินสดย่อย',
            'account_scope'   => WelfareAccount::SCOPE_CASH,
            'opening_balance' => 2000,
            'is_default'      => true,
            'active'          => 'Y',
        ]);

        // 1. บันทึกรายรับ-รายจ่าย -> แจ้งเตือนเฉพาะผู้รับผิดชอบที่ active
        $this->actingAs($actor)->post('/welfare/transactions', [
            'account_id' => $generalAcc->id,
            'tx_type'    => 'income',
            'tx_date'    => now()->toDateString(),
            'tx_time'    => '10:30',
            'amount'     => 5000,
            'title'      => 'รับเงินสนับสนุนสวัสดิการ',
        ])->assertRedirect()->assertSessionHas('success');

        $txNotif = WelfareNotification::where('recipient_user_id', $receiver->id)
            ->where('event_type', 'book_tx_recorded')
            ->firstOrFail();
        $this->assertStringContainsString('5,000.00', $txNotif->message);
        $this->assertStringContainsString('15,000.00', $txNotif->message);
        $this->assertStringContainsString('สมุดบัญชีรับ-จ่าย', $txNotif->title);
        $this->assertFalse(WelfareNotification::where('recipient_user_id', $inactive->id)->exists());

        // 2. โอนเงินระหว่างบัญชี -> แจ้งเตือนเฉพาะผู้รับผิดชอบที่ active พร้อมยอดคงเหลือทั้ง 2 บัญชี
        $this->actingAs($actor)->post('/welfare/transfers', [
            'from_account_id' => $generalAcc->id,
            'to_account_id'   => $cashAcc->id,
            'amount'          => 3000,
            'tx_date'         => now()->toDateString(),
            'tx_time'         => '11:00',
            'note'            => 'สำรองเงินสดประจำสัปดาห์',
        ])->assertRedirect()->assertSessionHas('success');

        $trfNotif = WelfareNotification::where('recipient_user_id', $receiver->id)
            ->where('event_type', 'book_transfer_recorded')
            ->firstOrFail();
        $this->assertStringContainsString('3,000.00', $trfNotif->message);
        $this->assertStringContainsString('12,000.00', $trfNotif->message);
        $this->assertStringContainsString('5,000.00', $trfNotif->message);
        $this->assertStringContainsString('บัญชีรับ-จ่ายหลัก', $trfNotif->message);
        $this->assertStringContainsString('บัญชีเงินสดย่อย', $trfNotif->message);

        // 3. ปิดสวิตช์ notify_book_movement -> ไม่สร้างแจ้งเตือนเพิ่ม
        WelfareSetting::setValue('notify_book_movement', '0');
        $countBefore = WelfareNotification::count();

        $this->actingAs($actor)->post('/welfare/transactions', [
            'account_id' => $generalAcc->id,
            'tx_type'    => 'expense',
            'tx_date'    => now()->toDateString(),
            'amount'     => 500,
            'title'      => 'ซื้ออุปกรณ์สำนักงาน',
        ])->assertRedirect();

        $this->assertEquals($countBefore, WelfareNotification::count());
    }
}
