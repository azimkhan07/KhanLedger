<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SuperAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_management_cannot_create_another_super_admin(): void
    {
        $admin = Admin::create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => 'password123',
            'is_super_admin' => true,
            'status' => 'active',
        ]);

        $this->actingAs($admin, 'admin')->post(route('settings.users.store'), [
            'name' => 'Second Admin',
            'email' => 'second@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'super_admin',
            'status' => 'active',
        ])->assertSessionHasErrors('role');

        $this->assertSame(1, Admin::where('is_super_admin', true)->count());
        $this->assertDatabaseMissing('users', ['email' => 'second@example.com']);
    }

    public function test_existing_super_admin_cannot_be_demoted(): void
    {
        $admin = Admin::create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => 'password123',
            'is_super_admin' => true,
            'status' => 'active',
        ]);

        $this->actingAs($admin, 'admin')->put(route('settings.users.update', $admin), [
            'role' => 'staff',
            'status' => 'inactive',
        ])->assertStatus(404);

        $admin->refresh();
        $this->assertTrue($admin->isSuperAdmin());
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

        $this->assertDatabaseHas('admins', [
            'email' => 'owner@example.com',
            'is_super_admin' => 1,
        ]);

        $this->get(route('super-admin.register', ['token' => 'test-recovery-token']))
            ->assertRedirect(route('login'));
    }

    public function test_recovery_registration_is_blocked_when_super_admin_exists(): void
    {
        config(['app.super_admin_recovery_token' => 'test-recovery-token']);

        Admin::create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => 'password123',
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

        $this->assertSame(1, Admin::where('is_super_admin', true)->count());
        $this->assertDatabaseMissing('admins', ['email' => 'another@example.com']);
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

        $this->assertSame(0, Admin::where('is_super_admin', true)->count());
    }
}
