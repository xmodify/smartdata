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
        ];

        return [
            'visit' => $visit, 'age' => '4 ปี 7 เดือน', 'screen' => null, 'hpi' => '', 'doctorPe' => [],
            'diagTexts' => [], 'diags' => [], 'procs' => [], 'procCodes' => [], 'labs' => [], 'xrays' => [],
            'items' => [], 'total' => 0, 'allergies' => [], 'clinics' => [], 'hospital' => 'รพ.ทดสอบ',
            'advices' => [], 'appointments' => [], 'recorder' => null, 'allergyText' => '',
            'missing' => ['History' => ['ข้อ 1 อาการสำคัญ (CC)']],
        ];
    }

    public function test_opd_card_is_printable_for_permitted_users(): void
    {
        $service = Mockery::mock(MraOpdCardService::class);
        $service->shouldReceive('get')->with('691204000001')->andReturn($this->card());
        $service->shouldReceive('get')->with('000')->andReturn(null);
        $this->app->instance(MraOpdCardService::class, $service);

        $admin = $this->user('card_admin', 'admin');
        $this->actingAs($admin)->get('/mra/opd/card/691204000001')
            ->assertOk()
            ->assertSee('ใบตรวจรักษาผู้ป่วยนอก รพ.ทดสอบ')
            ->assertSee('4 ธ.ค. 2569')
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
