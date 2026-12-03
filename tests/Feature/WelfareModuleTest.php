<?php

namespace Tests\Feature;

use App\Models\SysModule;
use App\Models\SysSubModule;
use App\Models\User;
use App\Models\WelfareAccount;
use App\Models\WelfareClaim;
use App\Models\WelfareLoan;
use App\Models\WelfareNotification;
use App\Models\WelfareOfficer;
use App\Models\WelfareSetting;
use App\Models\WelfareTransaction;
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

    public function test_borrower_sub_module_controls_who_can_borrow_and_isolates_records(): void
    {
        $allowedBorrower = $this->createUser('1100100100101', 'พยาบาล ก.');
        $blockedStaff    = $this->createUser('1100100100102', 'เจ้าหน้าที่ ข.');
        $otherBorrower   = $this->createUser('1100100100103', 'เจ้าหน้าที่ ค.');

        $this->grantSubModules($allowedBorrower, ['welfare.my_loans']);
        $this->grantSubModules($otherBorrower, ['welfare.my_loans']);

        // Blocked staff without welfare.my_loans cannot access or submit loan requests
        $this->actingAs($blockedStaff)->get('/welfare/my-loans')->assertStatus(403);
        $this->actingAs($blockedStaff)->post('/welfare/my-loans', [
            'borrower_name'    => 'เจ้าหน้าที่ ข.',
            'requested_amount' => 3000,
            'purpose'          => 'ทดสอบ',
        ])->assertStatus(403);

        // Allowed borrower can view my-loans, submit request, and print own form, but gets 403 on officer screens
        $this->actingAs($allowedBorrower)->get('/welfare/my-loans')->assertStatus(200);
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

    public function test_full_welfare_loan_lifecycle_with_custom_approved_amount_interest_and_passbook_sync(): void
    {
        $officer  = $this->createUser('1100200200201', 'เหรัญญิกสวัสดิการ');
        $borrower = $this->createUser('1100200200202', 'นายสมชาย รักงาน');

        $this->grantSubModules($officer, ['welfare.index', 'welfare.claims', 'welfare.my_claims', 'welfare.loan_book', 'welfare.loans', 'welfare.my_loans', 'welfare.settings'], true);
        $this->grantSubModules($borrower, ['welfare.my_loans']);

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
            'enable_interest'       => '1',
            'interest_type'         => 'flat_per_month',
            'default_interest_rate' => '1.00',
            'default_installments'  => '4',
            'max_installments'      => '12',
            'due_remind_days'       => '3',
            'overdue_repeat_days'   => '3',
        ])->assertRedirect();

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
        $this->assertEquals(95560.00, $account->fresh()->current_balance);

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
        // Bank balance = 100,000 opening - 6,000 disbursed + 6,240 repaid = 100,240
        $this->assertEquals(100240.00, $account->fresh()->current_balance);
        $this->assertTrue(WelfareNotification::where('recipient_user_id', $borrower->id)->where('event_type', 'loan_returned')->exists());

        // Passbook, loan book, loans management, and settings pages all render cleanly
        $this->actingAs($officer)->get('/welfare')->assertStatus(200);
        $this->actingAs($officer)->get('/welfare/loan-book')->assertStatus(200)->assertSee('100,240.00');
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
        // but CANNOT borrow (ยืม) or access officer pages
        $this->actingAs($regularStaff)->get('/welfare/my-claims')->assertStatus(200);
        $this->actingAs($regularStaff)->get('/welfare/my-loans')->assertStatus(403);
        $this->actingAs($regularStaff)->get('/welfare')->assertStatus(403);
        $this->actingAs($regularStaff)->get('/welfare/loan-book')->assertStatus(403);

        // Checking ONLY main module `welfare` (no sub-modules) also restricts regular user strictly to `welfare.my_claims`
        $welfareMod = SysModule::where('code', 'welfare')->firstOrFail();
        $regularStaff->sysModules()->sync([$welfareMod->id]);
        $regularStaff->sysSubModules()->sync([]);
        PermissionService::clearUserCache($regularStaff->id);

        $this->actingAs($regularStaff)->get('/welfare/my-claims')->assertStatus(200);
        $this->actingAs($regularStaff)->get('/welfare/my-loans')->assertStatus(403);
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

    public function test_installment_schedule_overpayment_rollover_early_closure_and_installment_reminders(): void
    {
        $officer  = $this->createUser('1100500500501', 'เจ้าหน้าที่การเงินสวัสดิการ');
        $borrower = $this->createUser('1100500500502', 'ผู้ยืมทดสอบงวด');

        $this->grantSubModules($officer, ['welfare.index', 'welfare.claims', 'welfare.loan_book', 'welfare.loans', 'welfare.settings'], true);
        $this->grantSubModules($borrower, ['welfare.my_loans']);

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

        // Loan passbook balance: 50,000 - 4,000 (disburse) + 1,540 (overpay) + 2,540 (close) = 50,080
        $this->assertEquals(50080.00, $loanAcc->fresh()->current_balance);

        // Both borrower and officer views render with installment schedules cleanly
        $this->actingAs($borrower)->get('/welfare/my-loans')->assertStatus(200)->assertSee('ปิดบัญชีแล้ว');
        $this->actingAs($officer)->get('/welfare/loans')->assertStatus(200)->assertSee($loan->loan_no);
        $this->actingAs($officer)->get("/welfare/loans/{$loan->id}/print")->assertStatus(200)->assertSee('ตารางกำหนดผ่อนชำระรายงวด');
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
            ->assertSee('โอนระหว่างบัญชี');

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
}
