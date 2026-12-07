<?php

namespace App\Services\Ai\Contracts;

use App\Models\SysModule;

interface ModuleAgentInterface
{
    /**
     * Module code matching sys_modules.code.
     */
    public function code(): string;


    /**
     * Attach the SysModule DB record if available (for dynamic name, color, route, prompt overrides).
     */
    public function withSysModule(?SysModule $module): static;

    /**
     * Human-readable Thai module name.
     */
    public function displayName(): string;

    /**
     * Short badge name for widget headers.
     */
    public function shortName(): string;

    /**
     * Named Laravel route to open this module.
     */
    public function entryRoute(): ?string;

    /**
     * Brand accent color hex code.
     */
    public function accentColor(): string;

    /**
     * FontAwesome icon class.
     */
    public function icon(): string;

    /**
     * Primary database connection for SQL queries ('hosxp', 'backoffice', 'mysql', or null for auto/none).
     */
    public function targetDb(): ?string;

    /**
     * Capabilities supported by this module agent.
     *
     * @return array{sql: bool, rag: bool, general: bool}
     */
    public function capabilities(): array;

    /**
     * Explicit lowercase table whitelist this agent is allowed to query via Text-to-SQL.
     * Empty array means SQL querying is disabled unless global.
     *
     * @return array<int, string>
     */
    public function allowedTables(): array;

    /**
     * Table whitelist grouped by database connection (supports multi-DB agents like MRA: mysql + hosxp).
     *
     * @return array<string, array<int, string>>
     */
    public function allowedTablesByDb(): array;

    /** ค่าค้นคลังความรู้เฉพาะดองกี้ตัวนี้ ทับค่ากลาง (top_k, min_score, advisory) */
    public function ragOptions(): array;

    /**
     * Verified few-shot "question -> SQL" examples for this module.
     *
     * @return array<int, array{question: string, sql: string, db?: string, note?: string}>
     */
    public function sqlExamples(): array;

    /**
     * UI configuration consumed by Floating Widget & Full Chat Blade views.
     *
     * @return array<string, mixed>
     */
    public function uiConfig(): array;

    /**
     * Domain keywords with optional weights (keyword => int weight) for scope detection & cross-module routing.
     *
     * @return array<string, int>
     */
    public function domainKeywords(): array;

    /**
     * Module-specific keywords that strongly indicate a SQL query intent.
     *
     * @return array<int, string>
     */
    public function sqlKeywords(): array;

    /**
     * Score how well a user question belongs to this module.
     */
    public function matchScore(string $question): int;

    /**
     * System prompt for general conversation inside this module.
     */
    public function systemPrompt(): string;

    /**
     * Scoped database schema text injected into Text-to-SQL.
     */
    public function schemaContext(string $question = ''): string;

    /**
     * Optional live database lookup context for Text-to-SQL.
     *
     * @return array{text: string, sources: array<int, string>}|null
     */
    public function liveContext(string $question): ?array;

    /**
     * Suggested follow-up questions after a SQL result inside this module.
     *
     * @return array<int, string>
     */
    public function followUpHints(string $question, string $sql): array;
}
