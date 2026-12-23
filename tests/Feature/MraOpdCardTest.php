<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Mra\MraOpdCardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class MraOpdCardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // APP_URL บน local มี /smartdata ต่อท้าย ทำให้ request แรกของชุด test หา route ไม่เจอ
        config(['app.url' => 'http://localhost']);
        \Illuminate\Support\Facades\URL::forceRootUrl('http://localhost');
        (new \Database\Seeders\ModuleRegistrySeeder())->run();
    }

    private function user(string $username, string $role): User
    {
        return User::create([
            'name' => $username, 'username' => $username, 'email' => "{$username}@example.com",
            'password' => bcrypt('password123'), 'role' => $role, 'active' => 'Y',
        ]);
    }

    private function card(): array
    {
        $visit = (object) [
            'vn' => '691204000001', 'an' => null, 'hn' => '650000001', 'patient_name' => 'ด.ญ.ทดสอบ ระบบ', 'sex' => '2',
            'birthday' => '2022-04-24', 'vstdate' => '2026-12-04', 'vsttime' => '09:47:00', 'pt_priority' => 0,
            'doctor_name' => 'พญ.ตรวจ ทดสอบ', 'licenseno' => 'ว00000', 'dep_name' => 'ER', 'bloodgrp' => null,
            'marry_name' => null, 'occupation_name' => null, 'nationality_name' => 'ไทย', 'citizenship_name' => 'ไทย',
            'religion_name' => 'พุทธ', 'pttype_name' => 'UC', 'hospmain_name' => null, 'hospsub_name' => null,
            'informname' => '', 'informrelation' => '', 'fathername' => '', 'mathername' => '', 'spsname' => '',
            'has_cid' => 1, 'has_address' => 0, 'has_contact_address' => 0,
            'id_number' => '1-2345-67890-12-3', 'address' => '', 'contact_address' => '',
        ];

        return [
            'visit' => $visit, 'age' => '4 ปี 7 เดือน', 'screen' => null, 'hpi' => '', 'doctorPe' => [],
            'diagTexts' => [], 'diags' => [], 'procs' => [], 'procCodes' => [], 'labs' => [], 'xrays' => [],
            'items' => [], 'total' => 0, 'allergies' => [], 'clinics' => [], 'hospital' => 'รพ.ทดสอบ',
            'histories' => array_fill_keys(['pmh', 'fh', 'sh'], ['text' => '', 'cumulative' => false]), 'doctorNotes' => [],
            'barcode' => '', 'advices' => [], 'appointments' => [], 'recorder' => null, 'allergyText' => '',
            'missing' => ['History' => ['ข้อ 1 อาการสำคัญ (CC)']],
        ];
    }

    public function test_opd_card_is_printable_for_permitted_users(): void
    {
        $card = $this->card();
        $card['visit']->ovstist_name = 'นัดมา';
        $card['screen'] = (object) [
            'temperature' => 36.9, 'pulse' => 56, 'rr' => 20, 'bps' => 119, 'bpd' => 58,
            'o2sat' => 98, 'spo2' => null, 'bw' => 50, 'height' => 160, 'bmi' => 19.5, 'waist' => 83,
            'pefr' => null, 'fbs' => null, 'lmp_date' => null,
            'found_allergy' => 'N', 'found_allergy_type_name' => 'ปฏิเสธการแพ้',
            'smoking_type_name' => 'ไม่เคยสูบ', 'drinking_type_name' => 'ไม่ดื่ม',
            'vaccine_screen_type_name' => null, 'development_screen_type_name' => null,
            'cc' => '', 'cc_duration' => '', 'ros' => '', 'pe' => '',
            'pe_ga_text' => '', 'pe_heent_text' => '', 'pe_heart_text' => '', 'pe_chest_text' => '',
            'pe_lung_text' => '', 'pe_ab_text' => '', 'pe_ext_text' => '', 'pe_neuro_text' => '',
        ];
        $service = Mockery::mock(MraOpdCardService::class);
        $service->shouldReceive('get')->with('691204000001')->andReturn($card);
        $service->shouldReceive('get')->with('000')->andReturn(null);
        $this->app->instance(MraOpdCardService::class, $service);

        $admin = $this->user('card_admin', 'admin');
        $this->actingAs($admin)->get('/mra/opd/card/691204000001')
            ->assertOk()
            ->assertSee('ใบตรวจรักษาผู้ป่วยนอก รพ.ทดสอบ')
            ->assertSee('1-2345-67890-12-3')
            ->assertSee('4 ธ.ค. 2569')
            ->assertSee('การแพ้ยา :</b> ปฏิเสธการแพ้', false)
            ->assertSee('ไม่พบข้อมูลใน HOSxP ตามเกณฑ์ MRA')
            ->assertSee('.toolbar, .warn { display: none; }', false)
            ->assertSee('counter(pages)', false)
            ->assertDontSee('SmartData')
            ->assertSee('สำเนาเพื่อ Audit เวชระเบียน · card_admin');
        $this->actingAs($admin)->get('/mra/opd/card/000')->assertNotFound();
        $this->assertSame(1, \DB::table('mra_card_logs')->count());
        $this->assertDatabaseHas('mra_card_logs', ['vn' => '691204000001', 'hn' => '650000001', 'user_id' => $admin->id]);

        $this->actingAs($this->user('card_nobody', 'user'))->get('/mra/opd/card/691204000001')->assertStatus(403);

        // มีแค่โมดูลหลัก = ดูได้อย่างเดียว พิมพ์ไม่ได้และไม่ถูกบันทึกว่าเปิดใบ
        $viewer = $this->user('card_viewer', 'user');
        \DB::table('sys_user_modules')->insert([
            'user_id' => $viewer->id, 'module_id' => \App\Models\SysModule::where('code', 'mra')->value('id'),
        ]);
        $this->actingAs($viewer)->get('/mra/opd/card/691204000001')->assertStatus(403);
        $this->assertSame(1, \DB::table('mra_card_logs')->count());
    }

    /** กันการไล่เปลี่ยน VN ดูดข้อมูลผู้ป่วยทีละมาก ๆ */
    public function test_opd_card_is_rate_limited(): void
    {
        $service = Mockery::mock(MraOpdCardService::class);
        $service->shouldReceive('get')->andReturn($this->card());
        $this->app->instance(MraOpdCardService::class, $service);
        $admin = $this->user('card_bulk', 'admin');

        for ($i = 0; $i < 20; $i++) {
            $this->actingAs($admin)->get('/mra/opd/card/691204000001')->assertOk();
        }
        $this->actingAs($admin)->get('/mra/opd/card/691204000001')->assertStatus(429);
        $this->assertSame(20, \DB::table('mra_card_logs')->count());
    }

    public function test_missing_items_follow_opd_criteria(): void
    {
        $service = new MraOpdCardService();
        $data = $this->card();
        $data['screen'] = (object) ['found_allergy' => 'N', 'cc' => 'ไข้', 'pulse' => 90, 'rr' => 20, 'temperature' => 37];
        $data['allergyText'] = $service->allergyText($data);
        $missing = $service->missing($data);

        $this->assertSame('ปฏิเสธการแพ้', $data['allergyText']);
        $this->assertContains('ข้อ 2 ที่อยู่ปัจจุบัน', $missing["Patient's profile"]);
        $this->assertNotContains('ข้อ 4 ประวัติการแพ้ หรือการปฏิเสธแพ้', $missing["Patient's profile"]);
        $this->assertNotContains('ข้อ 1 อาการสำคัญ (CC)', $missing['History']);
        // เด็ก 4 ปี ไม่บังคับความดัน แต่ต้องมีส่วนสูง
        $this->assertNotContains('ข้อ 5 ความดันโลหิต', $missing['Physical exam / Diagnosis']);
        $this->assertContains('ข้อ 6 ส่วนสูง (เด็ก)', $missing['Physical exam / Diagnosis']);
    }

    public function test_profile_values_and_vn_barcode(): void
    {
        $service = new MraOpdCardService();

        $this->assertSame('1-2345-67890-12-3', $service->idNumber('1234567890123', null));
        $this->assertSame('AB12345', $service->idNumber('', 'AB12345'));
        $this->assertSame('93 ม.10 ต.ทดสอบ', $service->address('93', '10', '', 'ต.ทดสอบ'));

        // Code 39: ตัวเลข 2 ตัว + ตัวเริ่ม/จบ = 4 ตัวอักษร × 5 แท่งดำ
        $this->assertSame(20, substr_count($service->barcodeSvg('12'), '<rect'));
        $this->assertSame('', $service->barcodeSvg('<x>'));
    }

    public function test_visit_history_falls_back_to_cumulative_history(): void
    {
        $service = new MraOpdCardService();

        $this->assertSame(['text' => 'DM', 'cumulative' => false], $service->history('DM', 'HT'));
        $this->assertSame(['text' => 'HT', 'cumulative' => true], $service->history('', 'HT'));
        $this->assertSame(['text' => '', 'cumulative' => false], $service->history(null, null));
    }

    public function test_repeated_diag_texts_are_shown_once(): void
    {
        $this->assertSame(
            ['Low back pain', 'Muscle strain'],
            (new MraOpdCardService())->uniqueTexts(['Low back pain', 'low back  pain ', '', 'Muscle strain', 'Low back pain'])
        );
    }

    public function test_free_text_hides_national_id_and_phone_numbers(): void
    {
        $service = new MraOpdCardService();

        $this->assertSame('ติดต่อ *** บัตร ***', $service->scrub('ติดต่อ 081-234-5678 บัตร 1-2345-67890-12-3'));
        $this->assertSame('WBC 10,260 BP 120/80', $service->scrub('WBC 10,260 BP 120/80'));
    }
}
