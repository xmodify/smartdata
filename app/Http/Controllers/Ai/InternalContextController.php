<?php

namespace App\Http\Controllers\Ai;

use App\Http\Controllers\Controller;
use App\Services\Ai\GoAiClient;
use App\Services\Ai\Modules\ModuleAgentRegistry;
use App\Services\Ai\Modules\WarehouseAgent;
use App\Services\Ai\SchemaCatalogService;
use Illuminate\Http\Request;

/**
 * Internal loopback endpoint called by the Go AI microservice to retrieve a module's
 * curated schema & live lookup context from the single-source-of-truth PHP Module Brain Packs.
 */
class InternalContextController extends Controller
{
    public function __construct(
        protected ModuleAgentRegistry $registry,
        protected GoAiClient $goClient,
        protected SchemaCatalogService $schemaCatalog
    ) {
    }

    public function show(Request $request)
    {
        $expectedToken = $this->goClient->token();
        if ($expectedToken !== '') {
            $provided = (string) $request->bearerToken();
            if (!hash_equals($expectedToken, $provided)) {
                return response()->json(['error' => 'Unauthorized'], 401);
            }
        } else {
            $ip = (string) $request->ip();
            if (!in_array($ip, ['127.0.0.1', '::1', 'localhost'], true)) {
                return response()->json(['error' => 'Loopback only'], 403);
            }
        }

        $moduleCode = trim((string) $request->input('module_code', ''));
        $question = (string) $request->input('question', '');

        $agent = $this->registry->resolve($moduleCode);
        if ($agent === null) {
            return response()->json(['error' => 'Unknown module agent'], 404);
        }

        // ระบบคลัง: คำถามถูกแนบรหัสคลังที่ผู้ใช้เลือกไว้ ([[wh:xxx]]) → ผูกตัวแทนกับคลังนั้นก่อนสร้างบริบท
        if ($agent instanceof WarehouseAgent) {
            [$warehouse, $question] = WarehouseAgent::untagQuestion($question);
            if ($warehouse !== null) {
                $agent = $agent->scopeTo($warehouse);
            }
        }

        $schema = $this->schemaCatalog->buildAgentSchemaPack($agent, $question);
        $live = '';
        try {
            $liveData = $agent->liveContext($question);
            if (is_array($liveData) && !empty($liveData['text'])) {
                $live = (string) $liveData['text'];
            }
        } catch (\Throwable $e) {
            // Live context lookup is best-effort; schema context alone is still valid.
        }

        return response()->json([
            'module_code' => $agent->code(),
            'target_db' => $agent->targetDb(),
            'allowed_tables' => $agent->allowedTables(),
            'allowed_tables_by_db' => $agent->allowedTablesByDb(),
            'schema' => $schema,
            'live' => $live,
        ]);
    }
}
