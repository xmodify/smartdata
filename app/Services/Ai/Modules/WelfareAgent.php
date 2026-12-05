<?php

namespace App\Services\Ai\Modules;

use App\Services\Ai\Context\SmartdataContextService;

class WelfareAgent extends AbstractModuleAgent
{
    public function code(): string
    {
        return 'welfare';
    }

    protected function defaultName(): string
    {
        return 'ระบบสวัสดิการโรงพยาบาล';
    }

    protected function defaultShortName(): string
    {
        return 'สวัสดิการ';
    }

    protected function defaultEntryRoute(): ?string
    {
        return 'welfare.my_claims';
    }

    protected function defaultAccentColor(): string
    {
        return '#0f766e';
    }

    protected function defaultIcon(): string
    {
        return 'fas fa-hand-holding-dollar';
    }

    protected function defaultTargetDb(): ?string
    {
        return 'mysql';
    }

    public function allowedTables(): array
    {
        return [
            'welfare_accounts',
            'welfare_categories',
            'welfare_transactions',
            'welfare_claims',
            'welfare_loans',
            'welfare_loan_installments',
        ];
    }

    protected function defaultPersona(): string
    {
        return 'คุณคือดองกี้ AI ผู้ช่วยประจำระบบสวัสดิการโรงพยาบาล เชี่ยวชาญด้านสมุดบัญชีรับ-จ่ายสวัสดิการ สมุดบัญชีเงินสด สมุดบัญชีเงินยืม คำขอเบิกสวัสดิการเจ้าหน้าที่ สัญญายืม-คืนเงิน ดอกเบี้ย งวดผ่อนชำระ และระเบียบสวัสดิการโรงพยาบาล';
    }

    protected function uiSubtitle(): string
    {
        return 'บัญชีรับ-จ่ายสวัสดิการ • เบิกสวัสดิการ • เงินยืม & งวดผ่อนคืน';
    }

    protected function uiWelcomeDesc(): string
    {
        return 'ผู้ช่วย AI ประจำระบบสวัสดิการโรงพยาบาล พร้อมสรุปยอดคงเหลือสมุดบัญชีรับ-จ่าย/เงินยืม/เงินสด, ติดตามคำขอเบิกสวัสดิการ, ยอดเงินยืมค้างชำระ และงวดที่ครบกำหนดคืนครับ';
    }

    protected function uiPlaceholder(): string
    {
        return 'ถามยอดบัญชีสวัสดิการ, รายรับ-รายจ่าย, คำขอเบิก, เงินยืมค้างคืน หรือระเบียบสวัสดิการ...';
    }

    protected function uiQuickPrompts(): array
    {
        return [
            [
                'icon' => '💰',
                'label' => 'สรุปยอดคงเหลือสมุดบัญชีสวัสดิการทั้งหมด',
                'prompt' => 'สรุปยอดคงเหลือปัจจุบันของสมุดบัญชีสวัสดิการแต่ละเล่ม (รับ-จ่าย, เงินยืม, เงินสด)',
                'mode' => 'smart',
            ],
            [
                'icon' => '📊',
                'label' => 'กราฟรายรับ-รายจ่ายสวัสดิการแยกตามหมวดปีนี้',
                'prompt' => 'ขอกราฟสรุปยอดรายรับและรายจ่ายสวัสดิการปีนี้ แยกตามหมวดหมู่',
                'mode' => 'smart',
            ],
            [
                'icon' => '📝',
                'label' => 'สรุปคำขอเบิกสวัสดิการแยกตามสถานะ',
                'prompt' => 'สรุปจำนวนและยอดเงินคำขอเบิกสวัสดิการทั้งหมดในปีนี้ แยกตามสถานะการอนุมัติ',
                'mode' => 'smart',
            ],
            [
                'icon' => '⏰',
                'label' => 'ตรวจสอบงวดผ่อนคืนเงินยืมที่เกินกำหนด',
                'prompt' => 'สรุปจำนวนงวดและยอดค้างชำระของสัญญายืมเงินสวัสดิการที่เกินกำหนดชำระแล้ว',
                'mode' => 'smart',
            ],
        ];
    }

    public function domainKeywords(): array
    {
        return [
            'สวัสดิการ' => 5,
            'เบิกสวัสดิการ' => 5,
            'เงินยืมสวัสดิการ' => 5,
            'ยืมเงิน' => 4,
            'สมุดบัญชีรับ-จ่าย' => 5,
            'สมุดบัญชีเงินยืม' => 5,
            'สมุดบัญชีเงินสด' => 5,
            'งวดผ่อน' => 4,
            'ค่างวด' => 4,
            'ดอกเบี้ยเงินยืม' => 5,
            'welfare' => 5,
            'welfare_claims' => 5,
            'welfare_loans' => 5,
            'welfare_transactions' => 5,
        ];
    }

    public function sqlKeywords(): array
    {
        return [
            'สวัสดิการ', 'เบิก', 'ยืมเงิน', 'งวด', 'ดอกเบี้ย', 'บัญชี', 'รายรับ', 'รายจ่าย', 'คงเหลือ', 'ค้างชำระ', 'อนุมัติ', 'จำนวน', 'ยอด', 'กราฟ',
        ];
    }

    protected function capabilitiesSummary(): string
    {
        return "- สรุปยอดยกมา รายรับ รายจ่าย และยอดคงเหลือสมุดบัญชีสวัสดิการ (`welfare_accounts`, `welfare_transactions`, `welfare_categories`)\n"
            . "- ติดตามคำขอเบิกสวัสดิการเจ้าหน้าที่แยกตามหมวดและสถานะ (`welfare_claims`)\n"
            . "- ตรวจสอบสัญญายืมเงินสวัสดิการ ยอดรับคืน และงวดผ่อนชำระที่ใกล้ครบกำหนดหรือเกินกำหนด (`welfare_loans`, `welfare_loan_installments`)";
    }

    public function schemaContext(string $question = ''): string
    {
        return app(SmartdataContextService::class)->getSchemaForDomain('welfare', $question);
    }

    public function sqlExamples(): array
    {
        return [
            [
                'question' => 'สรุปยอดคงเหลือปัจจุบันของสมุดบัญชีสวัสดิการแต่ละเล่ม',
                'db' => 'mysql',
                'sql' => "SELECT a.account_name AS 'ชื่อบัญชีสวัสดิการ', CASE a.account_scope WHEN 'general' THEN 'สมุดรับ-จ่าย' WHEN 'loan' THEN 'สมุดเงินยืม' WHEN 'cash' THEN 'สมุดเงินสด' ELSE a.account_scope END AS 'ประเภทสมุด', ROUND(a.opening_balance + COALESCE(SUM(CASE WHEN t.tx_type = 'income' THEN t.amount WHEN t.tx_type = 'expense' THEN -t.amount ELSE 0 END), 0), 2) AS 'ยอดคงเหลือ' FROM welfare_accounts a LEFT JOIN welfare_transactions t ON t.account_id = a.id AND t.deleted_at IS NULL WHERE a.active = 'Y' GROUP BY a.id, a.account_name, a.account_scope, a.opening_balance ORDER BY a.id LIMIT 20",
            ],
            [
                'question' => 'สรุปจำนวนและยอดเงินคำขอเบิกสวัสดิการในปีนี้ แยกตามสถานะ',
                'db' => 'mysql',
                'sql' => "SELECT status AS 'สถานะคำขอเบิก', COUNT(*) AS 'จำนวนรายการ', ROUND(SUM(requested_amount), 2) AS 'ยอดขอเบิกรวม', ROUND(SUM(COALESCE(approved_amount, 0)), 2) AS 'ยอดอนุมัติรวม' FROM welfare_claims WHERE claim_date BETWEEN DATE_FORMAT(CURDATE(), '%Y-01-01') AND DATE_FORMAT(CURDATE(), '%Y-12-31') GROUP BY status ORDER BY COUNT(*) DESC LIMIT 20",
            ],
            [
                'question' => 'สรุปจำนวนงวดและยอดค้างชำระของสัญญายืมเงินสวัสดิการที่เกินกำหนดชำระแล้ว',
                'db' => 'mysql',
                'sql' => "SELECT COUNT(*) AS 'จำนวนงวดเกินกำหนด', COUNT(DISTINCT i.loan_id) AS 'จำนวนสัญญา', ROUND(SUM(i.total_due - i.paid_amount), 2) AS 'ยอดค้างชำระรวม' FROM welfare_loan_installments i INNER JOIN welfare_loans l ON l.id = i.loan_id WHERE l.status IN ('borrowed', 'partial') AND i.status IN ('pending', 'partial') AND i.due_date < CURDATE() LIMIT 10",
            ],
        ];
    }

    public function followUpHints(string $question, string $sql): array
    {
        return [
            'สรุปรายจ่ายสวัสดิการรายเดือนในปีนี้',
            'คำขอเบิกสวัสดิการที่รออนุมัติมีกี่รายการ ยอดรวมเท่าไร',
            'สรุปยอดเงินยืมสวัสดิการที่ยังค้างคืนทั้งหมด',
        ];
    }
}
