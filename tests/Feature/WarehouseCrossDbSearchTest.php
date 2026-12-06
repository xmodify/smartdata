<?php

namespace Tests\Feature;

use App\Services\Ai\Modules\WarehouseAgent;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class WarehouseCrossDbSearchTest extends TestCase
{
    #[Test]
    public function extracts_item_term_from_cross_database_stock_questions(): void
    {
        $a = new WarehouseAgent();
        $this->assertSame('ถุงมือ', $a->itemSearchTerm('ถุงมือเหลือเท่าไร'));
        $this->assertSame('ไหมเย็บแผล', $a->itemSearchTerm('ไหมเย็บแผลเหลือเท่าไร ทุกคลัง'));
        $this->assertSame('paracetamol', $a->itemSearchTerm('paracetamol เหลือเท่าไร'));
    }

    #[Test]
    public function leaves_single_warehouse_and_analytic_questions_to_text_to_sql(): void
    {
        $a = new WarehouseAgent();
        $this->assertNull($a->itemSearchTerm('ถุงมือเหลือในคลังวัสดุการแพทย์กี่กล่อง'));
        $this->assertNull($a->itemSearchTerm('มูลค่ายาคงคลังล่าสุดรวมเท่าไร'));
        $this->assertNull($a->itemSearchTerm('ยาที่จะหมดอายุภายใน 180 วัน'));
        $this->assertNull($a->itemSearchTerm('ภาพรวมทุกคลัง'));
    }

    #[Test]
    public function adds_english_aliases_for_thai_item_names(): void
    {
        $this->assertSame(['ถุงมือ', 'glove'], (new WarehouseAgent())->itemSearchTerms('ถุงมือ'));
    }
}
