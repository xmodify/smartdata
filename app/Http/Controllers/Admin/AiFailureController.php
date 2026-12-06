<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiFailureLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * คำถามที่ดองกี้ตอบพลาด/ต้องแก้ — แอดมินตรวจ ใส่ SQL ที่ถูก (เฉลย) และใช้เป็นชุดทดสอบเทียบโมเดล
 */
class AiFailureController extends Controller
{
    public function index(Request $request)
    {
        $this->authorizeAdmin();
        $has = Schema::hasTable('ai_failure_logs');

        $q = $has ? AiFailureLog::query() : null;
        foreach (['kind', 'module_code', 'status', 'provider'] as $f) {
            if ($q && $request->filled($f)) {
                $q->where($f, $request->input($f));
            }
        }
        $rows = $q ? $q->orderByDesc('id')->limit(1000)->get() : collect();

        $byKind = $has ? AiFailureLog::select('kind', DB::raw('COUNT(*) as n'))->groupBy('kind')->pluck('n', 'kind') : collect();
        $byModule = $has ? AiFailureLog::select('module_code', DB::raw('COUNT(*) as n'))->groupBy('module_code')->orderByDesc('n')->limit(8)->get() : collect();
        $byModel = $has ? AiFailureLog::select('model', DB::raw('COUNT(*) as n'))->whereNotNull('model')->groupBy('model')->orderByDesc('n')->limit(5)->get() : collect();
        $stats = [
            'total' => $has ? AiFailureLog::count() : 0,
            'new' => $has ? AiFailureLog::where('status', 'new')->count() : 0,
            'with_expected' => $has ? AiFailureLog::whereNotNull('expected_sql')->where('expected_sql', '!=', '')->count() : 0,
        ];
        $modules = $has ? AiFailureLog::whereNotNull('module_code')->distinct()->orderBy('module_code')->pluck('module_code') : collect();

        return view('admin.ai.failures', [
            'rows' => $rows, 'byKind' => $byKind, 'byModule' => $byModule, 'byModel' => $byModel,
            'stats' => $stats, 'modules' => $modules, 'filters' => $request->only(['kind', 'module_code', 'status', 'provider']),
        ]);
    }

    public function update(Request $request, int $id)
    {
        $this->authorizeAdmin();
        $data = $request->validate([
            'status' => ['required', 'in:' . implode(',', array_keys(AiFailureLog::STATUSES))],
            'expected_sql' => ['nullable', 'string', 'max:10000'],
            'admin_note' => ['nullable', 'string', 'max:2000'],
        ]);
        $log = AiFailureLog::findOrFail($id);
        $log->update($data + ['reviewed_by' => auth()->id()]);

        return back()->with('success', 'บันทึกการตรวจเคส #' . $id . ' แล้ว');
    }

    public function destroy(int $id)
    {
        $this->authorizeAdmin();
        AiFailureLog::findOrFail($id)->delete();

        return back()->with('success', 'ลบเคส #' . $id . ' แล้ว');
    }

    protected function authorizeAdmin(): void
    {
        if (auth()->user()?->role !== 'admin') {
            abort(403);
        }
    }
}
