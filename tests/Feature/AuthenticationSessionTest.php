<?php

namespace Tests\Feature;

use App\Models\User;
use App\Http\Livewire\Login;
use Illuminate\Database\MySqlConnection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;
use Tests\TestCase;

class AuthenticationSessionTest extends TestCase
{
    private $sessionPath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sessionPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'laundry-box-sessions-'.bin2hex(random_bytes(6));
        File::makeDirectory($this->sessionPath, 0700, true);

        $this->app['db']->extend('testing-no-database', function ($config) {
            return new class(null, 'test', '', $config) extends MySqlConnection {
                public function select($query, $bindings = [], $useReadPdo = true)
                {
                    return [];
                }

                public function affectingStatement($query, $bindings = [])
                {
                    return 1;
                }
            };
        });

        config([
            'database.default' => 'testing-no-database',
            'database.connections.testing-no-database' => [
                'driver' => 'testing-no-database',
                'database' => 'test',
                'prefix' => '',
            ],
            'session.driver' => 'file',
            'session.files' => $this->sessionPath,
        ]);

        DB::purge('testing-no-database');
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->sessionPath);

        parent::tearDown();
    }

    public function test_login_page_issues_the_laundry_box_session_cookie(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('wire:model="remember"', false)
            ->assertSee('assets/img/login-bg.jpg')
            ->assertCookie('laundry_box_session');
    }

    public function test_remember_me_choice_is_passed_to_authentication(): void
    {
        \Auth::shouldReceive('user')
            ->andReturn(null);

        \Auth::shouldReceive('attempt')
            ->once()
            ->with([
                'email' => 'admin@example.test',
                'password' => 'test-password',
                'user_type' => '1',
            ], true)
            ->andReturn(true);

        $component = Livewire::test(Login::class)
            ->set('email', 'admin@example.test')
            ->set('password', 'test-password')
            ->set('remember', true)
            ->instance();

        $this->app['request']->setLaravelSession($this->app['session']->driver());

        $response = $component->login();

        $this->assertSame(route('admin.dashboard'), $response->headers->get('Location'));
    }

    public function test_livewire_javascript_route_serves_the_runtime(): void
    {
        $this->get('/livewire/livewire.js?id=c69d0f2801c01fcf8166')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/javascript; charset=utf-8');
    }

    public function test_authenticated_admin_can_access_dashboard(): void
    {
        $admin = new User([
            'id' => 1,
            'name' => 'Admin',
            'email' => 'admin@example.test',
            'user_type' => User::TYPE_ADMIN,
        ]);

        $this->actingAs($admin)
            ->get('/admin/dashboard')
            ->assertOk();
    }
}
