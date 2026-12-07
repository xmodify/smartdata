<?php

namespace App\Services\Kpi;

use App\Models\KpiCategory;
use App\Models\KpiItem;
use App\Models\KpiTemplate;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use ZipArchive;

/**
 * แบบฟอร์ม Excel สำหรับนำเข้า/ส่งออกตัวชี้วัด (ไฟล์อ่านในเบราว์เซอร์ด้วย SheetJS แล้วส่งแถวมาตรวจที่นี่)
 */
class KpiExcel
{
    public const SHEET = 'ตัวชี้วัด';

    public const MAX_ROWS = 500;

    /** หัวคอลัมน์ => [ฟิลด์, ความกว้าง] — * = ต้องกรอก */
    public const COLUMNS = [
        'ชื่อตัวชี้วัด*' => ['name', 60],
        'หมวด' => ['category', 28],
        'ความถี่*' => ['frequency', 14],
        'หน่วยนับ*' => ['multiplier', 14],
        'เงื่อนไขเป้า' => ['target_op', 18],
        'ค่าเป้า' => ['target_value', 10],
        'ตัวตั้ง' => ['numerator', 40],
        'ตัวหาร' => ['denominator', 40],
        'นิยาม' => ['definition', 60],
        'แหล่งข้อมูล' => ['source_name', 28],
        'หมายเหตุ' => ['note', 30],
    ];

    private const TEXT_LIMITS = ['name' => 500, 'category' => 255, 'numerator' => 500, 'denominator' => 500, 'definition' => 5000, 'source_name' => 255, 'note' => 5000];

    /** ไฟล์ .xlsx ของแบบฟอร์ม (ว่าง หรือเติมรายการที่มีอยู่) */
    public static function build(iterable $items = []): string
    {
        $categories = KpiCategory::orderBy('sort_order')->orderBy('id')->pluck('name', 'code');
        $headers = array_keys(self::COLUMNS);

        $rows = [$headers];
        foreach ($items as $item) {
            $t = $item->template;
            $rows[] = [
                $t->name,
                $categories[$item->category_code] ?? '',
                KpiService::FREQUENCIES[$t->frequency] ?? '',
                KpiService::MULTIPLIERS[$t->multiplier] ?? '',
                KpiService::OPERATORS[$item->target_op] ?? '',
                $item->target_op ? (float) $item->target_value : '',
                $t->numerator,
                $t->denominator,
                $t->definition,
                $t->source_name,
                $t->note,
            ];
        }

        // แผ่นที่สอง: ตัวเลือกของช่องดรอปดาวน์ และวิธีกรอก
        $lists = [
            array_values(KpiService::FREQUENCIES),
            array_values(KpiService::MULTIPLIERS),
            array_values(KpiService::OPERATORS),
            $categories->values()->all(),
        ];
        $options = [['ความถี่', 'หน่วยนับ', 'เงื่อนไขเป้า', 'หมวด', '', 'วิธีกรอก']];
        $help = [
            '1 แถว = 1 ตัวชี้วัด กรอกที่แผ่น "' . self::SHEET . '" ห้ามแก้ชื่อหัวคอลัมน์',
            'ช่องที่มี * ต้องกรอก',
            'หมวดพิมพ์ชื่อใหม่ได้ ระบบจะสร้างให้ตอนนำเข้า',
            'ไม่มีเป้า ให้เว้นว่างทั้งเงื่อนไขเป้าและค่าเป้า',
            'หน่วยนับ "นับจำนวน" ไม่ต้องกรอกตัวหาร',
            'ผู้รับผิดชอบเลือกบนหน้าเว็บหลังนำเข้า',
        ];
        for ($i = 0, $n = max(count($help), ...array_map('count', $lists)); $i < $n; $i++) {
            $options[] = [$lists[0][$i] ?? '', $lists[1][$i] ?? '', $lists[2][$i] ?? '', $lists[3][$i] ?? '', '', $help[$i] ?? ''];
        }

        $validations = '';
        // [คอลัมน์ในฟอร์ม, คอลัมน์ตัวเลือก, จำนวน, บังคับเลือกจากรายการ]
        foreach ([['B', 'D', count($lists[3]), false], ['C', 'A', count($lists[0]), true], ['D', 'B', count($lists[1]), true], ['E', 'C', count($lists[2]), true]] as [$col, $source, $count, $strict]) {
            if (!$count) {
                continue;
            }
            $validations .= '<dataValidation type="list" allowBlank="1" showErrorMessage="' . ($strict ? 1 : 0) . '" sqref="' . $col . '2:' . $col . (self::MAX_ROWS + 1) . '">'
                . '<formula1>\'ตัวเลือก\'!$' . $source . '$2:$' . $source . '$' . ($count + 1) . '</formula1></dataValidation>';
        }
        $validations = $validations ? '<dataValidations count="' . substr_count($validations, '<dataValidation ') . '">' . $validations . '</dataValidations>' : '';

        $path = tempnam(sys_get_temp_dir(), 'kpi');
        $zip = new ZipArchive();
        $zip->open($path, ZipArchive::OVERWRITE);
        $head = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
        $main = 'xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"';
        $rel = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
        $type = 'application/vnd.openxmlformats-officedocument.spreadsheetml';

        $zip->addFromString('[Content_Types].xml', $head . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="' . $type . '.sheet.main+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="' . $type . '.styles+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="' . $type . '.worksheet+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet2.xml" ContentType="' . $type . '.worksheet+xml"/></Types>');
        $zip->addFromString('_rels/.rels', $head . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="' . $rel . '/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $zip->addFromString('xl/workbook.xml', $head . '<workbook ' . $main . ' xmlns:r="' . $rel . '"><sheets>'
            . '<sheet name="' . self::SHEET . '" sheetId="1" r:id="rId1"/><sheet name="ตัวเลือก" sheetId="2" r:id="rId2"/></sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', $head . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="' . $rel . '/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="' . $rel . '/worksheet" Target="worksheets/sheet2.xml"/>'
            . '<Relationship Id="rId3" Type="' . $rel . '/styles" Target="styles.xml"/></Relationships>');
        // รูปแบบ: 0=ปกติ ตัดบรรทัด, 1=หัวตาราง
        $zip->addFromString('xl/styles.xml', $head . '<styleSheet ' . $main . '>'
            . '<fonts count="2"><font><sz val="11"/><name val="Tahoma"/></font><font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Tahoma"/></font></fonts>'
            . '<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF0D6EFD"/></patternFill></fill></fills>'
            . '<borders count="1"><border/></borders><cellStyleXfs count="1"><xf/></cellStyleXfs>'
            . '<cellXfs count="2"><xf xfId="0" applyAlignment="1"><alignment vertical="top" wrapText="1"/></xf>'
            . '<xf xfId="0" fontId="1" fillId="2" applyFont="1" applyFill="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf></cellXfs>'
            . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>');
        $zip->addFromString('xl/worksheets/sheet1.xml', self::sheet($rows, array_column(self::COLUMNS, 1), $validations));
        $zip->addFromString('xl/worksheets/sheet2.xml', self::sheet($options, [16, 16, 20, 40, 3, 70]));
        $zip->close();

        $binary = file_get_contents($path);
        unlink($path);

        return $binary;
    }

    /**
     * ตรวจแถวจากไฟล์ และบันทึกเฉพาะแถวที่พร้อมเมื่อ $save = true (ไม่เขียนทับของเดิม)
     *
     * @return array<int, array{row:int, name:string, status:string, message:string}>  status: ready|duplicate|error
     */
    public static function import(array $rows, array $owner, int $year, bool $save): array
    {
        $identity = $owner['identity'] + ['budget_year' => $year];
        $existing = KpiItem::with('template')->where($identity)->get()
            ->mapWithKeys(fn ($i) => [self::key($i->template->name) => true])->all();
        $categories = KpiCategory::pluck('code', 'name')->mapWithKeys(fn ($code, $name) => [self::key($name) => $code])->all();

        $results = [];
        $ready = [];
        foreach (array_values($rows) as $index => $raw) {
            $data = self::map((array) $raw);
            if (implode('', $data) === '') {
                continue;
            }
            [$parsed, $errors] = self::parse($data);
            $key = self::key($data['name']);
            $status = 'ready';
            $message = 'พร้อมนำเข้า';
            if ($errors) {
                [$status, $message] = ['error', implode(' · ', $errors)];
            } elseif (isset($existing[$key])) {
                [$status, $message] = ['duplicate', 'มีชื่อนี้อยู่แล้ว ข้าม'];
            } else {
                $existing[$key] = true;
                $ready[] = $parsed;
                if ($data['category'] !== '' && !isset($categories[self::key($data['category'])])) {
                    $message .= ' · จะสร้างหมวดใหม่ "' . $data['category'] . '"';
                }
            }
            // +2: แถวที่ 1 ใน Excel คือหัวตาราง
            $results[] = ['row' => $index + 2, 'name' => $data['name'], 'status' => $status, 'message' => $message];
        }

        if ($save && $ready) {
            self::save($ready, $owner, $identity, $categories);
        }

        return $results;
    }

    private static function save(array $ready, array $owner, array $identity, array $categories): void
    {
        DB::transaction(function () use ($ready, $owner, $identity, $categories) {
            $sort = (int) KpiItem::where($identity)->max('sort_order');
            $categorySort = (int) KpiCategory::max('sort_order');
            foreach ($ready as $row) {
                $categoryCode = null;
                if ($row['category'] !== '') {
                    $key = self::key($row['category']);
                    $categoryCode = $categories[$key] ??= KpiCategory::create([
                        'code' => 'C' . strtoupper(Str::random(8)), 'name' => $row['category'], 'sort_order' => min(++$categorySort, 999),
                    ])->code;
                }
                $template = KpiTemplate::create($row['template'] + ['code' => 'T' . strtoupper(Str::random(8))]);
                KpiItem::create($identity + $row['item'] + [
                    'template_code' => $template->code,
                    'category_code' => $categoryCode,
                    'owner_name' => $owner['name'],
                    'show_org' => $identity['owner_type'] === 'org',
                    'sort_order' => min(++$sort, 9999),
                    'active' => 'Y',
                ]);
            }
        });
    }

    /** หัวคอลัมน์ในไฟล์ → ฟิลด์ (ไม่สนใจ * และช่องว่าง) */
    private static function map(array $raw): array
    {
        $byHeader = [];
        foreach ($raw as $header => $value) {
            $byHeader[self::key(str_replace('*', '', (string) $header))] = is_scalar($value) ? trim((string) $value) : '';
        }
        $data = [];
        foreach (self::COLUMNS as $header => [$field]) {
            $data[$field] = $byHeader[self::key(str_replace('*', '', $header))] ?? '';
        }

        return $data;
    }

    private static function parse(array $data): array
    {
        $errors = [];
        $headers = array_combine(array_column(self::COLUMNS, 0), array_map(fn ($h) => rtrim($h, '*'), array_keys(self::COLUMNS)));

        if ($data['name'] === '') {
            $errors[] = 'ไม่มีชื่อตัวชี้วัด';
        }
        foreach (self::TEXT_LIMITS as $field => $limit) {
            if (mb_strlen($data[$field]) > $limit) {
                $errors[] = $headers[$field] . 'ยาวเกิน ' . $limit . ' ตัวอักษร';
            }
        }

        $frequency = self::choice($data['frequency'], KpiService::FREQUENCIES);
        if ($frequency === null) {
            $errors[] = 'ความถี่ต้องเป็น ' . implode(' / ', KpiService::FREQUENCIES);
        }
        $multiplier = self::choice($data['multiplier'], KpiService::MULTIPLIERS);
        if ($multiplier === null) {
            $errors[] = 'หน่วยนับต้องเป็น ' . implode(' / ', KpiService::MULTIPLIERS);
        }

        $op = null;
        $target = null;
        if ($data['target_op'] !== '' || $data['target_value'] !== '') {
            $symbol = strtr($data['target_op'], ['≥' => '>=', '≤' => '<=']);
            $op = isset(KpiService::OPERATORS[$symbol]) ? $symbol : self::choice($data['target_op'], KpiService::OPERATORS);
            $number = str_replace([',', '%', ' '], '', $data['target_value']);
            if ($op === null) {
                $errors[] = 'เงื่อนไขเป้าไม่ถูกต้องหรือไม่ได้เลือก';
            }
            if (!is_numeric($number) || abs((float) $number) >= 1e10) {
                $errors[] = 'ค่าเป้าต้องเป็นตัวเลข';
            } else {
                $target = (float) $number;
            }
        }

        $text = fn ($field) => $data[$field] === '' ? null : $data[$field];

        return [[
            'category' => $data['category'],
            'template' => [
                'name' => $data['name'], 'frequency' => $frequency, 'multiplier' => $multiplier,
                'numerator' => $text('numerator'), 'denominator' => $text('denominator'),
                'definition' => $text('definition'), 'source_name' => $text('source_name'), 'note' => $text('note'),
            ],
            'item' => ['target_op' => $op, 'target_value' => $target],
        ], $errors];
    }

    /** ค่าจากข้อความในช่อง เช่น "ร้อยละ" → 100 */
    private static function choice(string $text, array $options): int|string|null
    {
        foreach ($options as $value => $label) {
            if (self::key($text) === self::key($label)) {
                return $value;
            }
        }

        return null;
    }

    private static function key(string $text): string
    {
        return mb_strtolower(preg_replace('/\s+/u', '', $text) ?? $text);
    }

    private static function sheet(array $rows, array $widths, string $validations = ''): string
    {
        $cols = '';
        foreach ($widths as $i => $width) {
            $cols .= '<col min="' . ($i + 1) . '" max="' . ($i + 1) . '" width="' . $width . '" customWidth="1"/>';
        }
        $data = '';
        foreach ($rows as $r => $row) {
            $data .= '<row r="' . ($r + 1) . '">';
            foreach (array_values($row) as $c => $value) {
                $ref = chr(65 + $c) . ($r + 1);
                $style = $r === 0 ? 1 : 0;
                if (is_int($value) || is_float($value)) {
                    $data .= '<c r="' . $ref . '" s="' . $style . '"><v>' . $value . '</v></c>';
                } elseif ((string) $value !== '') {
                    // inlineStr = ข้อความเสมอ ไม่ถูกตีความเป็นสูตร
                    $clean = preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}]/u', '', (string) $value);
                    $data .= '<c r="' . $ref . '" s="' . $style . '" t="inlineStr"><is><t xml:space="preserve">' . htmlspecialchars($clean, ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</t></is></c>';
                }
            }
            $data .= '</row>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            . '<cols>' . $cols . '</cols><sheetData>' . $data . '</sheetData>' . $validations . '</worksheet>';
    }
}
