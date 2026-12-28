<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('countries', function (Blueprint $table) {
            $table->id();
            $table->string('code', 10)->unique();
            $table->string('name');
            $table->string('currency', 10)->nullable();
            $table->string('financial_year_start', 5)->default('01-01')->after('currency');
            $table->string('tax_mode', 20)->default('vat');
            $table->string('tax_rate_label')->nullable();
            $table->string('tax_id_label')->nullable();
            $table->string('tax_no_label')->nullable();
            $table->string('business_id_label')->nullable();
            $table->string('bank_code_label')->nullable();
            $table->string('bank_account_label')->nullable();
            $table->string('flag')->nullable();
            $table->json('tax_components')->nullable();
            $table->boolean('active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        $base = config('countries', []);
        $custom = [];
        $activeCodes = null;

        if (Schema::hasTable('app_settings')) {
            $settings = DB::table('app_settings')
                ->whereIn('key', ['custom_countries', 'active_countries'])
                ->get()
                ->keyBy('key');

            if (isset($settings['custom_countries'])) {
                $decoded = json_decode((string) $settings['custom_countries']->value, true);
                $custom = is_array($decoded) ? $decoded : [];
            }

            if (isset($settings['active_countries'])) {
                $decoded = json_decode((string) $settings['active_countries']->value, true);
                $activeCodes = is_array($decoded)
                    ? array_map('strtoupper', $decoded)
                    : null;
            }
        }

        $merged = array_merge($base, $custom);
        $now = now();
        $order = 0;

        foreach ($merged as $code => $cfg) {
            $code = strtoupper((string) $code);
            $components = $cfg['tax_components'] ?? null;

            if (! is_array($components)) {
                $components = [['key' => 'vat', 'label' => $cfg['tax_rate_label'] ?? 'Tax %']];
            }

            DB::table('countries')->updateOrInsert(
                ['code' => $code],
                [
                    'name' => $cfg['name'] ?? $code,
                    'currency' => $cfg['currency'] ?? 'USD',
                    'financial_year_start' => $cfg['financial_year_start'] ?? '01-01',
                    'tax_mode' => $cfg['tax_mode'] ?? 'vat',
                    'tax_rate_label' => $cfg['tax_rate_label'] ?? 'Tax Rate %',
                    'tax_id_label' => $cfg['tax_id_label'] ?? 'Tax ID',
                    'tax_no_label' => $cfg['tax_no_label'] ?? 'Tax Registration No.',
                    'business_id_label' => $cfg['business_id_label'] ?? 'Business Registration No.',
                    'bank_code_label' => $cfg['bank_code_label'] ?? 'SWIFT / Bank Code',
                    'bank_account_label' => $cfg['bank_account_label'] ?? 'IBAN / Account No.',
                    'flag' => $cfg['flag'] ?? strtolower($code).'.png',
                    'tax_components' => json_encode($components),
                    'active' => $code === 'OTHER'
                        ? true
                        : ($activeCodes === null || in_array($code, $activeCodes, true)),
                    'sort_order' => $order++,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('countries');
    }
};
