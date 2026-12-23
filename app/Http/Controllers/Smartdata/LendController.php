<?php

namespace App\Http\Controllers\Smartdata;

use App\Http\Controllers\Controller;
use App\Models\LendItem;
use App\Models\LendTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class LendController extends Controller
{
    /**
     * Dashboard — รายการยืมทั้งหมด + สถิติ
     */
    public function index(Request $request)
    {
        if (!auth()->user()->hasAccessLend()) {
            abort(403);
        }

        $dates = $this->resolveDateRange($request);
        $start_date = $dates['start_date'];
        $end_date = $dates['end_date'];
        $budget_year = $dates['budget_year'];
        $budget_year_select = $dates['budget_year_select'];

        $status_filter = $request->status ?? 'all';
        $search        = $request->search ?? '';

        $baseQuery = LendTransaction::query()
            ->whereBetween('borrow_date', [$start_date, $end_date]);

        $query = (clone $baseQuery)->with(['lendItem', 'creator'])
            ->orderByDesc('borrow_date')
            ->orderByDesc('created_at');

        // Filter สถานะ
        if ($status_filter === 'overdue') {
            $query->where('status', 'borrowed')
                  ->whereNotNull('due_date')
                  ->where('due_date', '<', now()->toDateString());
        } elseif ($status_filter !== 'all') {
            $query->where('status', $status_filter);
        }

        $transactions = $query->get();

        // สถิติสรุปตามช่วงวันที่ที่เลือก
        $stats = [
            'borrowed'  => (clone $baseQuery)->where('status', 'borrowed')->count(),
            'overdue'   => (clone $baseQuery)->where('status', 'borrowed')
                ->whereNotNull('due_date')
                ->where('due_date', '<', now()->toDateString())
                ->count(),
            'returned'  => (clone $baseQuery)->where('status', 'returned')->count(),
            'cancelled' => (clone $baseQuery)->where('status', 'cancelled')->count(),
        ];

        $lendItems = LendItem::active()->where('category', 'equipment')->orderBy('sort_order')->orderBy('name')->get();

        return view('smartdata.lend.index', compact(
            'transactions',
            'stats',
            'status_filter',
            'search',
            'lendItems',
            'start_date',
            'end_date',
            'budget_year',
            'budget_year_select'
        ));
    }

    private function resolveDateRange(Request $request): array
    {
        $curMonth = (int) date('m');
        $curYear = (int) date('Y');
        $calculatedYearNow = $curMonth >= 10 ? ($curYear + 544) : ($curYear + 543);

        try {
            $budget_year_select = DB::table('budget_year')
                ->select('LEAVE_YEAR_ID', 'LEAVE_YEAR_NAME')
                ->orderByDesc('LEAVE_YEAR_ID')
                ->limit(7)
                ->get();

            $budget_year_now = DB::table('budget_year')
                ->whereDate('DATE_END', '>=', date('Y-m-d'))
                ->whereDate('DATE_BEGIN', '<=', date('Y-m-d'))
                ->value('LEAVE_YEAR_ID') ?: $calculatedYearNow;
        } catch (\Throwable $e) {
            $budget_year_select = collect();
            $budget_year_now = $calculatedYearNow;
        }

        if ($budget_year_select->isEmpty()) {
            for ($i = 0; $i < 5; $i++) {
                $y = $calculatedYearNow - $i;
                $budget_year_select->push((object) [
                    'LEAVE_YEAR_ID' => (string) $y,
                    'LEAVE_YEAR_NAME' => 'ปีงบประมาณ ' . $y,
                ]);
            }
        }

        $budget_year = $request->budget_year ?: $budget_year_now;

        if ($request->filled('start_date') && $request->filled('end_date')) {
            $start_date = $request->start_date;
            $end_date = $request->end_date;

            try {
                $matched_year = DB::table('budget_year')
                    ->where('DATE_BEGIN', '<=', $start_date)
                    ->where('DATE_END', '>=', $start_date)
                    ->value('LEAVE_YEAR_ID');
            } catch (\Throwable $e) {
                $matched_year = null;
            }

            if ($matched_year) {
                $budget_year = $matched_year;
            } else {
                $ts = strtotime($start_date);
                if ($ts) {
                    $sm = (int) date('m', $ts);
                    $sy = (int) date('Y', $ts);
                    $budget_year = $sm >= 10 ? ($sy + 544) : ($sy + 543);
                }
            }
        } else {
            try {
                $year_data = DB::table('budget_year')
                    ->where('LEAVE_YEAR_ID', $budget_year)
                    ->first();
            } catch (\Throwable $e) {
                $year_data = null;
            }

            if ($year_data) {
                $start_date = $year_data->DATE_BEGIN;
                $end_date = $year_data->DATE_END;
            } else {
                $start_date = ((int) $budget_year - 544) . '-10-01';
                $end_date = ((int) $budget_year - 543) . '-09-30';
            }
        }

        if ($budget_year && $budget_year_select->where('LEAVE_YEAR_ID', (string) $budget_year)->isEmpty()) {
            $budget_year_select->prepend((object) [
                'LEAVE_YEAR_ID' => (string) $budget_year,
                'LEAVE_YEAR_NAME' => 'ปีงบประมาณ ' . $budget_year,
            ]);
        }

        return [
            'start_date' => $start_date,
            'end_date' => $end_date,
            'budget_year' => $budget_year,
            'budget_year_select' => $budget_year_select,
        ];
    }

    /**
     * ฟอร์มยืมอุปกรณ์ใหม่
     */
    public function create()
    {
        if (!auth()->user()->hasAccessLend()) {
            abort(403);
        }

        $lendItems = LendItem::active()->where('category', 'equipment')->orderBy('sort_order')->orderBy('name')->get();
        return view('smartdata.lend.create', compact('lendItems'));
    }

    /**
     * บันทึกการยืม
     */
    public function store(Request $request)
    {
        if (!auth()->user()->hasAccessLend()) {
            abort(403);
        }

        $request->validate([
            'borrower_name'    => 'required|string|max:255',
            'borrower_address' => 'nullable|string',
            'borrower_phone'   => 'nullable|string|max:20',
            'patient_name'     => 'nullable|string|max:255',
            'hn'               => 'nullable|string|max:20',
            'patient_address'  => 'nullable|string',
            'patient_phone'    => 'nullable|string|max:20',
            'lend_item_id'     => 'required|exists:lend_items,id',
            'qty'              => 'required|integer|min:1',
            'borrow_date'      => 'required|date',
            'due_date'         => 'nullable|date|after_or_equal:borrow_date',
            'deposit_amount'   => 'nullable|numeric|min:0',
            'deposit_receipt_no' => 'nullable|string|max:50',
            'note'             => 'nullable|string',
        ]);

        LendTransaction::create([
            'lend_item_id'       => $request->lend_item_id,
            'hn'                 => $request->hn,
            'borrower_name'      => $request->borrower_name,
            'borrower_address'   => $request->borrower_address,
            'borrower_phone'     => $request->borrower_phone,
            'patient_name'       => $request->patient_name,
            'patient_address'    => $request->patient_address,
            'patient_phone'      => $request->patient_phone,
            'borrow_date'        => $request->borrow_date,
            'due_date'           => $request->due_date,
            'qty'                => $request->qty,
            'deposit_amount'     => $request->deposit_amount,
            'deposit_receipt_no' => $request->deposit_receipt_no,
            'note'               => $request->note,
            'status'             => 'borrowed',
            'created_by'         => auth()->id(),
        ]);

        return redirect()->route('lend.index')->with('success', 'บันทึกการยืมอุปกรณ์เรียบร้อยแล้ว');
    }


    /**
     * อัพเดตรายการยืม
     */
    public function update(Request $request, $id)
    {
        if (!auth()->user()->hasAccessLend()) {
            abort(403);
        }

        $transaction = LendTransaction::findOrFail($id);

        if ($transaction->status === 'cancelled') {
            return back()->with('error', 'ไม่สามารถแก้ไขรายการที่ยกเลิกแล้วได้');
        }

        $request->validate([
            'borrower_name'    => 'required|string|max:255',
            'borrower_address' => 'nullable|string',
            'borrower_phone'   => 'nullable|string|max:20',
            'patient_name'     => 'nullable|string|max:255',
            'hn'               => 'nullable|string|max:20',
            'patient_address'  => 'nullable|string',
            'patient_phone'    => 'nullable|string|max:20',
            'lend_item_id'     => 'required|exists:lend_items,id',
            'qty'              => 'required|integer|min:1',
            'borrow_date'      => 'required|date',
            'due_date'         => 'nullable|date|after_or_equal:borrow_date',
            'deposit_amount'   => 'nullable|numeric|min:0',
            'deposit_receipt_no' => 'nullable|string|max:50',
            'note'             => 'nullable|string',
        ]);

        $transaction->update([
            'lend_item_id'       => $request->lend_item_id,
            'hn'                 => $request->hn,
            'borrower_name'      => $request->borrower_name,
            'borrower_address'   => $request->borrower_address,
            'borrower_phone'     => $request->borrower_phone,
            'patient_name'       => $request->patient_name,
            'patient_address'    => $request->patient_address,
            'patient_phone'      => $request->patient_phone,
            'borrow_date'        => $request->borrow_date,
            'due_date'           => $request->due_date,
            'qty'                => $request->qty,
            'deposit_amount'     => $request->deposit_amount,
            'deposit_receipt_no' => $request->deposit_receipt_no,
            'note'               => $request->note,
        ]);

        return redirect()->route('lend.index')->with('success', 'อัพเดตรายการเรียบร้อยแล้ว');
    }

    /**
     * บันทึกการคืน (ผ่าน edit form)
     */
    public function processReturn(Request $request, $id)
    {
        if (!auth()->user()->hasAccessLend()) {
            abort(403);
        }

        $transaction = LendTransaction::findOrFail($id);

        if ($transaction->status !== 'borrowed') {
            return back()->with('error', 'รายการนี้ไม่อยู่ในสถานะกำลังยืม');
        }

        $request->validate([
            'return_date'       => 'required|date',
            'return_time'       => 'nullable|date_format:H:i',
            'returner_name'     => 'nullable|string|max:255',
            'returner_address'  => 'nullable|string',
            'returner_phone'    => 'nullable|string|max:20',
            'returned_note'     => 'nullable|string',
        ]);

        $transaction->update([
            'status'            => 'returned',
            'return_date'       => $request->return_date,
            'return_time'       => $request->return_time ?? now()->format('H:i:s'),
            'returner_name'     => $request->returner_name,
            'returner_address'  => $request->returner_address,
            'returner_phone'    => $request->returner_phone,
            'returned_by'       => auth()->id(),
            'returned_note'     => $request->returned_note,
        ]);

        return redirect()->route('lend.index')->with('success', 'บันทึกการคืนอุปกรณ์เรียบร้อยแล้ว');
    }

    /**
     * ยกเลิกรายการ (แทนการลบ)
     */
    public function cancel(Request $request, $id)
    {
        if (!auth()->user()->hasAccessLend()) {
            abort(403);
        }

        $transaction = LendTransaction::findOrFail($id);

        if ($transaction->status === 'cancelled') {
            return back()->with('error', 'รายการนี้ถูกยกเลิกแล้ว');
        }

        $request->validate([
            'cancelled_reason' => 'required|string|max:500',
        ]);

        $transaction->update([
            'status'            => 'cancelled',
            'cancelled_by'      => auth()->id(),
            'cancelled_at'      => now(),
            'cancelled_reason'  => $request->cancelled_reason,
        ]);

        return redirect()->route('lend.index')->with('success', 'ยกเลิกรายการเรียบร้อยแล้ว');
    }

    /**
     * พิมพ์ใบยืมอุปกรณ์
     */
    public function printForm($id)
    {
        if (!auth()->user()->hasAccessLend()) {
            abort(403);
        }

        $transaction = LendTransaction::with(['lendItem', 'creator'])->findOrFail($id);
        return view('smartdata.lend.print', compact('transaction'));
    }

    /**
     * ค้นหาข้อมูลผู้ป่วยจาก HOSxP (autocomplete)
     */
    public function searchPatient(Request $request)
    {
        $q = trim((string) $request->q);
        if (mb_strlen($q) < 2) {
            return response()->json(['success' => true, 'data' => [], 'message' => 'กรุณาระบุคำค้นหาอย่างน้อย 2 ตัวอักษร']);
        }

        \Illuminate\Support\Facades\Log::info('Lend patient search executed', ['user_id' => auth()->id()]);

        $searchParam = '%' . $q . '%';
        
        // ค้นหาคนไข้ใน HOSxP ด้วยคำสั่ง SQL เฉพาะที่ใช้ LEFT JOIN thaiaddress และเลือก pt.mobile_phone_number
        $patients = DB::connection('hosxp')->select('
            SELECT pt.hn, pt.pname, pt.fname, pt.lname, pt.mobile_phone_number,
                   CONCAT(pt.addrpart, " หมู่ ", pt.moopart, " ", t.full_name) AS address
            FROM patient pt
            LEFT JOIN thaiaddress t ON t.chwpart=pt.chwpart AND t.amppart=pt.amppart AND t.tmbpart=pt.tmbpart
            WHERE pt.hn LIKE ? OR pt.fname LIKE ? OR pt.lname LIKE ? OR CONCAT(pt.fname, " ", pt.lname) LIKE ?
            LIMIT 15
        ', [$searchParam, $searchParam, $searchParam, $searchParam]);

        $results = [];
        foreach ($patients as $p) {
            $name = trim(($p->pname ?? '') . ($p->fname ?? '') . ' ' . ($p->lname ?? ''));
            $address = $p->address ?? '';
            $phone = $p->mobile_phone_number ?? '';

            $results[] = [
                'hn' => $p->hn,
                'name' => $name,
                'address' => $address,
                'phone' => $phone
            ];
        }

        return response()->json([
            'success' => true,
            'data' => $results
        ]);
    }
}
