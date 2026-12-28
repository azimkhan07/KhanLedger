<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\User;
use App\Support\Access;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SmokeTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Every client-facing GET page should render without errors for a staff user.
     */
    public function test_all_client_pages_render_for_staff_user(): void
    {
        $user = User::factory()->create(['role' => 'admin', 'status' => 'active']);

        $routes = [
            'dashboard',
            'search',
            'notifications.index',
            'customer.index',
            'customer.create',
            'supplier.index',
            'supplier.create',
            'invoice.index',
            'invoice.approvals',
            'invoice.create',
            'payment.index',
            'payment.create',
            'sales-order.index',
            'sales-order.create',
            'inventory.index',
            'returns.index',
            'accounting.accounts',
            'accounting.vouchers',
            'accounting.vouchers.create',
            'accounting.notes.index',
            'accounting.notes.create',
            'accounting.bills.index',
            'accounting.bills.create',
            'accounting.trial-balance',
            'accounting.day-book',
            'accounting.profit-loss',
            'accounting.balance-sheet',
            'accounting.party-ledger',
            'accounting.cash-book',
            'accounting.tax-report',
            'accounting.customer-balances',
        ];

        foreach ($routes as $name) {
            $this->actingAs($user)
                ->get(route($name))
                ->assertOk();
        }
    }

    /**
     * Super-admin system pages should render.
     */
    public function test_all_super_admin_pages_render(): void
    {
        $user = Admin::create([
            'name' => 'Super Admin',
            'email' => 'admin'.uniqid().'@example.com',
            'password' => 'password123',
            'is_super_admin' => true,
            'status' => 'active',
        ]);

        foreach (['settings.edit', 'settings.users.index', 'settings.errors', 'settings.audit'] as $name) {
            $this->actingAs($user)
                ->get(route($name))
                ->assertOk();
        }
    }

    public function test_super_admin_cannot_open_client_business_modules(): void
    {
        $user = Admin::create([
            'name' => 'Super Admin',
            'email' => 'admin'.uniqid().'@example.com',
            'password' => 'password123',
            'is_super_admin' => true,
            'status' => 'active',
        ]);

        $this->actingAs($user)->get(route('customer.index'))->assertForbidden();
        $this->actingAs($user)->get(route('invoice.index'))->assertForbidden();
    }

    public function test_staff_can_only_open_granted_modules(): void
    {
        $permissions = array_fill_keys(array_keys(Access::MODULES), false);
        $permissions['dashboard'] = true;

        $staff = User::factory()->create([
            'role' => 'staff',
            'status' => 'active',
            'permissions' => $permissions,
        ]);

        $this->actingAs($staff)->get(route('dashboard'))->assertOk();
        $this->actingAs($staff)->get(route('customer.index'))->assertForbidden();
        $this->actingAs($staff)->get(route('invoice.index'))->assertForbidden();
        $this->actingAs($staff)->get(route('accounting.accounts'))->assertForbidden();

        $this->actingAs($staff)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee(route('customer.index'), false)
            ->assertDontSee(route('invoice.index'), false)
            ->assertDontSee(route('payment.index'), false)
            ->assertDontSee(route('settings.edit'), false);

        $staff->update([
            'permissions' => array_merge($permissions, ['customers' => true]),
        ]);

        $this->actingAs($staff)->get(route('customer.index'))->assertOk();
        $this->actingAs($staff)->get(route('invoice.index'))->assertForbidden();
    }

    public function test_inactive_user_is_blocked_after_login(): void
    {
        $user = User::factory()->create(['status' => 'inactive']);

        $this->actingAs($user)->get(route('dashboard'))->assertForbidden();
    }
}
