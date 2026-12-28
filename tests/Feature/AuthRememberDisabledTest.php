<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class AuthRememberDisabledTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.url' => 'http://localhost', 'session.driver' => 'database']);
        URL::forceRootUrl('http://localhost');

        if (!Schema::hasTable('provider_id')) {
            Schema::create('provider_id', function (Blueprint $table) {
                $table->id();
                $table->char('active', 1)->default('N');
                $table->string('health_id_client_id')->nullable();
                $table->string('health_id_secret')->nullable();
                $table->string('provider_id_client_id')->nullable();
                $table->string('provider_id_secret')->nullable();
                $table->timestamps();
            });
        }
        if (!Schema::hasTable('moph_alert')) {
            Schema::create('moph_alert', function (Blueprint $table) {
                $table->id();
                $table->string('name')->nullable();
                $table->char('active', 1)->default('N');
                $table->char('enable_2fa', 1)->default('N');
                $table->timestamps();
            });
        }
    }

    private function makeUser(array $overrides = []): User
    {
        return User::create(array_merge([
            'name' => 'Test User',
            'username' => '1100100010001',
            'email' => 'remember_test@example.com',
            'password' => Hash::make('Password123'),
            'role' => 'user',
            'active' => 'Y',
        ], $overrides));
    }

    public function test_login_page_hides_remember_me_checkbox(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertDontSee('name="remember"', false)
            ->assertDontSee('จดจำการเข้าสู่ระบบ');
    }

    public function test_login_ignores_remember_parameter_and_sets_no_recaller_cookie(): void
    {
        $user = $this->makeUser();
        $recallerName = Auth::guard('web')->getRecallerName();

        $response = $this->post('/login', [
            'username' => $user->username,
            'password' => 'Password123',
            'remember' => '1',
        ]);

        $response->assertRedirect('/dashboard');
        $response->assertCookieMissing($recallerName);
        $this->assertNull(DB::table('users')->where('id', $user->id)->value('remember_token'));
    }

    public function test_existing_remember_cookie_is_rejected_and_token_cleared(): void
    {
        $user = $this->makeUser();
        $token = 'legacy-remember-token-123456';
        DB::table('users')->where('id', $user->id)->update(['remember_token' => $token]);

        $recallerName = Auth::guard('web')->getRecallerName();
        $recallerValue = $user->id . '|' . $token . '|' . $user->getAuthPassword();

        $response = $this->withCookie($recallerName, $recallerValue)->get('/dashboard');

        $response->assertRedirect('/login');
        $this->assertGuest();
        $this->assertNull(DB::table('users')->where('id', $user->id)->value('remember_token'));
    }

    public function test_inactive_user_is_logged_out_and_token_cleared(): void
    {
        $user = $this->makeUser(['active' => 'N']);
        DB::table('users')->where('id', $user->id)->update(['remember_token' => 'tok-inactive']);

        $this->actingAs($user)->get('/dashboard')
            ->assertRedirect('/login');
        $this->assertGuest();
        $this->assertNull(DB::table('users')->where('id', $user->id)->value('remember_token'));

        $user2 = $this->makeUser([
            'username' => '1100100010002',
            'email' => 'remember_test2@example.com',
            'active' => 'N',
        ]);
        $this->actingAs($user2)->getJson('/dashboard')
            ->assertStatus(401);
        $this->assertGuest();
    }

    public function test_password_update_clears_remember_token(): void
    {
        $user = $this->makeUser();
        DB::table('users')->where('id', $user->id)->update(['remember_token' => 'tok-pwd']);

        $this->actingAs($user)
            ->putJson('/profile/password', [
                'current_password' => 'Password123',
                'password' => 'NewPass1234',
                'password_confirmation' => 'NewPass1234',
            ])
            ->assertOk();

        $this->assertNull(DB::table('users')->where('id', $user->id)->value('remember_token'));
    }

    public function test_admin_reset_password_clears_remember_token_and_sessions(): void
    {
        $admin = $this->makeUser([
            'username' => '1100100010099',
            'email' => 'admin_remember@example.com',
            'role' => 'admin',
        ]);
        $target = $this->makeUser([
            'username' => '1100100010088',
            'email' => 'target_remember@example.com',
        ]);
        DB::table('users')->where('id', $target->id)->update(['remember_token' => 'tok-reset']);
        DB::table('sessions')->insert([
            'id' => 'target-session-1',
            'user_id' => $target->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'phpunit',
            'payload' => 'test',
            'last_activity' => time(),
        ]);

        $this->actingAs($admin)
            ->put("/admin/users/{$target->id}/reset-password")
            ->assertRedirect();

        $this->assertNull(DB::table('users')->where('id', $target->id)->value('remember_token'));
        $this->assertSame(0, DB::table('sessions')->where('user_id', $target->id)->count());
    }
}
