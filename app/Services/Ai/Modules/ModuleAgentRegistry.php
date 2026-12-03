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
        'global' => GlobalAgent::class,
        'hosxp' => HosxpAgent::class,
        'hr_payroll' => HrPayrollAgent::class,
        'warehouse' => WarehouseAgent::class,
        'asset' => AssetAgent::class,
        'incident' => IncidentAgent::class,
        'dashboard' => DashboardAgent::class,
        'skpcard' => SkpcardAgent::class,
        'lend' => LendAgent::class,
        'complain' => ComplainAgent::class,
        'moph_alert' => MophAlertAgent::class,
        'mra' => MraAgent::class,
        'admin' => AdminAgent::class,
    ];

    /** @var array<string, SysModule>|null */
    protected ?array $sysModulesByCode = null;

    /**
     * Resolve an agent by module code (falls back to GlobalAgent if unknown).
     */
    public function resolve(?string $moduleCode): ModuleAgentInterface
    {
        $code = trim((string) $moduleCode) ?: 'global';
        $class = $this->agentClasses[$code] ?? GlobalAgent::class;

        /** @var ModuleAgentInterface $agent */
        $agent = app($class);

        $sysModule = $this->getSysModule($agent->code());
        return $agent->withSysModule($sysModule);
    }

    /**
     * Return all concrete module agents (excluding 'global').
     *
     * @return array<string, ModuleAgentInterface>
     */
    public function allModuleAgents(): array
    {
        $result = [];
        foreach ($this->agentClasses as $code => $class) {
            if ($code === 'global') {
                continue;
            }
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
        if ($currentAgent->isGlobal()) {
            return null;
        }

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
     * Collect union of allowed tables across given module codes (for GlobalAgent RBAC).
     *
     * @param array<int, string> $moduleCodes
     * @return array<int, string>
     */
    public function allowedTablesForModules(array $moduleCodes, ?string $connection = null): array
    {
        $tables = [];
        foreach ($moduleCodes as $code) {
            if (!isset($this->agentClasses[$code]) || $code === 'global') {
                continue;
            }
            $agent = $this->resolve($code);
            if ($connection !== null && $agent->targetDb() !== $connection) {
                continue;
            }
            $tables = array_merge($tables, $agent->allowedTables());
        }
        return array_values(array_unique($tables));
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
        if ($code === 'global') {
            return null;
        }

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
