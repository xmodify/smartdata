<?php

namespace App\Services\Ai\Modules;

use App\Models\SysModule;
use App\Services\Ai\Contracts\ModuleAgentInterface;
use Illuminate\Support\Facades\Schema;

/**
 * Central registry for all module-scoped Donkey AI agents.
 * To add a new module in the future: create a class in App\Services\Ai\Modules\
 * implementing ModuleAgentInterface and add its class name to $agentClasses below.
 */
class ModuleAgentRegistry
{
    /**
     * @var array<string, class-string<ModuleAgentInterface>>
     */
    protected array $agentClasses = [
        'hosxp' => HosxpAgent::class,
        'hr_payroll' => HrPayrollAgent::class,
        'warehouse' => WarehouseAgent::class,
        'asset' => AssetAgent::class,
        'incident' => IncidentAgent::class,
        'dashboard' => DashboardAgent::class,
        'skpcard' => SkpcardAgent::class,
        'lend' => LendAgent::class,
        'welfare' => WelfareAgent::class,
        'complain' => ComplainAgent::class,
        'moph_alert' => MophAlertAgent::class,
        'mra' => MraAgent::class,
        'admin' => AdminAgent::class,
        'hospital_info' => HospitalInfoAgent::class,
    ];

    /** @var array<string, SysModule>|null */
    protected ?array $sysModulesByCode = null;

    /**
     * มีดองกี้ประจำโมดูลนี้หรือไม่ (1 โมดูลหลัก = 1 ดองกี้ — ไม่มีดองกี้กลาง)
     */
    public function has(?string $moduleCode): bool
    {
        return isset($this->agentClasses[trim((string) $moduleCode)]);
    }

    /**
     * Resolve the module's own agent, or null when the module has no Donkey (no global fallback).
     */
    public function resolve(?string $moduleCode): ?ModuleAgentInterface
    {
        $code = trim((string) $moduleCode);
        if (!isset($this->agentClasses[$code])) {
            return null;
        }
        $class = $this->agentClasses[$code];

        /** @var ModuleAgentInterface $agent */
        $agent = app($class);

        $sysModule = $this->getSysModule($agent->code());
        return $agent->withSysModule($sysModule);
    }

    /**
     * Return all module agents.
     *
     * @return array<string, ModuleAgentInterface>
     */
    public function allModuleAgents(): array
    {
        $result = [];
        foreach ($this->agentClasses as $code => $class) {
            $result[$code] = $this->resolve($code);
        }
        return $result;
    }

    /**
     * Detect if a user question clearly belongs to another module outside the current one.
     *
     * @return array{agent: ModuleAgentInterface, score: int, current_score: int}|null
     */
    public function detectCrossModuleTarget(string $question, ModuleAgentInterface $currentAgent): ?array
    {
        $currentScore = $currentAgent->matchScore($question);
        $bestAgent = null;
        $bestScore = 0;

        foreach ($this->allModuleAgents() as $code => $candidate) {
            if ($code === $currentAgent->code()) {
                continue;
            }

            // Allow hosxp <-> dashboard <-> mra mild overlap when current module already matches strongly
            $score = $candidate->matchScore($question);
            if ($score > $bestScore) {
                $bestScore = $score;
                $bestAgent = $candidate;
            }
        }

        if (!$bestAgent || $bestScore < 3) {
            return null;
        }

        // Redirect only when another module is clearly a stronger match than the current module
        if ($currentScore === 0 && $bestScore >= 3) {
            return [
                'agent' => $bestAgent,
                'score' => $bestScore,
                'current_score' => $currentScore,
            ];
        }

        if ($bestScore >= ($currentScore + 4) && $bestScore >= 5) {
            return [
                'agent' => $bestAgent,
                'score' => $bestScore,
                'current_score' => $currentScore,
            ];
        }

        return null;
    }


    /**
     * Build a compact directory list of all SmartData modules for LLM scope guidance.
     */
    public function moduleDirectorySummary(): string
    {
        $lines = [];
        foreach ($this->allModuleAgents() as $agent) {
            $lines[] = "- {$agent->displayName()} ({$agent->shortName()}): {$agent->uiConfig()['subtitle']}";
        }
        return implode("\n", $lines);
    }

    protected function getSysModule(string $code): ?SysModule
    {
        if ($this->sysModulesByCode === null) {
            $this->sysModulesByCode = [];
            try {
                if (Schema::hasTable('sys_modules')) {
                    foreach (SysModule::all() as $mod) {
                        $this->sysModulesByCode[$mod->code] = $mod;
                    }
                }
            } catch (\Throwable $e) {
                // Safe fallback during bootstrap/tests without DB
            }
        }

        return $this->sysModulesByCode[$code] ?? null;
    }
}
