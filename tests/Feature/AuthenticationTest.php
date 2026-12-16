<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_first_visit_runs_pending_migrations_and_prompts_for_initial_admin(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('is_admin');
        });
        DB::table('migrations')
            ->where('migration', '2026_12_16_000001_add_is_admin_to_users_table')
            ->delete();

        $this->get('/')
            ->assertRedirect(route('setup'));

        $this->assertTrue(Schema::hasColumn('users', 'is_admin'));
        $this->get(route('setup'))
            ->assertOk()
            ->assertSee('Buat akun administrator');
    }

    public function test_first_admin_can_be_created_once_and_is_logged_in(): void
    {
        $this->get('/')
            ->assertRedirect(route('setup'));

        $this->post(route('setup.store'), [
            'name' => 'Administrator',
            'email' => 'admin@example.com',
            'password' => 'SecurePassword123',
            'password_confirmation' => 'SecurePassword123',
        ])->assertRedirect(route('dashboard'));

        $admin = User::where('email', 'admin@example.com')->firstOrFail();
        $this->assertTrue($admin->is_admin);
        $this->assertAuthenticatedAs($admin);

        $this->post(route('setup.store'), [
            'name' => 'Second Administrator',
            'email' => 'second@example.com',
            'password' => 'AnotherSecure123',
            'password_confirmation' => 'AnotherSecure123',
        ])->assertRedirect(route('login'));

        $this->assertDatabaseCount('users', 1);
    }

    public function test_initial_admin_password_must_be_confirmed_and_at_least_twelve_characters(): void
    {
        $this->from(route('setup'))
            ->post(route('setup.store'), [
                'name' => 'Administrator',
                'email' => 'admin@example.com',
                'password' => 'short',
                'password_confirmation' => 'different',
            ])
            ->assertRedirect(route('setup'))
            ->assertSessionHasErrors(['password']);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_only_an_administrator_can_log_in_and_access_inventory(): void
    {
        User::factory()->create([
            'email' => 'admin@example.com',
            'password' => 'SecurePassword123',
            'is_admin' => true,
        ]);
        User::factory()->create([
            'email' => 'staff@example.com',
            'password' => 'SecurePassword123',
            'is_admin' => false,
        ]);

        $this->get(route('inventory.index'))
            ->assertRedirect(route('login'));

        $this->post(route('login.store'), [
            'email' => 'staff@example.com',
            'password' => 'SecurePassword123',
        ])->assertSessionHasErrors('email');

        $this->post(route('login.store'), [
            'email' => 'admin@example.com',
            'password' => 'SecurePassword123',
        ])->assertRedirect(route('inventory.index'));

        $this->get(route('inventory.index'))->assertOk();

        $this->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->get(route('inventory.index'))
            ->assertRedirect(route('login'));
    }
}
