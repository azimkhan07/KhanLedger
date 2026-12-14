<?php

namespace Tests\Feature;

use App\Models\Language;
use App\Models\LanguageTranslation;
use App\Models\Admin;
use App\Models\User;
use App\Support\Locales;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LanguageManagementTest extends TestCase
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

    public function test_admin_creates_language_maps_country_and_manages_words(): void
    {
        $admin = $this->superAdmin();
        $countryId = \App\Models\Country::where('code', 'IN')->value('id');

        $this->actingAs($admin, 'admin')->post(route('settings.languages.store'), [
            'code' => 'hi',
            'name' => 'Hindi',
            'native_name' => 'हिन्दी',
            'direction' => 'ltr',
            'countries' => [$countryId],
        ])->assertSessionHasNoErrors();

        $language = Language::where('code', 'hi')->firstOrFail();
        $this->assertTrue($language->countries->contains('code', 'IN'));
        $this->assertContains('hi', Locales::codesForCountry('IN'));
        $this->assertNotContains('hi', Locales::codesForCountry('SA'));

        $this->actingAs($admin, 'admin')->post(route('settings.languages.words.save', $language), [
            'new_key' => 'dashboard',
            'new_value' => 'डैशबोर्ड',
        ])->assertSessionHasNoErrors();

        app()->setLocale('hi');
        $this->assertSame('डैशबोर्ड', __('ui.dashboard'));
    }

    public function test_owner_language_selection_is_filtered_by_selected_country(): void
    {
        $admin = $this->superAdmin();

        $this->actingAs($admin, 'admin')->post(route('settings.users.store'), [
            'name' => 'India Owner',
            'email' => 'india-owner@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'shop_owner',
            'country_code' => 'IN',
            'allowed_locales' => ['en', 'fr', 'ar'],
            'status' => 'active',
        ])->assertSessionHasNoErrors();

        $owner = User::where('email', 'india-owner@example.com')->firstOrFail();

        $this->assertSame(['en', 'fr'], $owner->allowed_locales);
        $this->assertSame(['en', 'fr'], Locales::allowedFor($owner));
    }
}
