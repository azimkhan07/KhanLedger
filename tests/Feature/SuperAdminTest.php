<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SuperAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_management_cannot_create_another_super_admin(): void
    {
        $admin = User::factory()->create([
            'role' => 'super_admin',
            'is_super_admin' => true,
            'status' => 'active',
        ]);

        $this->actingAs($admin)->post(route('settings.users.store'), [
            'name' => 'Second Admin',
            'email' => 'second@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'super_admin',
            'status' => 'active',
        ])->assertSessionHasErrors('role');

        $this->assertSame(1, User::where('is_super_admin', true)->count());
        $this->assertDatabaseMissing('users', ['email' => 'second@example.com']);
    }

    public function test_existing_super_admin_cannot_be_demoted(): void
    {
        $admin = User::factory()->create([
            'role' => 'super_admin',
            'is_super_admin' => true,
            'status' => 'active',
        ]);

        $this->actingAs($admin)->put(route('settings.users.update', $admin), [
            'role' => 'staff',
            'status' => 'inactive',
        ])->assertSessionHas('error');

        $admin->refresh();

        $this->assertTrue($admin->isSuperAdmin());
        $this->assertSame('super_admin', $admin->role);
        $this->assertSame('active', $admin->status);
    }

    public function test_recovery_registration_creates_first_super_admin(): void
    {
        config(['app.super_admin_recovery_token' => 'test-recovery-token']);

        $this->get(route('super-admin.register', ['token' => 'test-recovery-token']))->assertOk();

        $this->post(route('super-admin.register.store'), [
            'token' => 'test-recovery-token',
            'name' => 'Owner',
            'email' => 'owner@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('users', [
            'email' => 'owner@example.com',
            'role' => 'super_admin',
            'is_super_admin' => 1,
        ]);

        $this->get(route('super-admin.register', ['token' => 'test-recovery-token']))
            ->assertRedirect(route('login'));
    }

    public function test_recovery_registration_is_blocked_when_super_admin_exists(): void
    {
        config(['app.super_admin_recovery_token' => 'test-recovery-token']);

        User::factory()->create([
            'role' => 'super_admin',
            'is_super_admin' => true,
            'status' => 'active',
        ]);

        $this->get(route('super-admin.register', ['token' => 'test-recovery-token']))
            ->assertRedirect(route('login'));

        $this->post(route('super-admin.register.store'), [
            'token' => 'test-recovery-token',
            'name' => 'Another Owner',
            'email' => 'another@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('login'));

        $this->assertSame(1, User::where('is_super_admin', true)->count());
        $this->assertDatabaseMissing('users', ['email' => 'another@example.com']);
    }

    public function test_recovery_registration_requires_secret_token(): void
    {
        config(['app.super_admin_recovery_token' => 'test-recovery-token']);

        $this->get(route('super-admin.register'))->assertNotFound();
        $this->get(route('super-admin.register', ['token' => 'wrong-token']))->assertNotFound();

        $this->post(route('super-admin.register.store'), [
            'token' => 'wrong-token',
            'name' => 'Intruder',
            'email' => 'intruder@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertNotFound();

        $this->assertSame(0, User::where('is_super_admin', true)->count());
    }
}
