<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_application_redirects_guests_to_login(): void
    {
        $this->get('/')->assertRedirect(route('login'));
    }

    public function test_admin_can_log_in_and_view_dashboard(): void
    {
        $user = User::factory()->create([
            'email' => 'test-admin@einvoice.local',
            'password' => bcrypt('secret123'),
        ]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'secret123',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);

        $this->get(route('dashboard'))->assertOk();
    }

    public function test_admin_can_update_profile(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put(route('profile.update'), [
                'name' => 'Updated Admin',
                'email' => 'updated-admin@einvoice.local',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Updated Admin',
            'email' => 'updated-admin@einvoice.local',
        ]);
    }

    public function test_admin_can_update_settings_and_locale(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put(route('settings.update'), [
                'locale' => 'fr',
                'org_id' => '12345',
                'currency' => 'EUR',
                'payment_term' => '30 days',
            ])
            ->assertRedirect();

        $this->assertSame('fr', session('locale'));
        $this->assertSame('fr', $user->fresh()->preferences['locale']);
        $this->get(route('dashboard'))->assertSee('Tableau de bord');
    }

    public function test_admin_can_switch_language(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('language.switch', 'es'))
            ->assertRedirect();

        $this->assertSame('es', session('locale'));
        $this->get(route('dashboard'))->assertSee('Panel');
    }

    public function test_unknown_language_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/language/xx')->assertNotFound();
    }

    public function test_admin_can_view_and_clear_notifications(): void
    {
        $user = User::factory()->create();

        DB::table('notifications')->insert([
            'id' => (string) Str::uuid(),
            'type' => 'App\\Notifications\\SystemNotification',
            'notifiable_type' => User::class,
            'notifiable_id' => $user->id,
            'data' => json_encode([
                'title' => 'Test notification',
                'message' => 'Notification body',
                'url' => '/',
                'icon' => 'bell',
            ]),
            'read_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($user)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Test notification');

        $this->actingAs($user)
            ->post(route('notifications.read-all'))
            ->assertRedirect();

        $this->assertNotNull(DB::table('notifications')->first()->read_at);

        $this->actingAs($user)
            ->post(route('notifications.clear'))
            ->assertRedirect();

        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_search_page_loads(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('search', ['q' => 'test']))
            ->assertOk();
    }

    public function test_accounts_page_lists_seeded_accounts(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('accounting.accounts'))
            ->assertOk()
            ->assertSee('Accounts & Ledgers', false);

        $this->actingAs($user)
            ->getJson(route('accounting.accounts'))
            ->assertOk()
            ->assertJsonCount(11, 'data');
    }

    public function test_admin_can_post_and_audit_accounting_voucher(): void
    {
        $user = User::factory()->create();
        $debitAccount = Account::where('code', '1000')->firstOrFail();
        $creditAccount = Account::where('code', '4000')->firstOrFail();

        $response = $this->actingAs($user)->postJson(route('accounting.vouchers.store'), [
            'voucher_type' => 'Journal',
            'voucher_date' => now()->toDateString(),
            'narration' => 'Test journal voucher',
            'entries' => [
                [
                    'account_id' => $debitAccount->id,
                    'debit' => 250,
                    'credit' => 0,
                    'narration' => 'Debit entry',
                ],
                [
                    'account_id' => $creditAccount->id,
                    'debit' => 0,
                    'credit' => 250,
                    'narration' => 'Credit entry',
                ],
            ],
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.voucher_type', 'Journal')
            ->assertJsonPath('data.total_amount', '250.00');

        $voucherId = $response->json('data.id');

        $this->assertDatabaseHas('vouchers', [
            'id' => $voucherId,
            'total_amount' => 250,
            'audit_status' => 'pending',
        ]);
        $this->assertDatabaseHas('voucher_entries', [
            'voucher_id' => $voucherId,
            'account_id' => $debitAccount->id,
            'debit' => 250,
        ]);

        $this->actingAs($user)->get(route('accounting.vouchers'))->assertOk();
        $this->actingAs($user)->get(route('accounting.vouchers.create'))->assertOk();
        $this->actingAs($user)->get(route('accounting.vouchers.show', $voucherId))->assertOk();
        $this->actingAs($user)->get(route('accounting.vouchers.print', $voucherId))->assertOk();
        $voucherCsv = $this->actingAs($user)
            ->get(route('accounting.vouchers.download', ['id' => $voucherId, 'format' => 'csv']));
        $voucherCsv->assertOk();
        $this->assertStringContainsString('text/csv', $voucherCsv->headers->get('content-type'));

        $voucherPdf = $this->actingAs($user)
            ->get(route('accounting.vouchers.download', ['id' => $voucherId, 'format' => 'pdf']));
        $voucherPdf->assertOk();
        $this->assertStringContainsString('application/pdf', $voucherPdf->headers->get('content-type'));

        $this->actingAs($user)->get(route('accounting.ledger', $debitAccount->id))->assertOk();

        $auditCsv = $this->actingAs($user)
            ->get(route('accounting.audit.download', ['format' => 'csv']));
        $auditCsv->assertOk();
        $this->assertStringContainsString('text/csv', $auditCsv->headers->get('content-type'));

        $auditPdf = $this->actingAs($user)
            ->get(route('accounting.audit.download', ['format' => 'pdf']));
        $auditPdf->assertOk();
        $this->assertStringContainsString('application/pdf', $auditPdf->headers->get('content-type'));

        $this->actingAs($user)
            ->postJson(route('accounting.vouchers.audit', $voucherId))
            ->assertOk()
            ->assertJsonPath('data.audit_status', 'sent');

        $this->assertDatabaseHas('vouchers', [
            'id' => $voucherId,
            'audit_status' => 'sent',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'auditable_type' => Voucher::class,
            'auditable_id' => $voucherId,
            'action' => 'sent_for_audit',
        ]);
    }
}
