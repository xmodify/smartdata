<?php

namespace Tests\Feature;

use App\Services\Ai\Modules\WarehouseAgent;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class WarehouseScopeTest extends TestCase
{
    #[Test]
    public function every_warehouse_scope_uses_only_its_own_database_and_tables(): void
    {
        $base = new WarehouseAgent();

        $drug = $base->scopeTo('drug');
        $this->assertSame('mysql', $drug->targetDb());
        $this->assertSame(['mysql'], array_keys($drug->allowedTablesByDb()));
        $this->assertContains('moph_f5_inventory', $drug->allowedTables());
        $this->assertEmpty(array_filter($drug->allowedTables(), fn ($t) => !str_starts_with($t, 'moph_f5_')));

        $supplies = $base->scopeTo('supplies');
        $this->assertSame('backoffice', $supplies->targetDb());
        $this->assertContains('warehouse_store', $supplies->allowedTables());
        $this->assertEmpty(array_filter($supplies->allowedTables(), fn ($t) => str_starts_with($t, 'medicine_') || str_starts_with($t, 'moph_f5_')));

        foreach (['dental', 'medtech', 'physio', 'medsup'] as $code) {
            $agent = $base->scopeTo($code);
            $this->assertSame('backoffice', $agent->targetDb(), $code);
            $this->assertContains('medicine_warehouse_items', $agent->allowedTables(), $code);
            $this->assertEmpty(array_filter($agent->allowedTables(), fn ($t) => !str_starts_with($t, 'medicine_')), $code);
        }
    }

    #[Test]
    public function scoped_examples_match_the_selected_warehouse_and_are_not_mixed(): void
    {
        $base = new WarehouseAgent();

        foreach ($base->scopeTo('drug')->sqlExamples() as $ex) {
            $this->assertSame('mysql', $ex['db']);
        }
        foreach ($base->scopeTo('supplies')->sqlExamples() as $ex) {
            $this->assertSame('backoffice', $ex['db']);
            $this->assertStringNotContainsString('medicine_', $ex['sql']);
        }
        $dental = $base->scopeTo('dental')->sqlExamples();
        $this->assertNotEmpty($dental);
        foreach ($dental as $ex) {
            $this->assertStringContainsString('medicine_', $ex['sql']);
            $this->assertStringNotContainsString('warehouse_id IN (2,3,4,5)', $ex['sql']);
            $this->assertStringNotContainsString('warehouse_id = 5', $ex['sql']);
        }
        $this->assertStringContainsString('= 2', $base->scopeTo('dental')->systemPrompt());
    }

    #[Test]
    public function question_tag_round_trips_and_ignores_unknown_codes(): void
    {
        $tagged = WarehouseAgent::tagQuestion('ถุงมือเหลือเท่าไร', 'dental');
        $this->assertSame(['dental', 'ถุงมือเหลือเท่าไร'], WarehouseAgent::untagQuestion($tagged));
        $this->assertSame([null, '[[wh:hack]] x'], WarehouseAgent::untagQuestion('[[wh:hack]] x'));
        $this->assertSame([null, 'ถามธรรมดา'], WarehouseAgent::untagQuestion('ถามธรรมดา'));
    }

    #[Test]
    public function unknown_warehouse_scope_is_rejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new WarehouseAgent())->scopeTo('nope');
    }

    #[Test]
    public function every_warehouse_has_its_own_quick_prompts_without_other_warehouses_topics(): void
    {
        foreach (array_keys(WarehouseAgent::warehouses()) as $code) {
            $prompts = WarehouseAgent::quickPromptsFor($code);
            $this->assertNotEmpty($prompts, $code);
            $this->assertSame($prompts, (new WarehouseAgent())->scopeTo($code)->uiConfig()['quick_prompts'], $code);
        }
        $drug = json_encode(WarehouseAgent::quickPromptsFor('drug'), JSON_UNESCAPED_UNICODE);
        $this->assertStringNotContainsString('พัสดุ', $drug);
        $dental = json_encode(WarehouseAgent::quickPromptsFor('dental'), JSON_UNESCAPED_UNICODE);
        $this->assertStringNotContainsString('ยาใกล้', $dental);
    }

    #[Test]
    public function follow_up_hints_follow_the_selected_warehouse(): void
    {
        $supplies = (new WarehouseAgent())->scopeTo('supplies')->followUpHints('พัสดุคงเหลือในคลังพัสดุ 20 รายการที่มูลค่าสูงสุด', '');
        $this->assertCount(4, $supplies);
        $this->assertStringNotContainsString('ยา', implode(' ', $supplies));
        $this->assertNotContains('พัสดุคงเหลือในคลังพัสดุ 20 รายการที่มูลค่าสูงสุด', $supplies);
    }
}
