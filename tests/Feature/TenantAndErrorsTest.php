<?php

namespace Tests\Feature;

use App\Models\SystemError;
use App\Models\Admin;
use App\Models\User;
use App\Support\ErrorLogger;
use App\Support\Locales;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TenantAndErrorsTest extends TestCase
{
    use RefreshDatabase;

    private function superAdmin(): Admin
    {
        return Admin::create([
            'name' => 'Super Admin',
            'email' => 'admin'.uniqid().'@example.com',
            'password' => 'password123',
            'is_super_admin' => true,
            'status' => 'active',
        ]);
    }

    private function shopOwner(string $country = 'SA'): User
    {
        return User::factory()->create([
            'role' => 'shop_owner',
            'is_super_admin' => false,
            'status' => 'active',
            'country_code' => $country,
            'preferences' => ['country_code' => $country, 'currency' => 'SAR', 'locale' => 'en'],
        ]);
    }

    public function test_super_admin_creates_shop_owner_with_country_and_arabic_languages(): void
    {
        $this->actingAs($this->superAdmin(), 'admin')->post(route('settings.users.store'), [
            'name' => 'Saudi Owner',
            'email' => 'sa-owner@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'shop_owner',
            'country_code' => 'SA',
            'status' => 'active',
        ])->assertSessionHasNoErrors();

        $owner = User::where('email', 'sa-owner@example.com')->firstOrFail();

        $this->assertSame('shop_owner', $owner->role);
        $this->assertSame('SA', $owner->country_code);
        $this->assertNull($owner->owner_id);
        $this->assertSame(['en', 'ar'], Locales::allowedFor($owner));
        $this->assertSame(['en', 'ar'], array_keys(Locales::optionsFor($owner)));
    }

    public function test_super_admin_cannot_create_staff(): void
    {
        $this->actingAs($this->superAdmin(), 'admin')->post(route('settings.users.store'), [
            'name' => 'Sneaky Staff',
            'email' => 'sneaky@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'staff',
            'status' => 'active',
        ])->assertSessionHasErrors('role');

        $this->assertDatabaseMissing('users', ['email' => 'sneaky@example.com']);
    }

    public function test_shop_owner_creates_staff_inheriting_country_and_arabic_languages(): void
    {
        $owner = $this->shopOwner('SA');

        $this->actingAs($owner)->post(route('settings.users.store'), [
            'name' => 'Arabic Staff',
            'email' => 'staff@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'staff',
            'status' => 'active',
            'permissions' => ['dashboard' => 1, 'customers' => 1],
        ])->assertSessionHasNoErrors();

        $staff = User::where('email', 'staff@example.com')->firstOrFail();

        $this->assertSame('staff', $staff->role);
        $this->assertSame($owner->id, $staff->owner_id);
        $this->assertSame('SA', $staff->country_code);
        $this->assertSame(['en', 'ar'], Locales::allowedFor($staff));
        $this->assertTrue($staff->permissions['customers']);
        $this->assertFalse($staff->permissions['users']);
    }

    public function test_shop_owner_cannot_manage_another_owner_staff(): void
    {
        $ownerA = $this->shopOwner();
        $ownerB = $this->shopOwner('AE');

        $staff = User::factory()->create([
            'role' => 'staff',
            'owner_id' => $ownerB->id,
            'country_code' => 'AE',
            'status' => 'active',
        ]);

        $this->actingAs($ownerA)
            ->put(route('settings.users.update', $staff), ['status' => 'inactive'])
            ->assertForbidden();
    }

    public function test_owner_can_update_staff_password_and_super_admin_can_reset_owner_password(): void
    {
        $owner = $this->shopOwner('SA');
        $staff = User::factory()->create([
            'role' => 'staff',
            'owner_id' => $owner->id,
            'country_code' => 'SA',
            'status' => 'active',
        ]);
        $otherOwner = $this->shopOwner('AE');
        $otherStaff = User::factory()->create([
            'role' => 'staff',
            'owner_id' => $otherOwner->id,
            'country_code' => 'AE',
            'status' => 'active',
        ]);

        $this->actingAs($owner)->put(route('settings.users.password', $staff), [
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ])->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('newpassword123', $staff->fresh()->password));

        $this->actingAs($owner)->put(route('settings.users.password', $otherStaff), [
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ])->assertForbidden();

        $admin = $this->superAdmin();

        $this->actingAs($admin, 'admin')->put(route('settings.users.password', $owner), [
            'password' => 'ownerpass123',
            'password_confirmation' => 'ownerpass123',
        ])->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('ownerpass123', $owner->fresh()->password));

        $this->actingAs($admin, 'admin')->put(route('settings.users.password', $staff), [
            'password' => 'nope12345',
            'password_confirmation' => 'nope12345',
        ])->assertForbidden();
    }

    public function test_runtime_errors_are_captured_and_marked_fixed_with_owner_notification(): void
    {
        $admin = $this->superAdmin();
        $owner = $this->shopOwner('AE');

        ErrorLogger::capture(new \RuntimeException('Something exploded badly'));

        $error = SystemError::firstOrFail();
        $this->assertSame('open', $error->status);
        $this->assertSame(1, $error->occurrences);

        $this->actingAs($admin, 'admin')->post(route('settings.errors.fix', $error), [
            'resolution_note' => 'Patched the code',
        ])->assertSessionHasNoErrors();

        $error->refresh();
        $this->assertSame('fixed', $error->status);
        $this->assertSame($admin->id, $error->resolved_by);

        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $owner->id,
            'notifiable_type' => User::class,
        ]);
        $this->assertDatabaseHas('notification_logs', ['event' => 'system_error.fixed']);
    }

    public function test_fixed_errors_report_renders_and_exports(): void
    {
        $admin = $this->superAdmin();

        SystemError::create([
            'fingerprint' => hash('sha256', 'x'),
            'class' => \RuntimeException::class,
            'message' => 'A fixed error',
            'file' => __FILE__,
            'line' => 10,
            'occurrences' => 3,
            'status' => 'fixed',
            'resolved_by' => $admin->id,
            'resolved_at' => now(),
            'resolution_note' => 'Done',
        ]);

        $this->actingAs($admin, 'admin')->get(route('settings.errors.report'))->assertOk()->assertSee('Fixed Errors Report');
        $this->actingAs($admin, 'admin')->get(route('settings.errors.report.export', ['format' => 'xls']))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.ms-excel; charset=UTF-8');
        $this->actingAs($admin, 'admin')->get(route('settings.errors.report.export', ['format' => 'pdf']))
            ->assertOk();
    }
}
