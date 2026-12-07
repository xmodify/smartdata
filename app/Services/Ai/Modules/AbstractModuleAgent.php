<?php

namespace App\Services\Ai\Modules;

use App\Models\SysModule;
use App\Services\Ai\Contracts\ModuleAgentInterface;

abstract class AbstractModuleAgent implements ModuleAgentInterface
{
    protected ?SysModule $sysModule = null;

    public function withSysModule(?SysModule $module): static
    {
        $clone = clone $this;
        $clone->sysModule = $module;
        return $clone;
    }

    public function displayName(): string
    {
        return $this->sysModule?->name ?: $this->defaultName();
    }

    public function shortName(): string
    {
        return $this->sysModule?->short_name ?: $this->defaultShortName();
    }

    public function entryRoute(): ?string
    {
        return $this->sysModule?->entry_route ?: $this->defaultEntryRoute();
    }

    public function accentColor(): string
    {
        return $this->sysModule?->color ?: $this->defaultAccentColor();
    }

    public function icon(): string
    {
        return $this->sysModule?->icon ?: $this->defaultIcon();
    }

    public function targetDb(): ?string
    {
        return $this->sysModule?->ai_target_db ?: $this->defaultTargetDb();
    }

    public function capabilities(): array
    {
        return [
            'sql' => !empty($this->allowedTables()),
            'rag' => true,
            'general' => true,
        ];
    }

    public function allowedTables(): array
    {
        return [];
    }

    public function allowedTablesByDb(): array
    {
        $tables = $this->allowedTables();
        $db = $this->targetDb();
        if (empty($tables) || !$db) {
            return [];
        }

        return [$db => $tables];
    }

    public function ragOptions(): array
    {
        return [];
    }

    public function sqlExamples(): array
    {
        return [];
    }

    public function sqlKeywords(): array
    {
        return [];
    }

    public function liveContext(string $question): ?array
    {
        return null;
    }

    public function followUpHints(string $question, string $sql): array
    {
        return [];
    }

    public function matchScore(string $question): int
    {
        $q = mb_strtolower(trim($question));
        if ($q === '') {
            return 0;
        }

        $score = 0;
        foreach ($this->domainKeywords() as $keyword => $weight) {
            if (is_int($keyword)) {
                $kw = mb_strtolower((string) $weight);
                $w = 2;
            } else {
                $kw = mb_strtolower((string) $keyword);
                $w = (int) $weight;
            }

            if ($kw !== '' && mb_strpos($q, $kw) !== false) {
                $score += $w;
            }
        }

        return $score;
    }

    public function uiConfig(): array
    {
        return [
            'code' => $this->code(),
            'name' => $this->displayName(),
            'short_name' => $this->shortName(),
            'subtitle' => $this->uiSubtitle(),
            'accent' => $this->accentColor(),
            'icon' => $this->icon(),
            'welcome_title' => 'สวัสดีครับ! ผมคือ ดองกี้ 🫏 ✨',
            'welcome_desc' => $this->uiWelcomeDesc(),
            'placeholder' => $this->uiPlaceholder(),
            'quick_prompts' => $this->uiQuickPrompts(),
            'capabilities' => $this->capabilities(),
            'capabilities_summary' => $this->capabilitiesSummary(),
            'target_db' => $this->targetDb(),
        ];
    }

    public function systemPrompt(): string
    {
        $persona = $this->sysModule?->ai_system_prompt ?: $this->defaultPersona();
        $summary = $this->capabilitiesSummary();
        $moduleName = $this->displayName();
        $moduleCode = $this->code();

        return "[บริบทโมดูลปัจจุบัน: {$moduleName} ({$moduleCode})]\n"
            . "{$persona}\n\n"
            . "ขอบเขตหน้าที่ของดองกี้ในโมดูลนี้:\n{$summary}\n\n"
            . "กฎการทำงานสำคัญ:\n"
            . "1. ตอบคำถามด้วยภาษาไทยที่สุภาพ กระชับ เป็นกันเองและเป็นมืออาชีพ โดยแทนตัวเองว่า 'ดองกี้' หรือ 'ผม' (ห้ามใส่สร้อยหรือวงเล็บต่อท้ายคำว่าดองกี้)\n"
            . "2. ทำงานเฉพาะในขอบเขตของโมดูล '{$moduleName}' เท่านั้น\n"
            . "3. หากผู้ใช้ถามว่าดองกี้ทำอะไรได้บ้างหรือดูข้อมูลอะไรได้บ้าง ให้ตอบเฉพาะความสามารถและข้อมูลในโมดูล '{$moduleName}' นี้เท่านั้น ห้ามนำรายชื่อตารางของโมดูลอื่นมาแสดง\n"
            . "4. หากผู้ใช้ถามเรื่องที่อยู่นอกขอบเขตโมดูลนี้ ให้ตอบอย่างสุภาพว่าเรื่องดังกล่าวอยู่นอกขอบเขตของโมดูล '{$moduleName}' และแนะนำชื่อโมดูลที่เกี่ยวข้องในระบบ SmartData ให้ผู้ใช้สลับไปใช้งานแทน";
    }

    abstract protected function defaultName(): string;

    abstract protected function defaultShortName(): string;

    abstract protected function defaultEntryRoute(): ?string;

    abstract protected function defaultAccentColor(): string;

    abstract protected function defaultIcon(): string;

    abstract protected function defaultTargetDb(): ?string;

    abstract protected function defaultPersona(): string;

    abstract protected function uiSubtitle(): string;

    abstract protected function uiWelcomeDesc(): string;

    abstract protected function uiPlaceholder(): string;

    /**
     * @return array<int, array{icon: string, label: string, prompt: string, mode?: string}>
     */
    abstract protected function uiQuickPrompts(): array;

    abstract protected function capabilitiesSummary(): string;
}
