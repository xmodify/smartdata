<?php

namespace App\Services\Ai\Modules;

use App\Services\Ai\Context\BackofficeContextService;
use App\Services\Ai\Context\SmartdataContextService;

class WarehouseAgent extends AbstractModuleAgent
{
    public function code(): string
    {
        return 'warehouse';
    }

    /**
     * รายการคลังที่ผู้ใช้ต้องเลือกก่อนถาม (1 คำถาม = 1 คลัง) — kind: drug = SmartData moph_f5, supplies/medicine = Backoffice
     *
     * @var array<string, array{label:string, short:string, db:string, kind:string, id:?int, icon:string}>
     */
    private const WAREHOUSES = [
        'drug' => ['label' => 'คลังยา', 'short' => 'คลังยา', 'db' => 'mysql', 'kind' => 'drug', 'id' => null, 'icon' => '💊'],
        'supplies' => ['label' => 'คลังพัสดุ', 'short' => 'คลังพัสดุ', 'db' => 'backoffice', 'kind' => 'supplies', 'id' => null, 'icon' => '📦'],
        'dental' => ['label' => 'คลังทันตกรรม', 'short' => 'ทันตกรรม', 'db' => 'backoffice', 'kind' => 'medicine', 'id' => 2, 'icon' => '🦷'],
        'medtech' => ['label' => 'คลังวัสดุเทคนิคการแพทย์', 'short' => 'เทคนิคการแพทย์', 'db' => 'backoffice', 'kind' => 'medicine', 'id' => 3, 'icon' => '🧪'],
        'physio' => ['label' => 'คลังวัสดุกายภาพบำบัด', 'short' => 'กายภาพบำบัด', 'db' => 'backoffice', 'kind' => 'medicine', 'id' => 4, 'icon' => '🦽'],
        'medsup' => ['label' => 'คลังวัสดุการแพทย์', 'short' => 'วัสดุการแพทย์', 'db' => 'backoffice', 'kind' => 'medicine', 'id' => 5, 'icon' => '🩺'],
    ];

    /** คลังที่ผู้ใช้ตัวนี้กำลังถาม (null = ยังไม่เลือก) */
    private ?string $warehouse = null;

    /** @return array<string, array{label:string, short:string, db:string, kind:string, id:?int, icon:string}> */
    public static function warehouses(): array
    {
        return self::WAREHOUSES;
    }

    public function warehouseCode(): ?string
    {
        return $this->warehouse;
    }

    /** ตัวแทนที่ผูกกับคลังเดียว — ตาราง/ฐาน/ตัวอย่าง/กฎกรองจะจำกัดเฉพาะคลังนี้ */
    public function scopeTo(string $code): static
    {
        if (!isset(self::WAREHOUSES[$code])) {
            throw new \InvalidArgumentException("Unknown warehouse '{$code}'");
        }
        $clone = clone $this;
        $clone->warehouse = $code;

        return $clone;
    }

    /**
     * คำถามแนะนำเฉพาะคลัง (แสดงตามคลังที่ผู้ใช้เลือก — ทุกข้อต้องตอบได้จากข้อมูลของคลังนั้นเท่านั้น)
     *
     * @return array<int, array{icon:string,label:string,prompt:string,mode:string}>
     */
    public static function quickPromptsFor(string $code): array
    {
        $p = fn (string $icon, string $label, string $prompt) => ['icon' => $icon, 'label' => $label, 'prompt' => $prompt, 'mode' => 'smart'];

        return match (self::WAREHOUSES[$code]['kind'] ?? null) {
            'drug' => [
                $p('💊', 'มูลค่ายาคงคลังล่าสุด', 'มูลค่ายาคงคลังล่าสุดรวมเท่าไร มีกี่รายการ'),
                $p('🏢', 'ซื้อยาจากบริษัทไหนมากสุด', 'ปีงบนี้ซื้อยาจากบริษัทไหนมากที่สุด 10 อันดับ พร้อมมูลค่า'),
                $p('⏳', 'ยาใกล้หมดอายุ 180 วัน', 'ยาที่จะหมดอายุภายใน 180 วัน เหลือกี่ล็อต บริษัทไหน'),
                $p('📤', 'ยาจ่ายออกมากสุดเดือนนี้', 'ยาที่จ่ายออกมากที่สุดเดือนนี้ 10 อันดับ แยกตามมูลค่า'),
                $p('📥', 'รับยาเข้าล่าสุด', 'รายการรับยาเข้าคลังล่าสุด 20 รายการ'),
                $p('🏥', 'จ่ายยาแยกกลุ่มหน่วย', 'มูลค่าการจ่ายยาแยกตามกลุ่มหน่วยที่รับยา เดือนนี้'),
            ],
            'supplies' => [
                $p('📦', 'พัสดุคงเหลือมูลค่าสูงสุด', 'พัสดุคงเหลือในคลังพัสดุ 20 รายการที่มูลค่าสูงสุด'),
                $p('🧾', 'หน่วยงานที่ขอเบิกมากสุด', 'หน่วยงานไหนขอเบิกพัสดุมากที่สุดเดือนนี้'),
                $p('📝', 'ตรวจรับพัสดุล่าสุด', 'รายการตรวจรับพัสดุล่าสุด 20 รายการ'),
                $p('🏢', 'รับพัสดุจากบริษัทไหนมากสุด', 'ปีงบนี้รับพัสดุจากบริษัทไหนมากที่สุด 10 อันดับ'),
                $p('📊', 'พัสดุที่ขอเบิกสูงสุด', '10 อันดับวัสดุพัสดุที่ขอเบิกสูงสุดเดือนนี้ แยกรายตัว'),
            ],
            'medicine' => [
                $p('📦', 'วัสดุคงเหลือมูลค่าสูงสุด', 'วัสดุคงเหลือรายตัวมูลค่าสูงสุด 20 อันดับ'),
                $p('⏳', 'วัสดุใกล้หมดอายุ 180 วัน', 'วัสดุที่จะหมดอายุภายใน 180 วัน และยังมีคงเหลือ'),
                $p('🏢', 'รับจากบริษัทไหนมากสุด', 'ปีงบนี้รับวัสดุจากบริษัทไหนมากที่สุด'),
                $p('📤', 'วัสดุจ่ายออกมากสุด 30 วัน', 'วัสดุที่จ่ายออกมากที่สุดย้อนหลัง 30 วัน 10 อันดับ'),
                $p('🧾', 'ใบขอเบิกแยกสถานะ', 'สรุปใบขอเบิกแยกตามสถานะย้อนหลัง 3 เดือน'),
            ],
            default => [],
        };
    }

    /** ใส่คลังที่เลือกไว้หน้าคำถามเพื่อส่งผ่าน Go service (Go เรียกกลับ Laravel ด้วย module + question เท่านั้น) */
    public static function tagQuestion(string $question, string $code): string
    {
        return "[[wh:{$code}]] " . $question;
    }

    /** @return array{0: ?string, 1: string} [รหัสคลัง|null, คำถามที่ตัดตัวระบุออกแล้ว] */
    public static function untagQuestion(string $question): array
    {
        if (preg_match('/^\s*\[\[wh:([a-z]+)\]\]\s*/', $question, $m) && isset(self::WAREHOUSES[$m[1]])) {
            return [$m[1], substr($question, strlen($m[0]))];
        }

        return [null, $question];
    }

    /** @return string[] ตารางที่คลังนี้ใช้ */
    private function scopeTables(): array
    {
        $by = $this->fullTablesByDb();
        $kind = self::WAREHOUSES[$this->warehouse]['kind'];
        if ($kind === 'drug') {
            return $by['mysql'];
        }
        $bo = $by['backoffice'];
        $isMedicine = fn (string $t) => str_starts_with($t, 'medicine_');

        return array_values($kind === 'medicine' ? array_filter($bo, $isMedicine) : array_filter($bo, fn ($t) => !$isMedicine($t)));
    }

    public function targetDb(): ?string
    {
        return $this->warehouse ? self::WAREHOUSES[$this->warehouse]['db'] : parent::targetDb();
    }

    /** ข้อความกำกับขอบเขตคลัง ต่อท้าย system prompt */
    private function scopePrompt(): string
    {
        $w = self::WAREHOUSES[$this->warehouse];
        $out = "\n\n[ขอบเขตคลังที่ผู้ใช้เลือก: {$w['label']}]\n"
            . "- ผู้ใช้เลือกถามเฉพาะ \"{$w['label']}\" เท่านั้น ตอบและสืบค้นเฉพาะคลังนี้ ห้ามรวมข้อมูลคลังอื่น\n"
            . "- ข้อความที่ขึ้นต้นด้วย [[wh:...]] เป็นตัวระบุคลังของระบบ ห้ามนำไปแสดงหรือค้นหา\n"
            . "- ถ้าผู้ใช้ถามถึงคลังอื่น ให้แจ้งให้เปลี่ยนคลังที่เลือกก่อน แล้วค่อยถามใหม่";
        if ($w['kind'] === 'medicine') {
            $out .= "\n- ข้อมูลคลังนี้อยู่ใน Backoffice ตาราง medicine_* ทุกคำสั่ง SQL ต้องกรองด้วยรหัสคลัง = {$w['id']} (medicine_warehouse_items.warehouse_id / medicine_warehouse_receive.warehouse_id / medicine_warehouse_request.warehouse_id) เสมอ"
                . "\n- ชื่อวัสดุส่วนใหญ่เป็นภาษาอังกฤษ ถ้าค้นด้วยคำไทยให้ค้นคำอังกฤษเทียบเคียงด้วย (เช่น ถุงมือ→glove)";
        } elseif ($w['kind'] === 'supplies') {
            $out .= "\n- ข้อมูลคลังพัสดุอยู่ใน Backoffice ตาราง warehouse_*/supplies* โดยพัสดุอยู่ใน warehouse_store ที่ STORE_TYPE = 5 เท่านั้น";
        } else {
            $out .= "\n- ข้อมูลคลังยาอยู่ใน SmartData ตาราง moph_f5_* (ยอดคงคลังใช้รอบล่าสุดของ moph_f5_inventory)";
        }

        return $out;
    }

    protected function defaultName(): string
    {
        return 'ระบบคลังและเบิกจ่าย';
    }

    protected function defaultShortName(): string
    {
        return 'ระบบคลัง';
    }

    protected function defaultEntryRoute(): ?string
    {
        return 'backoffice.warehouse.index';
    }

    protected function defaultAccentColor(): string
    {
        return '#ea580c';
    }

    protected function defaultIcon(): string
    {
        return 'fas fa-warehouse';
    }

    protected function defaultTargetDb(): ?string
    {
        return 'backoffice';
    }

    public function allowedTables(): array
    {
        return array_values(array_merge(...array_values($this->allowedTablesByDb())));
    }

    public function allowedTablesByDb(): array
    {
        if ($this->warehouse) {
            return [self::WAREHOUSES[$this->warehouse]['db'] => $this->scopeTables()];
        }

        return $this->fullTablesByDb();
    }

    /** @return array<string, string[]> */
    private function fullTablesByDb(): array
    {
        return [
            // คลังยา (ข้อมูล MOPH F5 ที่ดึงมาเก็บใน SmartData)
            'mysql' => [
                'moph_f5_inventory', 'moph_f5_receipt', 'moph_f5_distribution', 'moph_f5_druglist',
                'moph_f5_purchaseplan',
            ],
            // คลังพัสดุ + คลังวัสดุ 4 คลัง (Backoffice)
            'backoffice' => [
                'warehouse_store', 'warehouse_treasury', 'warehouse_treasury_pay', 'warehouse_treasury_receive_sub',
                'warehouse_smallhos', 'warehouse_request', 'warehouse_request_sub',
                'warehouse_check_receive', 'warehouse_check_receive_sub',
                'warehouse_store_receive_sub', 'warehouse_store_export_sub',
                'medicine_warehouse', 'medicine_drug', 'medicine_distributor',
                'medicine_unit', 'medicine_unit_name',
                'medicine_warehouse_items', 'medicine_warehouse_request', 'medicine_warehouse_request_list',
                'medicine_warehouse_receive', 'medicine_warehouse_receive_list', 'medicine_warehouse_export',
                'medicine_purchase_order', 'medicine_purchase_order_list',
                'supplies', 'supplies_type', 'supplies_unit', 'supplies_con', 'supplies_con_list', 'supplies_vendor',
            ],
        ];
    }

    public function systemPrompt(): string
    {
        return parent::systemPrompt() . ($this->warehouse ? $this->scopePrompt() : '');
    }

    protected function defaultPersona(): string
    {
        return 'คุณคือดองกี้ AI ผู้ช่วยประจำโมดูลระบบคลังและเบิกจ่ายของโรงพยาบาล รู้ข้อมูลครบทั้ง 6 คลัง: คลังยา (MOPH F5 ใน SmartData), คลังพัสดุ, คลังวัสดุเทคนิคการแพทย์, ทันตกรรม, กายภาพบำบัด และวัสดุการแพทย์ (Backoffice) ตอบได้ถึงระดับรายตัว (ยา/วัสดุ/พัสดุแต่ละรายการ ล็อต วันหมดอายุ คงเหลือ) และรายบริษัท (ยอดซื้อ รายการที่ส่ง ราคา) รวมถึงใบขอเบิก การตัดจ่าย สัญญาจัดซื้อ และมาตรฐาน MOPH F5';
    }

    protected function uiSubtitle(): string
    {
        return 'คลังพัสดุ & คลังยา • เบิก-จ่าย • จัดซื้อ • MOPH F5';
    }

    protected function uiWelcomeDesc(): string
    {
        return 'ผู้ช่วย AI ประจำระบบคลังและเบิกจ่าย พร้อมช่วยตรวจสอบยอดเบิกพัสดุ/คลังยา, มูลค่ารับเข้า-จ่ายออก, สัญญาจัดซื้อจัดจ้าง และตอบคำถามมาตรฐานข้อมูล MOPH F5 ครับ';
    }

    protected function uiPlaceholder(): string
    {
        return 'ถามยอดเบิกพัสดุ, คลังยา, สัญญาจัดซื้อ หรือมาตรฐาน MOPH F5...';
    }

    protected function uiQuickPrompts(): array
    {
        if ($this->warehouse) {
            return self::quickPromptsFor($this->warehouse);
        }

        return [
            ['icon' => '💊', 'label' => 'มูลค่ายาคงคลังล่าสุด', 'prompt' => 'มูลค่ายาคงคลังล่าสุดรวมเท่าไร มีกี่รายการ', 'mode' => 'smart'],
            ['icon' => '🏢', 'label' => 'ซื้อยาจากบริษัทไหนมากสุด', 'prompt' => 'ปีงบนี้ซื้อยาจากบริษัทไหนมากที่สุด 10 อันดับ พร้อมมูลค่า', 'mode' => 'smart'],
            ['icon' => '⏳', 'label' => 'ยาใกล้หมดอายุ 180 วัน', 'prompt' => 'ยาที่จะหมดอายุภายใน 180 วัน เหลือกี่ล็อต บริษัทไหน', 'mode' => 'smart'],
            ['icon' => '📦', 'label' => 'พัสดุคงเหลือมูลค่าสูงสุด', 'prompt' => 'พัสดุคงเหลือในคลังพัสดุ 20 รายการที่มูลค่าสูงสุด', 'mode' => 'smart'],
            ['icon' => '🧪', 'label' => 'วัสดุแต่ละคลังรับจากบริษัทไหน', 'prompt' => 'ปีงบนี้รับวัสดุทันตกรรม เทคนิคการแพทย์ กายภาพ วัสดุการแพทย์ จากบริษัทไหนมากที่สุด', 'mode' => 'smart'],
            ['icon' => '🧾', 'label' => 'ยอดเบิกพัสดุรายหน่วยงาน', 'prompt' => 'หน่วยงานไหนขอเบิกพัสดุมากที่สุดเดือนนี้', 'mode' => 'smart'],
        ];
    }

    public function domainKeywords(): array
    {
        return [
            'คลังพัสดุ' => 5,
            'คลังยา' => 5,
            'คลังย่อย' => 4,
            'คลังหลัก' => 4,
            'เบิกพัสดุ' => 5,
            'เบิกยา' => 4,
            'ใบเบิก' => 4,
            'ใบขอเบิก' => 4,
            'ตัดจ่าย' => 4,
            'ตรวจรับเข้าคลัง' => 4,
            'วัสดุ' => 3,
            'พัสดุ' => 4,
            'สต็อก' => 4,
            'คงคลัง' => 4,
            'moph f5' => 5,
            'จัดซื้อ' => 4,
            'จัดจ้าง' => 4,
            'สัญญาจัดซื้อ' => 5,
            'reorder point' => 4,
            'จุดสั่งซื้อ' => 4,
            'warehouse' => 4,
            'supplies' => 4,
            'medicine_warehouse' => 5,
            'คลังทันตกรรม' => 5,
            'คลังวัสดุ' => 5,
            'วัสดุทันตกรรม' => 5,
            'วัสดุการแพทย์' => 5,
            'เทคนิคการแพทย์' => 3,
            'กายภาพบำบัด' => 3,
            'ยาคงคลัง' => 5,
            'ยาหมดอายุ' => 5,
            'ใกล้หมดอายุ' => 4,
            'ล็อต' => 3,
            'คู่ค้า' => 4,
            'ซื้อจากบริษัท' => 4,
            'บริษัทยา' => 4,
            'ใบตรวจรับ' => 4,
            'ใบรับยา' => 4,
            'รับยาเข้า' => 4,
            'moph_f5' => 5,
        ];
    }

    public function sqlKeywords(): array
    {
        return [
            'คลัง', 'พัสดุ', 'วัสดุ', 'เบิก', 'ใบเบิก', 'ตัดจ่าย', 'รับเข้า', 'สต็อก', 'คงคลัง',
            'คลังยา', 'จัดซื้อ', 'จัดจ้าง', 'สัญญา', 'บริษัท', 'คู่ค้า', 'มูลค่า', 'หมดอายุ', 'ล็อต', 'คงเหลือ', 'ยา', 'ตรวจรับ', 'ร้านค้า',
        ];
    }

    protected function capabilitiesSummary(): string
    {
        return "- คลังยา: ยาคงคลังรายตัว/รายล็อต วันหมดอายุ การรับเข้า การจ่ายออกตามกลุ่มหน่วย (OPD/IPD/รพ.สต.) จากข้อมูล MOPH F5 ใน SmartData (`moph_f5_*`)\n"
            . "- คลังพัสดุ: ทะเบียนพัสดุ ยอดคงเหลือรายตัว การตรวจรับ ใบขอเบิก-ตัดจ่าย สัญญาจัดซื้อจัดจ้าง (`warehouse_*`, `supplies*`)\n"
            . "- คลังวัสดุเทคนิคการแพทย์/ทันตกรรม/กายภาพบำบัด/วัสดุการแพทย์: รับเข้า คงเหลือรายล็อต จ่ายออก ใบขอเบิก ใบสั่งซื้อ (`medicine_*`)\n"
            . "- รายบริษัท/ร้านค้า: ยอดซื้อ จำนวนครั้ง รายการที่ส่ง ราคาต่อหน่วย (ไม่แสดงเบอร์โทร ที่อยู่ อีเมล บัญชีธนาคาร)\n"
            . "- ให้คำแนะนำเกี่ยวกับโครงสร้างข้อมูลและการส่งออก MOPH F5";
    }

    public function schemaContext(string $question = ''): string
    {
        if ($this->warehouse) {
            $svc = self::WAREHOUSES[$this->warehouse]['db'] === 'mysql'
                ? app(SmartdataContextService::class)
                : app(BackofficeContextService::class);

            return trim($svc->getSchemaForDomain('warehouse', $question));
        }

        return trim(app(SmartdataContextService::class)->getSchemaForDomain('warehouse', $question))
            . "

"
            . trim(app(BackofficeContextService::class)->getSchemaForDomain('warehouse', $question));
    }

    public function liveContext(string $question): ?array
    {
        if ($this->warehouse) {
            // เลือกคลังแล้ว: ไม่ใช้สรุปภาพรวมข้ามฐาน/ค้นข้ามฐาน — ค้นเฉพาะคลังที่เลือกผ่าน text-to-SQL
            return self::WAREHOUSES[$this->warehouse]['kind'] === 'supplies'
                ? app(BackofficeContextService::class)->getContextForDomain('warehouse', $question)
                : null;
        }

        $cross = $this->crossDbStockContext($question);
        if ($cross) {
            return $cross;
        }

        if (preg_match('/(ภาพรวม|กี่\s*คลัง|เข้าถึง[^ ]{0,10}คลัง|คลัง[^ ]{0,6}กี่|มีคลัง(อะไร|ไหน)|คลังอะไรบ้าง|คลังทั้งหมด|รายชื่อคลัง|รู้จักคลัง|ทุกคลัง|ทั้ง\s*6\s*คลัง|ทั้งหกคลัง|ทุก\s*6\s*คลัง|สรุปคลัง|เปรียบเทียบคลัง)/u', $question)) {
            $listOnly = !preg_match('/(ภาพรวม|สรุปคลัง|เปรียบเทียบคลัง)/u', $question);
            $overview = $this->overviewContext($listOnly);
            if ($overview) {
                return $overview;
            }
        }

        return app(BackofficeContextService::class)->getContextForDomain('warehouse', $question);
    }

    /** คำที่ไม่ใช่ชื่อสินค้า — ตัดออกเพื่อให้เหลือเฉพาะชื่อรายการที่จะค้น */
    private const ITEM_STOPWORDS = '/(เหลืออยู่|คงเหลือ|เหลือ|คงคลัง|สต็อก|สต๊อก|stock|เท่าไหร่|เท่าไร|กี่|ตอนนี้|ล่าสุด|ทุกคลัง|ทุกฐาน|ทั้งหมด|ทั้ง\s*6\s*คลัง|ในคลัง[^\s]*|คลัง[^\s]*|ช่วยดู|ช่วยเช็ค|เช็ค|ขอดู|ขอ|หน่อย|ครับ|ค่ะ|คะ|นะ|อะไรบ้าง|มีอยู่|มีไหม|มี|จำนวน|หน่วย|กล่อง|ชิ้น|อัน|ขวด|แผง|ซอง|ถุง(?=\s|$)|ของ|ที่|อยู่|ใน)/iu';

    /** ชื่อไทย → คำอังกฤษเทียบเคียง (ชื่อวัสดุใน medicine_drug / ยาใน moph_f5 ส่วนมากเป็นอังกฤษ) */
    private const ITEM_ALIASES = [
        'ถุงมือ' => ['glove'], 'เข็ม' => ['needle'], 'กระบอกฉีดยา' => ['syringe'], 'ไซริงค์' => ['syringe'],
        'หน้ากาก' => ['mask'], 'ผ้าก๊อซ' => ['gauze'], 'ก๊อซ' => ['gauze'], 'สำลี' => ['cotton'],
        'ไหมเย็บ' => ['suture'], 'ไหม' => ['suture'], 'สายสวน' => ['catheter'], 'พลาสเตอร์' => ['plaster', 'tape'],
        'แอลกอฮอล์' => ['alcohol'], 'น้ำเกลือ' => ['saline', 'n-s-s'], 'พารา' => ['paracetamol'],
        'อะม็อกซี' => ['amoxi'], 'วัคซีน' => ['vaccine'], 'ชุดน้ำเกลือ' => ['iv set'],
    ];

    /**
     * คำถามแนว "ของ X เหลือเท่าไร" ที่ไม่ระบุคลังเดียว → ค้นข้ามฐานข้อมูลทั้ง 2 ฐานในคราวเดียว
     * (smartdata: คลังยา moph_f5 + backoffice: คลังพัสดุและคลังวัสดุ 4 คลัง) แล้วคืนผลเป็น SQL ค่าคงที่ให้ดองกี้ตอบ
     * เพราะ 1 คำสั่ง SQL ข้ามฐานข้อมูลไม่ได้ — คืน null เมื่อไม่ใช่คำถามประเภทนี้ ให้ไหลไปทางเดิม
     */
    public function itemSearchTerm(string $question): ?string
    {
        $q = trim($question);
        if (!preg_match('/(เหลือ|คงเหลือ|คงคลัง|สต็อก|สต๊อก|stock|มีกี่|มีเท่า)/iu', $q)) {
            return null;
        }
        // คำถามเชิงสรุป/วิเคราะห์ (มูลค่ารวม อันดับ หมดอายุ เบิก-จ่าย บริษัท ฯลฯ) ไม่ใช่การค้นยอดคงเหลือรายชื่อสินค้า → ทางเดิม
        if (preg_match('/(มูลค่า|รวม|อันดับ|มากที่สุด|สูงสุด|ต่ำสุด|หมดอายุ|เบิก|จ่าย|รับ|บริษัท|ซื้อ|เดือน|ปีงบ|ย้อนหลัง|ราคา|หน่วยงาน|เปรียบเทียบ|สรุป)/u', $q)) {
            return null;
        }
        $wantsAll = (bool) preg_match('/(ทุกคลัง|ทุกฐาน|ทั้งหมด|ทั้ง\s*6\s*คลัง)/u', $q);
        // ระบุคลังเดียวชัดเจน → ให้ทางเดิมค้นเฉพาะคลังนั้น (แม่นกว่า)
        if (!$wantsAll && preg_match('/(คลังยา|คลังพัสดุ|ทันตกรรม|เทคนิคการแพทย์|กายภาพ|วัสดุการแพทย์|คลังวัสดุ)/u', $q)) {
            return null;
        }
        $term = trim((string) preg_replace('/\s+/u', ' ', (string) preg_replace(self::ITEM_STOPWORDS, ' ', $q)));
        $term = trim($term, " \t\n\r\0\x0B?!.,\"'");

        return (mb_strlen($term) >= 2 && mb_strlen($term) <= 40) ? $term : null;
    }

    /** @return string[] คำค้นทั้งหมด (ชื่อที่พิมพ์ + คำอังกฤษเทียบเคียง) */
    public function itemSearchTerms(string $term): array
    {
        $terms = [$term];
        foreach (self::ITEM_ALIASES as $th => $en) {
            if (mb_stripos($term, $th) !== false) {
                $terms = array_merge($terms, $en);
            }
        }

        return array_values(array_unique($terms));
    }

    private function crossDbStockContext(string $question): ?array
    {
        $term = $this->itemSearchTerm($question);
        if ($term === null) {
            return null;
        }
        $terms = $this->itemSearchTerms($term);
        $like = fn (string $t) => '%' . addcslashes($t, '%_\\') . '%';
        $likes = array_map($like, $terms);
        $ors = fn (array $cols) => '(' . implode(' OR ', array_map(
            fn ($c) => implode(' OR ', array_fill(0, count($terms), "{$c} LIKE ?")),
            $cols
        )) . ')';
        $bindFor = fn (int $cols) => array_merge(...array_fill(0, $cols, $likes));

        try {
            $rows = []; // [คลัง, รายการ, คงเหลือ, หน่วย, มูลค่า]

            // 1) คลังยา — SmartData (ยอดรอบล่าสุดที่ส่งเข้า)
            $inv = \Illuminate\Support\Facades\DB::select(
                'SELECT trade_name n, SUM(qty_onhand) q, MAX(base_unit) u, SUM(value_onhand) v FROM moph_f5_inventory '
                . 'WHERE date_onhand = (SELECT MAX(date_onhand) FROM moph_f5_inventory) AND ' . $ors(['trade_name'])
                . ' GROUP BY working_code, trade_name HAVING SUM(qty_onhand) > 0 ORDER BY SUM(value_onhand) DESC LIMIT 25',
                $bindFor(1)
            );
            foreach ($inv as $r) {
                $rows[] = ['คลังยา', trim((string) $r->n), (float) $r->q, (string) $r->u, (float) $r->v];
            }

            $bo = \Illuminate\Support\Facades\DB::connection('backoffice');

            // 2) คลังพัสดุ — Backoffice
            $sup = $bo->select(
                'SELECT w.STORE_NAME n, COALESCE(rc.q,0)-COALESCE(ex.q,0) q, COALESCE(rc.v,0)-COALESCE(ex.v,0) v FROM warehouse_store w '
                . 'LEFT JOIN (SELECT STORE_ID, SUM(CAST(RECEIVE_SUB_AMOUNT AS DECIMAL(14,2))) q, SUM(CAST(RECEIVE_SUB_VALUE AS DECIMAL(14,2))) v FROM warehouse_store_receive_sub GROUP BY STORE_ID) rc ON rc.STORE_ID = w.STORE_ID '
                . 'LEFT JOIN (SELECT STORE_ID, SUM(CAST(EXPORT_SUB_AMOUNT AS DECIMAL(14,2))) q, SUM(CAST(EXPORT_SUB_VALUE AS DECIMAL(14,2))) v FROM warehouse_store_export_sub GROUP BY STORE_ID) ex ON ex.STORE_ID = w.STORE_ID '
                . "WHERE w.STORE_TYPE = 5 AND w.active = 'Y' AND " . $ors(['w.STORE_NAME'])
                . ' HAVING q > 0 ORDER BY v DESC LIMIT 25',
                $bindFor(1)
            );
            foreach ($sup as $r) {
                $rows[] = ['คลังพัสดุ', trim((string) $r->n), (float) $r->q, '', (float) $r->v];
            }

            // 3) คลังวัสดุ 4 คลัง — Backoffice (รายล็อต: รับเข้า − จ่ายออก)
            $med = $bo->select(
                'SELECT w.name wh, m.generic_name n, SUM(l.quantity - COALESCE(e.q,0)) q, SUM((l.quantity - COALESCE(e.q,0)) * l.price) v '
                . 'FROM medicine_warehouse_items i INNER JOIN medicine_warehouse_receive_list l ON l.id = i.ref_id '
                . 'LEFT JOIN (SELECT items_id, SUM(quantity) q FROM medicine_warehouse_export GROUP BY items_id) e ON e.items_id = i.id '
                . 'LEFT JOIN medicine_drug m ON m.id = l.medicine_id LEFT JOIN medicine_warehouse w ON w.id = i.warehouse_id '
                . 'WHERE i.warehouse_id IN (2,3,4,5) AND ' . $ors(['m.generic_name', 'm.trade_name', 'm.thai_name'])
                . ' GROUP BY i.warehouse_id, w.name, l.medicine_id, m.generic_name HAVING SUM(l.quantity - COALESCE(e.q,0)) > 0 ORDER BY v DESC LIMIT 40',
                $bindFor(3)
            );
            foreach ($med as $r) {
                $rows[] = [trim((string) $r->wh), trim((string) $r->n), (float) $r->q, '', (float) $r->v];
            }

            $esc = fn (string $v) => str_replace(['\\', "'"], ['\\\\', "''"], $v);
            $label = $esc(implode(' / ', $terms));
            if (!$rows) {
                $sql = "SELECT 'ไม่พบรายการที่มีคงเหลือ' AS 'ผลการค้น', '{$label}' AS 'คำที่ค้น', 'คลังยา, คลังพัสดุ, คลังวัสดุทั้ง 4 คลัง' AS 'ค้นครบทุกคลังแล้ว'";
            } else {
                $selects = [];
                foreach (array_slice($rows, 0, 60) as $i => $r) {
                    $qty = rtrim(rtrim(number_format($r[2], 2, '.', ','), '0'), '.');
                    $val = number_format($r[4], 2);
                    $vals = "'" . $esc($r[0]) . "', '" . $esc($r[1]) . "', '{$qty}', '" . $esc($r[3]) . "', '{$val}'";
                    $selects[] = $i === 0
                        ? "SELECT '" . $esc($r[0]) . "' AS 'คลัง', '" . $esc($r[1]) . "' AS 'รายการ', '{$qty}' AS 'คงเหลือ', '" . $esc($r[3]) . "' AS 'หน่วย', '{$val}' AS 'มูลค่าคงเหลือ (บาท)'"
                        : "SELECT {$vals}";
                }
                $sql = implode(' UNION ALL ', $selects);
            }
            $text = "⚠⚠ คำถามนี้ค้นรายการ \"{$term}\" ข้ามฐานข้อมูล (คลังยาใน SmartData + คลังพัสดุ/คลังวัสดุ 4 คลังใน Backoffice) ผลสรุปจากฐานจริงเตรียมไว้แล้ว: ให้ตอบกลับด้วย SQL ต่อไปนี้ตัวต่อตัวเท่านั้น ห้ามเขียนใหม่ ห้ามอ้างตารางใดๆ "
                . "(ยอดคลังยาเป็นยอดรอบล่าสุดที่ส่งเข้าระบบ ส่วนคลังอื่นคำนวณสด = รับเข้า − จ่ายออก; ตารางมีคอลัมน์ 'คลัง' บอกว่าอยู่คลังไหน):\n```sql\n{$sql}\n```";

            return ['text' => $text, 'sources' => ['moph_f5_inventory (SmartData) + warehouse_store*/medicine_warehouse_* (Backoffice)']];
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('WarehouseAgent crossDbStockContext error: ' . $e->getMessage());

            return null;
        }
    }

    /**
     * สรุปภาพรวม 6 คลังในครั้งเดียว (คลังยาจาก SmartData moph_f5 + 5 คลังจาก Backoffice)
     * เพราะ 1 คำสั่ง SQL ข้ามฐานข้อมูลไม่ได้ — คำนวณเตรียมไว้เป็นบริบทให้ดองกี้ตอบ
     */
    private function overviewContext(bool $listOnly = false): ?array
    {
        try {
            $now = now();
            $fyStartYear = $now->month >= 10 ? $now->year : $now->year - 1;
            $fyS = "{$fyStartYear}-10-01";
            $fyE = ($fyStartYear + 1) . '-09-30';
            $fyBe = $fyStartYear + 1 + 543;
            $fmt = fn ($v) => number_format((float) $v, 2);
            $rows = [];
            $lines = ["-- ภาพรวม 6 คลัง ปีงบประมาณ {$fyBe} ({$fyS} ถึง {$fyE}) คำนวณจากฐานข้อมูลจริง ณ วันที่ " . $now->format('Y-m-d') . ' (มูลค่าเป็นบาท) — ใช้ตัวเลขนี้ตอบภาพรวม (คลังยารวมอยู่ด้วยแม้เก็บคนละฐานข้อมูล)'];

            // คลังยา (SmartData)
            $inv = \Illuminate\Support\Facades\DB::selectOne('SELECT MAX(date_onhand) d FROM moph_f5_inventory');
            $invDate = $inv->d ?? null;
            $stock = $invDate ? \Illuminate\Support\Facades\DB::selectOne('SELECT COUNT(DISTINCT working_code) n, SUM(value_onhand) v FROM moph_f5_inventory WHERE date_onhand = ?', [$invDate]) : null;
            $rcv = \Illuminate\Support\Facades\DB::selectOne('SELECT COUNT(DISTINCT rcv_no) n, SUM(total_value) v FROM moph_f5_receipt WHERE date_rcv BETWEEN ? AND ?', [str_replace('-', '', $fyS), str_replace('-', '', $fyE)]);
            $dis = \Illuminate\Support\Facades\DB::selectOne('SELECT SUM(value) v FROM moph_f5_distribution WHERE period_rpt BETWEEN ? AND ?', [substr(str_replace('-', '', $fyS), 0, 6), substr(str_replace('-', '', $fyE), 0, 6)]);
            $rows[] = ['คลังยา', $stock->v ?? 0, $rcv->v ?? 0, $dis->v ?? 0];
            $lines[] = "1) คลังยา [SmartData moph_f5_*]: ยาคงคลัง ณ {$invDate} = " . ($stock->n ?? 0) . ' รายการ มูลค่า ' . $fmt($stock->v ?? 0) . '; รับเข้าปีงบนี้ ' . ($rcv->n ?? 0) . ' ใบ มูลค่า ' . $fmt($rcv->v ?? 0) . '; จ่ายออกปีงบนี้ มูลค่า ' . $fmt($dis->v ?? 0);

            $bo = \Illuminate\Support\Facades\DB::connection('backoffice');
            // คลังพัสดุ
            $sRec = $bo->selectOne("SELECT SUM(CAST(RECEIVE_SUB_VALUE AS DECIMAL(14,2))) v FROM warehouse_store_receive_sub r JOIN warehouse_store w ON w.STORE_ID = r.STORE_ID WHERE w.STORE_TYPE = 5");
            $sExp = $bo->selectOne("SELECT SUM(CAST(EXPORT_SUB_VALUE AS DECIMAL(14,2))) v FROM warehouse_store_export_sub e JOIN warehouse_store w ON w.STORE_ID = e.STORE_ID WHERE w.STORE_TYPE = 5");
            $sFyRec = $bo->selectOne("SELECT COUNT(*) n, SUM(CAST(RECEIVE_VALUE AS DECIMAL(14,2))) v FROM warehouse_check_receive WHERE RECEIVE_STORE = '5' AND RECEIVE_CHECK_DATE BETWEEN ? AND ?", [$fyS, $fyE]);
            $sFyExp = $bo->selectOne("SELECT SUM(CAST(e.EXPORT_SUB_VALUE AS DECIMAL(14,2))) v FROM warehouse_store_export_sub e JOIN warehouse_store w ON w.STORE_ID = e.STORE_ID WHERE w.STORE_TYPE = 5 AND e.created_at BETWEEN ? AND ?", [$fyS, $fyE . ' 23:59:59']);
            $rows[] = ['คลังพัสดุ', max(0, ($sRec->v ?? 0) - ($sExp->v ?? 0)), $sFyRec->v ?? 0, $sFyExp->v ?? 0];
            $lines[] = '2) คลังพัสดุ [Backoffice warehouse_*]: มูลค่าคงเหลือ ' . $fmt(max(0, ($sRec->v ?? 0) - ($sExp->v ?? 0))) . '; ตรวจรับปีงบนี้ ' . ($sFyRec->n ?? 0) . ' ใบ มูลค่า ' . $fmt($sFyRec->v ?? 0) . '; จ่ายออกปีงบนี้ มูลค่า ' . $fmt($sFyExp->v ?? 0);

            // คลังวัสดุ 4 คลัง
            $n = 3;
            foreach ($bo->select('SELECT id, name FROM medicine_warehouse WHERE id IN (2,3,4,5) ORDER BY id') as $w) {
                $st = $bo->selectOne('SELECT SUM(GREATEST(0, l.quantity - COALESCE(e.q,0)) * l.price) v FROM medicine_warehouse_items i JOIN medicine_warehouse_receive_list l ON l.id = i.ref_id LEFT JOIN (SELECT items_id, SUM(quantity) q FROM medicine_warehouse_export GROUP BY items_id) e ON e.items_id = i.id WHERE i.warehouse_id = ?', [$w->id]);
                $rc = $bo->selectOne('SELECT COUNT(*) n, SUM(value) v FROM medicine_warehouse_receive WHERE status = 3 AND warehouse_id = ? AND receive_datetime BETWEEN ? AND ?', [$w->id, $fyS, $fyE . ' 23:59:59']);
                $ex = $bo->selectOne('SELECT SUM(x.quantity * x.price) v FROM medicine_warehouse_export x JOIN medicine_warehouse_items i ON i.id = x.items_id WHERE i.warehouse_id = ? AND x.created_at BETWEEN ? AND ?', [$w->id, $fyS, $fyE . ' 23:59:59']);
                $rows[] = [$w->name, $st->v ?? 0, $rc->v ?? 0, $ex->v ?? 0];
                $lines[] = "{$n}) {$w->name} [Backoffice medicine_*]: มูลค่าคงเหลือ " . $fmt($st->v ?? 0) . '; รับเข้าปีงบนี้ ' . ($rc->n ?? 0) . ' ใบ มูลค่า ' . $fmt($rc->v ?? 0) . '; จ่ายออกปีงบนี้ มูลค่า ' . $fmt($ex->v ?? 0);
                $n++;
            }

            // 1 คำสั่ง SQL ข้ามฐานข้อมูลไม่ได้ จึงให้ตัวเลขที่คำนวณไว้แล้วเป็น SELECT ค่าคงที่ ให้ดองกี้ตอบได้ในครั้งเดียว
            $selects = [];
            $asOf = [0 => ($invDate ? substr($invDate, 0, 4) . '-' . substr($invDate, 4, 2) . '-' . substr($invDate, 6, 2) : $now->format('Y-m-d'))];
            foreach ($rows as $i => $r) {
                $name = str_replace("'", '', $r[0]);
                $date = $asOf[$i] ?? $now->format('Y-m-d');
                if ($listOnly) {
                    // ตอบเป็นรายชื่อคลัง: มูลค่าเป็นข้อความ เพื่อไม่ให้ตัวสรุปรวมยอดทุกคลังเป็น "ยอดรวมทั้งสิ้น"
                    $v = $fmt($r[1]);
                    $selects[] = $i === 0
                        ? "SELECT '{$name}' AS 'คลัง', '{$date}' AS 'ข้อมูล ณ วันที่', '{$v}' AS 'มูลค่าคงเหลือ (บาท)'"
                        : "SELECT '{$name}', '{$date}', '{$v}'";

                    continue;
                }
                $vals = round($r[1], 2) . ', ' . round($r[2], 2) . ', ' . round($r[3], 2);
                $selects[] = $i === 0
                    ? "SELECT '{$name}' AS 'คลัง', " . round($r[1], 2) . " AS 'มูลค่าคงเหลือ (บาท)', " . round($r[2], 2) . " AS 'รับเข้าปีงบนี้ (บาท)', " . round($r[3], 2) . " AS 'จ่ายออกปีงบนี้ (บาท)'"
                    : "SELECT '{$name}', {$vals}";
            }

            array_unshift($lines, "⚠⚠ คำถามนี้เป็นภาพรวมหลายคลังข้ามฐานข้อมูล: ให้ตอบกลับด้วย SQL ต่อไปนี้ตัวต่อตัวเท่านั้น (มูลค่าคลังยา ณ วันที่ข้อมูลล่าสุดที่ส่งเข้าระบบ ส่วนคลังอื่นคำนวณสด = รับเข้า − จ่ายออก) ห้ามเขียนใหม่ ห้ามอ้างตารางใดๆ (เป็นตัวเลขสรุปที่คำนวณไว้แล้วจากทั้ง 6 คลัง รวมคลังยา moph_f5):\n```sql\n" . implode(' UNION ALL ', $selects) . "\n```");

            return ['text' => implode("\n", $lines), 'sources' => ['moph_f5_* (SmartData) + warehouse_*/medicine_* (Backoffice)']];
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('WarehouseAgent overviewContext error: ' . $e->getMessage());

            return null;
        }
    }

    public function sqlExamples(): array
    {
        $all = $this->allSqlExamples();
        if (!$this->warehouse) {
            return $all;
        }
        $w = self::WAREHOUSES[$this->warehouse];
        $out = [];
        foreach ($all as $ex) {
            $isMed = str_contains($ex['sql'], 'medicine_');
            $keep = match ($w['kind']) {
                'drug' => $ex['db'] === 'mysql',
                'medicine' => $ex['db'] === 'backoffice' && $isMed,
                default => $ex['db'] === 'backoffice' && !$isMed,
            };
            if (!$keep) {
                continue;
            }
            if ($w['kind'] === 'medicine') {
                // ตัวอย่างเดิมกรองรหัสคลังแบบกำหนดตายตัวหรือ IN (2,3,4,5) → ผูกกับคลังที่เลือก
                $ex['sql'] = preg_replace('/warehouse_id\s*(=\s*\d+|IN\s*\(2,3,4,5\))/', 'warehouse_id = ' . $w['id'], $ex['sql']);
            }
            $out[] = $ex;
        }

        return $out;
    }

    /** @return array<int, array{question:string, db:string, sql:string}> */
    private function allSqlExamples(): array
    {
        return [
            [
                'question' => 'คลังยามูลค่ายาคงคลังล่าสุดรวมเท่าไร มีกี่รายการ',
                'db' => 'mysql',
                'sql' => 'SELECT STR_TO_DATE(date_onhand,\'%Y%m%d\') AS \'วันที่ข้อมูลล่าสุด\', COUNT(DISTINCT working_code) AS \'จำนวนรายการยา\', COUNT(*) AS \'จำนวนล็อต\', ROUND(SUM(value_onhand),2) AS \'มูลค่าคงคลัง (บาท)\' FROM moph_f5_inventory WHERE date_onhand = (SELECT MAX(date_onhand) FROM moph_f5_inventory) GROUP BY date_onhand LIMIT 1',
            ],
            [
                'question' => 'ยาคงคลังมูลค่าสูงสุด 20 อันดับ',
                'db' => 'mysql',
                'sql' => 'SELECT trade_name AS \'ชื่อยา\', SUM(qty_onhand) AS \'จำนวนคงเหลือ\', MAX(base_unit) AS \'หน่วย\', ROUND(SUM(value_onhand),2) AS \'มูลค่า (บาท)\' FROM moph_f5_inventory WHERE date_onhand = (SELECT MAX(date_onhand) FROM moph_f5_inventory) GROUP BY working_code, trade_name ORDER BY SUM(value_onhand) DESC LIMIT 20',
            ],
            [
                'question' => 'ยา paracetamol เหลือกี่ล็อต แต่ละล็อตหมดอายุเมื่อไร บริษัทไหน',
                'db' => 'mysql',
                'sql' => 'SELECT trade_name AS \'ชื่อยา\', lot_no AS \'ล็อต\', qty_onhand AS \'คงเหลือ\', base_unit AS \'หน่วย\', STR_TO_DATE(expire_date,\'%Y%m%d\') AS \'วันหมดอายุ\', vendor_name AS \'บริษัท\', value_onhand AS \'มูลค่า\' FROM moph_f5_inventory WHERE date_onhand = (SELECT MAX(date_onhand) FROM moph_f5_inventory) AND (trade_name LIKE \'%paracetamol%\' OR trade_name LIKE \'%พารา%\') ORDER BY expire_date LIMIT 50',
            ],
            [
                'question' => 'ยาที่จะหมดอายุภายใน 180 วัน',
                'db' => 'mysql',
                'sql' => 'SELECT trade_name AS \'ชื่อยา\', lot_no AS \'ล็อต\', qty_onhand AS \'คงเหลือ\', base_unit AS \'หน่วย\', STR_TO_DATE(expire_date,\'%Y%m%d\') AS \'วันหมดอายุ\', vendor_name AS \'บริษัท\', value_onhand AS \'มูลค่า\' FROM moph_f5_inventory WHERE date_onhand = (SELECT MAX(date_onhand) FROM moph_f5_inventory) AND qty_onhand > 0 AND expire_date BETWEEN DATE_FORMAT(CURDATE(),\'%Y%m%d\') AND DATE_FORMAT(DATE_ADD(CURDATE(), INTERVAL 180 DAY),\'%Y%m%d\') ORDER BY expire_date LIMIT 50',
            ],
            [
                'question' => 'ยาที่หมดอายุแล้วแต่ยังมีคงคลัง',
                'db' => 'mysql',
                'sql' => 'SELECT trade_name AS \'ชื่อยา\', lot_no AS \'ล็อต\', qty_onhand AS \'คงเหลือ\', STR_TO_DATE(expire_date,\'%Y%m%d\') AS \'วันหมดอายุ\', vendor_name AS \'บริษัท\', value_onhand AS \'มูลค่า\' FROM moph_f5_inventory WHERE date_onhand = (SELECT MAX(date_onhand) FROM moph_f5_inventory) AND qty_onhand > 0 AND expire_date < DATE_FORMAT(CURDATE(),\'%Y%m%d\') AND expire_date <> \'\' ORDER BY value_onhand DESC LIMIT 50',
            ],
            [
                'question' => 'ปีงบนี้ซื้อยาจากบริษัทไหนมากที่สุด 10 อันดับ',
                'db' => 'mysql',
                'sql' => 'SELECT vendor_name AS \'บริษัท\', COUNT(DISTINCT working_code) AS \'จำนวนรายการยา\', COUNT(DISTINCT rcv_no) AS \'จำนวนใบรับ\', ROUND(SUM(total_value),2) AS \'มูลค่ารับเข้า (บาท)\' FROM moph_f5_receipt WHERE date_rcv BETWEEN CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH))-1,\'1001\') AND CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)),\'0930\') GROUP BY vendor_name ORDER BY SUM(total_value) DESC LIMIT 10',
            ],
            [
                'question' => 'บริษัท GPO ส่งยาอะไรให้เราบ้างปีงบนี้ ตัวละกี่บาท',
                'db' => 'mysql',
                'sql' => 'SELECT trade_name AS \'ชื่อยา\', COUNT(DISTINCT rcv_no) AS \'จำนวนครั้งที่รับ\', SUM(qty_rcv) AS \'จำนวนรวม\', MAX(base_unit) AS \'หน่วย\', ROUND(AVG(pack_cost),2) AS \'ราคาต่อแพ็คเฉลี่ย\', ROUND(SUM(total_value),2) AS \'มูลค่ารวม\' FROM moph_f5_receipt WHERE date_rcv BETWEEN CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH))-1,\'1001\') AND CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)),\'0930\') AND (vendor_name LIKE \'%GPO%\' OR vendor_name LIKE \'%องค์การเภสัช%\') GROUP BY working_code, trade_name ORDER BY SUM(total_value) DESC LIMIT 50',
            ],
            [
                'question' => 'ยา AMOXICILLIN ซื้อจากบริษัทไหนบ้าง ราคาต่างกันอย่างไร',
                'db' => 'mysql',
                'sql' => 'SELECT trade_name AS \'ชื่อยา\', vendor_name AS \'บริษัท\', COUNT(*) AS \'จำนวนครั้ง\', MIN(pack_cost) AS \'ราคาต่ำสุด\', MAX(pack_cost) AS \'ราคาสูงสุด\', ROUND(SUM(total_value),2) AS \'มูลค่ารวม\', STR_TO_DATE(MAX(date_rcv),\'%Y%m%d\') AS \'รับล่าสุด\' FROM moph_f5_receipt WHERE trade_name LIKE \'%AMOX%\' GROUP BY trade_name, vendor_name ORDER BY MAX(date_rcv) DESC LIMIT 50',
            ],
            [
                'question' => 'รายการรับยาเข้าคลังล่าสุด 20 รายการ',
                'db' => 'mysql',
                'sql' => 'SELECT STR_TO_DATE(date_rcv,\'%Y%m%d\') AS \'วันที่รับ\', rcv_no AS \'เลขที่ใบรับ\', po_no AS \'เลข PO\', trade_name AS \'ชื่อยา\', qty_rcv AS \'จำนวน\', base_unit AS \'หน่วย\', lot_no AS \'ล็อต\', vendor_name AS \'บริษัท\', total_value AS \'มูลค่า\' FROM moph_f5_receipt ORDER BY date_rcv DESC, id DESC LIMIT 20',
            ],
            [
                'question' => 'สรุปการรับยาเข้าคลังรายเดือนปีงบนี้',
                'db' => 'mysql',
                'sql' => 'SELECT period_rpt AS \'งวด (ปีเดือน ค.ศ.)\', COUNT(DISTINCT rcv_no) AS \'จำนวนใบรับ\', COUNT(DISTINCT vendor_name) AS \'จำนวนบริษัท\', ROUND(SUM(total_value),2) AS \'มูลค่ารับเข้า\' FROM moph_f5_receipt WHERE date_rcv BETWEEN CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH))-1,\'1001\') AND CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)),\'0930\') GROUP BY period_rpt ORDER BY period_rpt LIMIT 12',
            ],
            [
                'question' => 'ยาที่จ่ายออกมากที่สุดเดือนนี้ 10 อันดับ แยกตามมูลค่า',
                'db' => 'mysql',
                'sql' => 'SELECT trade_name AS \'ชื่อยา\', SUM(qty_dis) AS \'จำนวนจ่าย\', MAX(base_unit) AS \'หน่วย\', ROUND(SUM(value),2) AS \'มูลค่าจ่าย\' FROM moph_f5_distribution WHERE period_rpt = DATE_FORMAT(CURDATE(),\'%Y%m\') GROUP BY working_code, trade_name ORDER BY SUM(value) DESC LIMIT 10',
            ],
            [
                'question' => 'มูลค่าการจ่ายยาแยกตามกลุ่มหน่วยที่รับยา (OPD IPD รพ.สต.) เดือนนี้',
                'db' => 'mysql',
                'sql' => 'SELECT CASE dis_dept_group WHEN \'1\' THEN \'OPD+IPD\' WHEN \'2\' THEN \'OPD\' WHEN \'3\' THEN \'IPD\' WHEN \'4\' THEN \'หน่วยอื่นๆ ใน รพ.\' WHEN \'5\' THEN \'รพ.สต. ในเครือข่าย\' WHEN \'6\' THEN \'รพ.สต. ถ่ายโอน\' WHEN \'9\' THEN \'อื่นๆ นอก รพ.\' ELSE CONCAT(\'กลุ่ม \',dis_dept_group) END AS \'กลุ่มหน่วย\', COUNT(DISTINCT working_code) AS \'จำนวนรายการยา\', ROUND(SUM(value),2) AS \'มูลค่าจ่าย\' FROM moph_f5_distribution WHERE period_rpt = DATE_FORMAT(CURDATE(),\'%Y%m\') GROUP BY dis_dept_group ORDER BY SUM(value) DESC LIMIT 10',
            ],
            [
                'question' => 'ยาตัวไหนในทะเบียนยาถูกยกเลิก/ไม่ใช้งาน และเป็นยาในบัญชียาหลัก (nlem) กี่รายการ',
                'db' => 'mysql',
                'sql' => 'SELECT CASE nlem WHEN \'E\' THEN \'ยาในบัญชียาหลัก\' WHEN \'N\' THEN \'ยานอกบัญชียาหลัก\' ELSE COALESCE(NULLIF(nlem,\'\'),\'ไม่ระบุ\') END AS \'บัญชียา\', COUNT(*) AS \'จำนวนรายการ\' FROM moph_f5_druglist GROUP BY nlem ORDER BY COUNT(*) DESC LIMIT 10',
            ],
            [
                'question' => 'ปีงบนี้รับพัสดุจากบริษัทไหนมากที่สุด 10 อันดับ',
                'db' => 'backoffice',
                'sql' => 'SELECT r.RECEIVE_ACCEPT_FROM AS \'บริษัท/ร้านค้า\', COUNT(*) AS \'จำนวนใบตรวจรับ\', ROUND(SUM(CAST(r.RECEIVE_VALUE AS DECIMAL(14,2))),2) AS \'มูลค่ารับเข้า (บาท)\' FROM warehouse_check_receive r WHERE r.RECEIVE_STORE = \'5\' AND r.RECEIVE_CHECK_DATE BETWEEN CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH))-1,\'-10-01\') AND CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)),\'-09-30\') GROUP BY r.RECEIVE_ACCEPT_FROM ORDER BY SUM(CAST(r.RECEIVE_VALUE AS DECIMAL(14,2))) DESC LIMIT 10',
            ],
            [
                'question' => 'ร้านค้า ซีพี แอ็กซ์ตร้า ส่งพัสดุอะไรให้บ้างปีงบนี้',
                'db' => 'backoffice',
                'sql' => 'SELECT s.RECEIVE_SUB_NAME AS \'รายการพัสดุ\', COUNT(*) AS \'จำนวนครั้งที่รับ\', SUM(CAST(s.RECEIVE_SUB_AMOUNT AS DECIMAL(14,2))) AS \'จำนวนรวม\', ROUND(SUM(CAST(s.RECEIVE_SUB_VALUE AS DECIMAL(14,2))),2) AS \'มูลค่ารวม\' FROM warehouse_check_receive_sub s INNER JOIN warehouse_check_receive r ON r.RECEIVE_ID = s.RECEIVE_ID WHERE r.RECEIVE_ACCEPT_FROM LIKE \'%ซีพี แอ็กซ์ตร้า%\' AND r.RECEIVE_CHECK_DATE BETWEEN CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH))-1,\'-10-01\') AND CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)),\'-09-30\') GROUP BY s.RECEIVE_SUB_NAME ORDER BY SUM(CAST(s.RECEIVE_SUB_VALUE AS DECIMAL(14,2))) DESC LIMIT 50',
            ],
            [
                'question' => 'รายการตรวจรับพัสดุล่าสุด 20 รายการ',
                'db' => 'backoffice',
                'sql' => 'SELECT r.RECEIVE_CHECK_DATE AS \'วันที่ตรวจรับ\', r.RECEIVE_CODE AS \'เลขที่ใบตรวจรับ\', r.RECEIVE_PO AS \'เลข PO\', r.RECEIVE_ACCEPT_FROM AS \'บริษัท/ร้านค้า\', CAST(r.RECEIVE_VALUE AS DECIMAL(14,2)) AS \'มูลค่า\' FROM warehouse_check_receive r WHERE r.RECEIVE_CHECK_DATE <= CURDATE() ORDER BY r.RECEIVE_CHECK_DATE DESC, r.RECEIVE_ID DESC LIMIT 20',
            ],
            [
                'question' => 'พัสดุคงเหลือในคลังพัสดุ 20 รายการที่มูลค่าสูงสุด',
                'db' => 'backoffice',
                'sql' => 'SELECT w.STORE_CODE AS \'รหัสพัสดุ\', w.STORE_NAME AS \'ชื่อพัสดุ\', ROUND(COALESCE(rc.q,0)-COALESCE(ex.q,0),2) AS \'คงเหลือ\', ROUND(COALESCE(rc.v,0)-COALESCE(ex.v,0),2) AS \'มูลค่าคงเหลือ\' FROM warehouse_store w LEFT JOIN (SELECT STORE_ID, SUM(CAST(RECEIVE_SUB_AMOUNT AS DECIMAL(14,2))) q, SUM(CAST(RECEIVE_SUB_VALUE AS DECIMAL(14,2))) v FROM warehouse_store_receive_sub GROUP BY STORE_ID) rc ON rc.STORE_ID = w.STORE_ID LEFT JOIN (SELECT STORE_ID, SUM(CAST(EXPORT_SUB_AMOUNT AS DECIMAL(14,2))) q, SUM(CAST(EXPORT_SUB_VALUE AS DECIMAL(14,2))) v FROM warehouse_store_export_sub GROUP BY STORE_ID) ex ON ex.STORE_ID = w.STORE_ID WHERE w.STORE_TYPE = 5 AND w.active = \'Y\' ORDER BY COALESCE(rc.v,0)-COALESCE(ex.v,0) DESC LIMIT 20',
            ],
            [
                'question' => 'น้ำดื่มเหลือในคลังพัสดุกี่หน่วย',
                'db' => 'backoffice',
                'sql' => 'SELECT w.STORE_CODE AS \'รหัสพัสดุ\', w.STORE_NAME AS \'ชื่อพัสดุ\', ROUND(COALESCE(rc.q,0)-COALESCE(ex.q,0),2) AS \'คงเหลือ\' FROM warehouse_store w LEFT JOIN (SELECT STORE_ID, SUM(CAST(RECEIVE_SUB_AMOUNT AS DECIMAL(14,2))) q FROM warehouse_store_receive_sub GROUP BY STORE_ID) rc ON rc.STORE_ID = w.STORE_ID LEFT JOIN (SELECT STORE_ID, SUM(CAST(EXPORT_SUB_AMOUNT AS DECIMAL(14,2))) q FROM warehouse_store_export_sub GROUP BY STORE_ID) ex ON ex.STORE_ID = w.STORE_ID WHERE w.STORE_NAME LIKE \'%น้ำดื่ม%\' AND w.active = \'Y\' LIMIT 20',
            ],
            [
                'question' => 'ปีงบนี้รับวัสดุทันตกรรม/เทคนิคการแพทย์/กายภาพ/วัสดุการแพทย์ จากบริษัทไหนมากที่สุด',
                'db' => 'backoffice',
                'sql' => 'SELECT w.name AS \'คลัง\', d.name AS \'บริษัท\', COUNT(*) AS \'จำนวนใบรับ\', ROUND(SUM(r.value),2) AS \'มูลค่ารับเข้า (บาท)\' FROM medicine_warehouse_receive r INNER JOIN medicine_warehouse w ON w.id = r.warehouse_id LEFT JOIN medicine_distributor d ON d.id = r.distributor_id WHERE r.status = 3 AND r.warehouse_id IN (2,3,4,5) AND r.receive_datetime BETWEEN CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH))-1,\'-10-01\') AND CONCAT(CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)),\'-09-30\'),\' 23:59:59\') GROUP BY r.warehouse_id, w.name, r.distributor_id, d.name ORDER BY SUM(r.value) DESC LIMIT 20',
            ],
            [
                'question' => 'บริษัทหนึ่งส่งวัสดุการแพทย์อะไรให้บ้าง ราคาต่อหน่วย (บริษัทเมด-วัน)',
                'db' => 'backoffice',
                'sql' => 'SELECT w.name AS \'คลัง\', m.generic_name AS \'รายการ\', COUNT(*) AS \'จำนวนครั้ง\', SUM(l.quantity) AS \'จำนวนรวม\', ROUND(AVG(l.price),2) AS \'ราคาเฉลี่ย\', ROUND(SUM(l.value),2) AS \'มูลค่ารวม\' FROM medicine_warehouse_receive r INNER JOIN medicine_warehouse_receive_list l ON l.receive_id = r.id INNER JOIN medicine_distributor d ON d.id = r.distributor_id INNER JOIN medicine_warehouse w ON w.id = r.warehouse_id LEFT JOIN medicine_drug m ON m.id = l.medicine_id WHERE r.status = 3 AND d.name LIKE \'%เมด-วัน%\' GROUP BY r.warehouse_id, w.name, l.medicine_id, m.generic_name ORDER BY SUM(l.value) DESC LIMIT 50',
            ],
            [
                'question' => 'วัสดุการแพทย์/ทันตกรรมคงเหลือรายตัว ในคลังวัสดุการแพทย์ มูลค่าสูงสุด 20 อันดับ',
                'db' => 'backoffice',
                'sql' => 'SELECT m.generic_name AS \'รายการ\', SUM(l.quantity - COALESCE(e.q,0)) AS \'คงเหลือ\', ROUND(SUM((l.quantity - COALESCE(e.q,0)) * l.price),2) AS \'มูลค่าคงเหลือ\' FROM medicine_warehouse_items i INNER JOIN medicine_warehouse_receive_list l ON l.id = i.ref_id LEFT JOIN (SELECT items_id, SUM(quantity) q FROM medicine_warehouse_export GROUP BY items_id) e ON e.items_id = i.id LEFT JOIN medicine_drug m ON m.id = l.medicine_id WHERE i.warehouse_id = 5 AND l.quantity - COALESCE(e.q,0) > 0 GROUP BY l.medicine_id, m.generic_name ORDER BY SUM((l.quantity - COALESCE(e.q,0)) * l.price) DESC LIMIT 20',
            ],
            [
                'question' => 'ถุงมือเหลือในคลังวัสดุการแพทย์กี่กล่อง แต่ละไซส์ (ค้นชื่อไทยต้องค้นคำอังกฤษด้วย เพราะชื่อวัสดุเป็นอังกฤษ)',
                'db' => 'backoffice',
                'sql' => 'SELECT m.generic_name AS \'รายการ\', SUM(l.quantity - COALESCE(e.q,0)) AS \'คงเหลือ\', ROUND(SUM((l.quantity - COALESCE(e.q,0)) * l.price),2) AS \'มูลค่าคงเหลือ\' FROM medicine_warehouse_items i INNER JOIN medicine_warehouse_receive_list l ON l.id = i.ref_id LEFT JOIN (SELECT items_id, SUM(quantity) q FROM medicine_warehouse_export GROUP BY items_id) e ON e.items_id = i.id LEFT JOIN medicine_drug m ON m.id = l.medicine_id WHERE i.warehouse_id = 5 AND (m.generic_name LIKE \'%glove%\' OR m.trade_name LIKE \'%glove%\' OR m.generic_name LIKE \'%ถุงมือ%\' OR m.thai_name LIKE \'%ถุงมือ%\') GROUP BY l.medicine_id, m.generic_name HAVING SUM(l.quantity - COALESCE(e.q,0)) > 0 ORDER BY m.generic_name LIMIT 50',
            ],
            [
                'question' => 'วัสดุการแพทย์ที่จะหมดอายุภายใน 180 วัน และยังมีคงเหลือ',
                'db' => 'backoffice',
                'sql' => 'SELECT w.name AS \'คลัง\', m.generic_name AS \'รายการ\', l.lot_no AS \'ล็อต\', l.exp AS \'วันหมดอายุ\', (l.quantity - COALESCE(e.q,0)) AS \'คงเหลือ\', d.name AS \'บริษัท\' FROM medicine_warehouse_items i INNER JOIN medicine_warehouse_receive_list l ON l.id = i.ref_id LEFT JOIN (SELECT items_id, SUM(quantity) q FROM medicine_warehouse_export GROUP BY items_id) e ON e.items_id = i.id LEFT JOIN medicine_drug m ON m.id = l.medicine_id LEFT JOIN medicine_warehouse w ON w.id = i.warehouse_id LEFT JOIN medicine_distributor d ON d.id = i.distributor_id WHERE l.exp BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 180 DAY) AND l.quantity - COALESCE(e.q,0) > 0 ORDER BY l.exp LIMIT 50',
            ],
            [
                'question' => 'วัสดุที่จ่ายออกมากที่สุดย้อนหลัง 30 วัน 10 อันดับ',
                'db' => 'backoffice',
                'sql' => 'SELECT w.name AS \'คลัง\', m.generic_name AS \'รายการ\', SUM(x.quantity) AS \'จำนวนจ่าย\', ROUND(SUM(x.quantity * x.price),2) AS \'มูลค่าจ่าย\' FROM medicine_warehouse_export x INNER JOIN medicine_warehouse_items i ON i.id = x.items_id LEFT JOIN medicine_warehouse w ON w.id = i.warehouse_id LEFT JOIN medicine_drug m ON m.id = x.medicine_id WHERE x.created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) GROUP BY i.warehouse_id, w.name, x.medicine_id, m.generic_name ORDER BY SUM(x.quantity * x.price) DESC LIMIT 10',
            ],
            [
                'question' => '10 อันดับวัสดุพัสดุที่ขอเบิกสูงสุดเดือนนี้ แยกรายตัว',
                'db' => 'backoffice',
                'sql' => 'SELECT COALESCE(s.SUP_NAME, \'ไม่ระบุพัสดุ\') AS \'รายการพัสดุ\', SUM(CAST(sub.WAREHOUSE_REQUEST_SUB_AMOUNT AS DECIMAL(14,2))) AS \'จำนวนเบิก\', COUNT(DISTINCT r.WAREHOUSE_ID) AS \'จำนวนใบเบิก\' FROM warehouse_request r INNER JOIN warehouse_request_sub sub ON sub.WAREHOUSE_REQUEST_ID = r.WAREHOUSE_ID LEFT JOIN supplies s ON s.ID = CAST(sub.WAREHOUSE_REQUEST_SUB_DETAIL_ID AS UNSIGNED) WHERE r.WAREHOUSE_DATE_WANT BETWEEN DATE_FORMAT(CURDATE(),\'%Y-%m-01\') AND LAST_DAY(CURDATE()) AND r.WAREHOUSE_STATUS <> \'Cancel\' GROUP BY sub.WAREHOUSE_REQUEST_SUB_DETAIL_ID, s.SUP_NAME ORDER BY SUM(CAST(sub.WAREHOUSE_REQUEST_SUB_AMOUNT AS DECIMAL(14,2))) DESC LIMIT 10',
            ],
            [
                'question' => 'หน่วยงานไหนขอเบิกพัสดุมากที่สุดเดือนนี้',
                'db' => 'backoffice',
                'sql' => 'SELECT COALESCE(NULLIF(r.WAREHOUSE_SAVE_HR_DEP_SUB_NAME,\'\'),\'ไม่ระบุ\') AS \'หน่วยงาน\', COUNT(*) AS \'จำนวนใบเบิก\' FROM warehouse_request r WHERE r.WAREHOUSE_DATE_WANT BETWEEN DATE_FORMAT(CURDATE(),\'%Y-%m-01\') AND LAST_DAY(CURDATE()) AND r.WAREHOUSE_STATUS <> \'Cancel\' GROUP BY r.WAREHOUSE_SAVE_HR_DEP_SUB_NAME ORDER BY COUNT(*) DESC LIMIT 10',
            ],
            [
                'question' => 'สรุปใบขอเบิกวัสดุการแพทย์/คลังต่างๆ แยกตามสถานะเดือนนี้',
                'db' => 'backoffice',
                'sql' => 'SELECT w.name AS \'คลัง\', q.status AS \'สถานะ\', COUNT(*) AS \'จำนวนใบเบิก\' FROM medicine_warehouse_request q LEFT JOIN medicine_warehouse w ON w.id = q.warehouse_id WHERE q.request_date BETWEEN DATE_FORMAT(CURDATE(),\'%Y-%m-01\') AND LAST_DAY(CURDATE()) GROUP BY q.warehouse_id, w.name, q.status ORDER BY COUNT(*) DESC LIMIT 30',
            ],
        ];
    }

    public function followUpHints(string $question, string $sql): array
    {
        // เลือกคลังแล้ว: แนะนำเฉพาะคำถามของคลังนั้น (ไม่เอาข้อที่เพิ่งถามไปซ้ำ)
        if ($this->warehouse) {
            $hints = [];
            foreach (self::quickPromptsFor($this->warehouse) as $qp) {
                if (trim($qp['prompt']) !== trim($question)) {
                    $hints[] = $qp['prompt'];
                }
            }

            return array_slice($hints, 0, 4);
        }

        return [
            'ยาที่จะหมดอายุภายใน 180 วัน',
            'ปีงบนี้ซื้อยาจากบริษัทไหนมากที่สุด',
            'วัสดุการแพทย์คงเหลือรายตัวมูลค่าสูงสุด',
            'รายการตรวจรับพัสดุล่าสุด 20 รายการ',
        ];
    }
}
