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
            'welfare_loan_queues',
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
            [
                'question' => 'สรุปรายรับ-รายจ่ายจริงของสวัสดิการปีงบประมาณนี้ (ไม่นับการโอนระหว่างบัญชี)',
                'db' => 'mysql',
                'sql' => 'SELECT COALESCE(SUM(CASE WHEN t.tx_type = \'income\' THEN t.amount END), 0) AS \'รายรับรวม\', COALESCE(SUM(CASE WHEN t.tx_type = \'expense\' THEN t.amount END), 0) AS \'รายจ่ายรวม\', COALESCE(SUM(CASE WHEN t.tx_type = \'income\' THEN t.amount ELSE -t.amount END), 0) AS \'รับสุทธิ\' FROM welfare_transactions t LEFT JOIN welfare_categories c ON c.id = t.category_id WHERE t.deleted_at IS NULL AND (c.system_code IS NULL OR c.system_code NOT IN (\'transfer_in\', \'transfer_out\')) AND t.tx_date >= CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)) - 1, \'-10-01\') AND t.tx_date < CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)), \'-10-01\') LIMIT 10',
            ],
            [
                'question' => 'รายรับ-รายจ่ายปีงบประมาณนี้ แยกตามหมวดหมู่',
                'db' => 'mysql',
                'sql' => 'SELECT c.type AS \'ประเภท\', c.name AS \'หมวดหมู่\', COUNT(*) AS \'จำนวนรายการ\', SUM(t.amount) AS \'ยอดรวม (บาท)\' FROM welfare_transactions t INNER JOIN welfare_categories c ON c.id = t.category_id WHERE t.deleted_at IS NULL AND (c.system_code IS NULL OR c.system_code NOT IN (\'transfer_in\', \'transfer_out\')) AND t.tx_date >= CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)) - 1, \'-10-01\') AND t.tx_date < CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)), \'-10-01\') GROUP BY c.id, c.type, c.name ORDER BY c.type, SUM(t.amount) DESC LIMIT 30',
            ],
            [
                'question' => 'รายรับ-รายจ่ายสวัสดิการรายเดือนในปีงบประมาณนี้',
                'db' => 'mysql',
                'sql' => 'SELECT DATE_FORMAT(t.tx_date, \'%Y-%m\') AS \'เดือน\', SUM(CASE WHEN t.tx_type = \'income\' THEN t.amount ELSE 0 END) AS \'รายรับ\', SUM(CASE WHEN t.tx_type = \'expense\' THEN t.amount ELSE 0 END) AS \'รายจ่าย\' FROM welfare_transactions t LEFT JOIN welfare_categories c ON c.id = t.category_id WHERE t.deleted_at IS NULL AND (c.system_code IS NULL OR c.system_code NOT IN (\'transfer_in\', \'transfer_out\')) AND t.tx_date >= CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)) - 1, \'-10-01\') AND t.tx_date < CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)), \'-10-01\') GROUP BY DATE_FORMAT(t.tx_date, \'%Y-%m\') ORDER BY 1 LIMIT 12',
            ],
            [
                'question' => 'เงินยืมสวัสดิการที่ยังค้างอยู่ แยกตามผู้ยืม',
                'db' => 'mysql',
                'sql' => 'SELECT l.loan_no AS \'เลขที่สัญญา\', l.borrower_name AS \'ผู้ยืม\', l.borrower_department AS \'กลุ่มงาน\', l.approved_amount AS \'ยอดอนุมัติ\', l.total_payable AS \'ยอดต้องคืนรวม\', l.returned_amount AS \'คืนแล้ว\', l.total_payable - l.returned_amount AS \'คงค้าง\', l.due_date AS \'ครบกำหนดงวดสุดท้าย\', l.status AS \'สถานะ\' FROM welfare_loans l WHERE l.status IN (\'borrowed\', \'partial\') ORDER BY l.total_payable - l.returned_amount DESC LIMIT 50',
            ],
            [
                'question' => 'รายชื่อผู้ที่มีงวดผ่อนเกินกำหนดชำระ พร้อมจำนวนวันที่เกินและยอดค้าง',
                'db' => 'mysql',
                'sql' => 'SELECT l.loan_no AS \'เลขที่สัญญา\', l.borrower_name AS \'ผู้ยืม\', i.installment_no AS \'งวดที่\', i.due_date AS \'ครบกำหนด\', DATEDIFF(CURDATE(), i.due_date) AS \'เกินกำหนด (วัน)\', i.total_due - i.paid_amount AS \'ยอดค้าง (บาท)\' FROM welfare_loan_installments i INNER JOIN welfare_loans l ON l.id = i.loan_id AND l.status IN (\'borrowed\', \'partial\') WHERE i.status IN (\'pending\', \'partial\') AND i.due_date < CURDATE() ORDER BY i.due_date ASC LIMIT 50',
            ],
            [
                'question' => 'งวดผ่อนที่จะครบกำหนดใน 30 วันข้างหน้า',
                'db' => 'mysql',
                'sql' => 'SELECT l.loan_no AS \'เลขที่สัญญา\', l.borrower_name AS \'ผู้ยืม\', i.installment_no AS \'งวดที่\', i.due_date AS \'ครบกำหนด\', i.total_due - i.paid_amount AS \'ยอดที่ต้องชำระ (บาท)\' FROM welfare_loan_installments i INNER JOIN welfare_loans l ON l.id = i.loan_id AND l.status IN (\'borrowed\', \'partial\') WHERE i.status IN (\'pending\', \'partial\') AND i.due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY) ORDER BY i.due_date ASC LIMIT 50',
            ],
            [
                'question' => 'สรุปสัญญายืมเงินแยกตามสถานะ',
                'db' => 'mysql',
                'sql' => 'SELECT l.status AS \'สถานะ\', COUNT(*) AS \'จำนวนสัญญา\', SUM(COALESCE(l.approved_amount, l.requested_amount)) AS \'ยอดเงิน (บาท)\', SUM(l.total_payable - l.returned_amount) AS \'คงค้าง (บาท)\' FROM welfare_loans l GROUP BY l.status ORDER BY COUNT(*) DESC LIMIT 10',
            ],
            [
                'question' => 'ดอกเบี้ยเงินยืมที่รับแล้วในปีงบประมาณนี้ และเงินต้นที่รับคืน',
                'db' => 'mysql',
                'sql' => 'SELECT COALESCE(SUM(t.principal_amount), 0) AS \'เงินต้นที่รับคืน\', COALESCE(SUM(t.interest_part), 0) AS \'ดอกเบี้ยที่รับ\', COALESCE(SUM(t.amount), 0) AS \'รับรวม\' FROM welfare_transactions t INNER JOIN welfare_categories c ON c.id = t.category_id WHERE t.deleted_at IS NULL AND t.tx_type = \'income\' AND c.system_code = \'loan_repayment\' AND t.tx_date >= CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)) - 1, \'-10-01\') AND t.tx_date < CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)), \'-10-01\') LIMIT 10',
            ],
            [
                'question' => 'คำขอเบิกสวัสดิการที่รออนุมัติ',
                'db' => 'mysql',
                'sql' => 'SELECT claim_no AS \'เลขที่ใบเบิก\', requester_name AS \'ผู้ขอเบิก\', requester_department AS \'กลุ่มงาน\', claim_date AS \'วันที่ยื่น\', requested_amount AS \'ยอดที่ขอ\', claim_type AS \'ประเภท\', purpose AS \'เหตุผล\' FROM welfare_claims WHERE status = \'pending\' ORDER BY claim_date ASC LIMIT 50',
            ],
            [
                'question' => 'ยอดเบิกสวัสดิการปีงบประมาณนี้ แยกตามหมวดหมู่ (เฉพาะที่จ่ายแล้ว)',
                'db' => 'mysql',
                'sql' => 'SELECT c.name AS \'หมวดหมู่\', COUNT(*) AS \'จำนวนใบเบิก\', SUM(COALESCE(cl.approved_amount, cl.requested_amount)) AS \'ยอดจ่าย (บาท)\' FROM welfare_claims cl INNER JOIN welfare_categories c ON c.id = cl.category_id WHERE cl.status = \'paid\' AND cl.paid_date >= CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)) - 1, \'-10-01\') AND cl.paid_date < CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)), \'-10-01\') GROUP BY c.id, c.name ORDER BY SUM(COALESCE(cl.approved_amount, cl.requested_amount)) DESC LIMIT 20',
            ],
            [
                'question' => 'เงินเบิกแบบต้องคืนที่ยังไม่ได้รับคืนครบ',
                'db' => 'mysql',
                'sql' => 'SELECT claim_no AS \'เลขที่ใบเบิก\', requester_name AS \'ผู้เบิก\', requester_department AS \'กลุ่มงาน\', paid_date AS \'วันที่จ่าย\', COALESCE(approved_amount, requested_amount) AS \'ยอดที่จ่าย\', COALESCE(returned_amount, 0) AS \'คืนแล้ว\', COALESCE(approved_amount, requested_amount) - COALESCE(returned_amount, 0) AS \'ค้างคืน\' FROM welfare_claims WHERE claim_type = \'refundable\' AND status = \'paid\' AND COALESCE(returned_amount, 0) < COALESCE(approved_amount, requested_amount) ORDER BY paid_date ASC LIMIT 50',
            ],
            [
                'question' => 'ผู้ที่ขอเบิกสวัสดิการบ่อยที่สุดในปีงบประมาณนี้',
                'db' => 'mysql',
                'sql' => 'SELECT requester_name AS \'ผู้ขอเบิก\', requester_department AS \'กลุ่มงาน\', COUNT(*) AS \'จำนวนครั้ง\', SUM(COALESCE(approved_amount, requested_amount)) AS \'ยอดรวม (บาท)\' FROM welfare_claims WHERE status IN (\'approved\', \'paid\') AND claim_date >= CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)) - 1, \'-10-01\') AND claim_date < CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)), \'-10-01\') GROUP BY requester_name, requester_department ORDER BY COUNT(*) DESC LIMIT 20',
            ],
            [
                'question' => 'รายการเดินบัญชีล่าสุด 20 รายการของสมุดบัญชีรับ-จ่าย',
                'db' => 'mysql',
                'sql' => 'SELECT t.tx_date AS \'วันที่\', a.account_name AS \'สมุดบัญชี\', c.name AS \'หมวดหมู่\', t.tx_type AS \'ประเภท\', t.amount AS \'จำนวนเงิน\', t.title AS \'รายการ\', t.ref_no AS \'เลขที่อ้างอิง\' FROM welfare_transactions t INNER JOIN welfare_accounts a ON a.id = t.account_id LEFT JOIN welfare_categories c ON c.id = t.category_id WHERE t.deleted_at IS NULL AND a.account_scope = \'general\' ORDER BY t.tx_date DESC, t.id DESC LIMIT 20',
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
