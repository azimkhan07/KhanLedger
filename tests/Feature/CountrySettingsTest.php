<?php

namespace Tests\Feature;

use App\Models\Country;
use App\Models\Admin;
use App\Models\User;
use App\Support\CountryConfig;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CountrySettingsTest extends TestCase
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

    public function test_super_admin_can_add_and_update_country_in_database(): void
    {
        $admin = $this->superAdmin();

        $this->actingAs($admin, 'admin')->post(route('settings.countries.store'), [
            'code' => 'NG',
            'name' => 'Nigeria',
            'currency' => 'NGN',
            'tax_mode' => 'vat',
            'tax_rate_label' => 'VAT Rate %',
            'tax_id_label' => 'TIN',
            'tax_no_label' => 'Tax ID',
            'business_id_label' => 'RC Number',
            'bank_code_label' => 'SWIFT',
            'bank_account_label' => 'Account No.',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('countries', [
            'code' => 'NG',
            'name' => 'Nigeria',
            'currency' => 'NGN',
            'active' => 1,
        ]);
        $this->assertArrayHasKey('NG', CountryConfig::active());

        $this->actingAs($admin, 'admin')->post(route('settings.countries.store'), [
            'code' => 'NG',
            'name' => 'Federal Republic of Nigeria',
            'currency' => 'NGN',
            'tax_mode' => 'vat',
            'tax_rate_label' => 'VAT Rate %',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('countries', [
            'code' => 'NG',
            'name' => 'Federal Republic of Nigeria',
        ]);
        $this->assertDatabaseCount('countries', 8);
    }

    public function test_active_country_toggle_is_stored_on_countries_table(): void
    {
        $admin = $this->superAdmin();

        $this->actingAs($admin, 'admin')->put(route('settings.countries.active'), [
            'active_countries' => ['SA', 'OTHER'],
        ])->assertSessionHasNoErrors();

        $this->assertTrue((bool) Country::query()->where('code', 'SA')->value('active'));
        $this->assertFalse((bool) Country::query()->where('code', 'AE')->value('active'));
        $this->assertTrue((bool) Country::query()->where('code', 'OTHER')->value('active'));

        $this->assertArrayHasKey('SA', CountryConfig::active());
        $this->assertArrayNotHasKey('AE', CountryConfig::active());
    }

    public function test_country_in_use_cannot_be_removed_but_unused_can(): void
    {
        $admin = $this->superAdmin();

        User::factory()->create([
            'role' => 'shop_owner',
            'country_code' => 'SA',
            'status' => 'active',
        ]);

        $this->actingAs($admin, 'admin')
            ->delete(route('settings.countries.destroy', 'SA'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('countries', ['code' => 'SA']);

        Country::query()->create([
            'code' => 'ZZ',
            'name' => 'Testland',
            'currency' => 'ZZD',
            'tax_mode' => 'vat',
            'active' => true,
        ]);

        $this->actingAs($admin, 'admin')
            ->delete(route('settings.countries.destroy', 'ZZ'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('countries', ['code' => 'ZZ']);
    }

    public function test_new_database_country_can_be_assigned_to_shop_owner(): void
    {
        $admin = $this->superAdmin();

        Country::query()->create([
            'code' => 'NG',
            'name' => 'Nigeria',
            'currency' => 'NGN',
            'tax_mode' => 'vat',
            'active' => true,
        ]);

        $this->actingAs($admin, 'admin')->post(route('settings.users.store'), [
            'name' => 'Lagos Owner',
            'email' => 'lagos@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'shop_owner',
            'country_code' => 'NG',
            'status' => 'active',
        ])->assertSessionHasNoErrors();

        $owner = User::query()->where('email', 'lagos@example.com')->firstOrFail();

        $this->assertSame('NG', $owner->country_code);
        $this->assertSame('NGN', CountryConfig::get('NG')['currency']);
    }
}
