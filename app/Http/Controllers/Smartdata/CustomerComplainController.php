<?php

namespace App\Http\Controllers\Smartdata;

use App\Http\Controllers\Controller;
use App\Models\CustomerComplain;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

class CustomerComplainController extends Controller
{
    /**
     * แสดงรายการเรื่องร้องเรียน/ข้อเสนอแนะทั้งหมด (ต้อง Login)
     */
    public function index(Request $request)
    {
        $dates = $this->resolveDateRange($request);
        $start_date = $dates['start_date'];
        $end_date = $dates['end_date'];
        $budget_year = $dates['budget_year'];
        $budget_year_select = $dates['budget_year_select'];

        $baseQuery = CustomerComplain::query()
            ->whereBetween('created_at', [
                $start_date . ' 00:00:00',
                $end_date . ' 23:59:59',
            ]);

        $total    = (clone $baseQuery)->count();
        $praise   = (clone $baseQuery)->where('type', 'คำชมเชย')->count();
        $suggest  = (clone $baseQuery)->where('type', 'ข้อเสนอแนะ')->count();
        $complain = (clone $baseQuery)->where('type', 'ข้อร้องเรียน')->count();

        $selectedType = $request->filled('type') && in_array($request->type, ['คำชมเชย', 'ข้อเสนอแนะ', 'ข้อร้องเรียน'])
            ? $request->type
            : '';

        $query = (clone $baseQuery)->latest();
        if ($selectedType !== '') {
            $query->where('type', $selectedType);
        }

        $complains = $query->get();

        return view('smartdata.customer_complain.index', compact(
            'complains',
            'start_date',
            'end_date',
            'budget_year',
            'budget_year_select',
            'total',
            'praise',
            'suggest',
            'complain',
            'selectedType'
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
     * สร้าง QR Code สำหรับ URL ฟอร์มรับความคิดเห็น
     */
    public function qrcode(Request $request)
    {
        $url = route('customer_complain.create');

        $options = new QROptions([
            'outputType'  => \chillerlan\QRCode\Output\QROutputInterface::GDIMAGE_PNG,
            'eccLevel'    => \chillerlan\QRCode\QRCode::ECC_M,
            'scale'       => 8,
            'imageBase64' => false,
        ]);

        $qrcode = (new QRCode($options))->render($url);

        $headers = ['Content-Type' => 'image/png'];
        if ($request->boolean('download')) {
            $headers['Content-Disposition'] = 'attachment; filename="qrcode-customer-complain.png"';
        }

        return response($qrcode, 200, $headers);
    }

    /**
     * แสดงฟอร์มรับเรื่องร้องเรียน/ข้อเสนอแนะ/คำชมเชย (สาธารณะ ไม่ต้อง Login)
     */
    public function create()
    {
        return view('smartdata.customer_complain.create');
    }

    /**
     * บันทึกข้อมูล + ส่ง MOPH Notify
     */
    public function store(Request $request)
    {
        $request->validate([
            'type'      => 'required|in:คำชมเชย,ข้อเสนอแนะ,ข้อร้องเรียน,อื่น ๆ',
            'name'      => 'nullable|string|max:255',
            'detail'    => 'nullable|string|max:5000',
            'call_back' => 'required|in:ต้องการ,ไม่ต้องการ',
            'phone'     => 'nullable|string|max:20',
            'email'     => 'nullable|email|max:191',
        ]);

        CustomerComplain::create([
            'type'      => $request->type,
            'name'      => $request->name,
            'detail'    => $request->detail,
            'call_back' => $request->call_back,
            'phone'     => $request->phone,
            'email'     => $request->email,
            'status'    => 'รอดำเนินการ',
        ]);

        // ─── ส่ง MOPH Notify ───────────────────────────────────────────────
        $this->sendMophNotify($request);
        // ──────────────────────────────────────────────────────────────────

        return redirect()->route('customer_complain.create')
            ->with('success', 'ขอบคุณสำหรับความคิดเห็นของท่าน ข้อมูลได้รับการบันทึกเรียบร้อยแล้ว');
    }

    /**
     * ส่งการแจ้งเตือนผ่าน MOPH Notify (ไม่ blocking — ล้มเหลวก็ไม่กระทบ user)
     */
    private function sendMophNotify(Request $request): void
    {
        try {
            $client = DB::table('moph_notify')
                ->where('id', 3)
                ->where('active', 'Y')
                ->first(['client_id', 'secret', 'name']);

            if (!$client) {
                return;
            }

            // ─── ข้อมูลจาก request ───
            $typeEmoji = match ($request->type) {
                'คำชมเชย'      => '👏',
                'ข้อเสนอแนะ'  => '💡',
                'ข้อร้องเรียน' => '⚠️',
                default        => '📝',
            };

            $name     = $request->name     ?: 'ไม่ระบุ';
            $detail   = $request->detail   ?: '-';
            $callBack = $request->call_back ?? 'ไม่ต้องการ';

            // ข้อความ LINE จำกัด 5,000 ตัวอักษร — เหลือที่ให้ส่วนหัว/ท้ายข้อความ
            if (mb_strlen($detail) > 3000) {
                $detail = mb_substr($detail, 0, 3000) . '... (ดูต่อในระบบ)';
            }

            // ─── วันที่ภาษาไทย ───
            $now = now();
            $thaiMonths = ['', 'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.',
                               'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
            $dateText = $now->day . ' ' . $thaiMonths[$now->month] . ' ' . ($now->year + 543)
                      . ' (' . $now->format('H:i') . ')';

            // ─── สร้างข้อความ (style เดียวกับ ReplicationController) ───
            $message  = "{$typeEmoji} {$request->type}: มีรายการใหม่\n";
            $message .= "-----------------------\n";
            $message .= "ชื่อ: {$name}\n";
            $message .= "รายละเอียด: {$detail}\n";
            $message .= "ติดต่อกลับ: {$callBack}";

            if ($callBack === 'ต้องการ') {
                $phone = $request->phone ?: '-';
                $email = $request->email ?: '-';
                $message .= "\nโทรศัพท์: {$phone}";
                if ($email !== '-') {
                    $message .= "\nEmail: {$email}";
                }
            }

            $message .= "\n-----------------------\n";
            $message .= "รับเรื่อง: {$dateText}";

            Http::timeout(10)
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'client-key'   => $client->client_id,
                    'secret-key'   => $client->secret,
                ])
                ->post('https://morpromt2f.moph.go.th/api/notify/send', [
                    'messages' => [
                        [
                            'type' => 'text',
                            'text' => $message,
                        ],
                    ],
                ]);

        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::warning('CustomerComplain MophNotify failed: ' . $e->getMessage());
        }
    }
}
