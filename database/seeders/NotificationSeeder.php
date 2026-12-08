<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class NotificationSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::where('email', 'admin@einvoice.local')->first();

        if (! $user || $user->notifications()->exists()) {
            return;
        }

        $items = [
            [
                'title' => 'Welcome to KhanLedger',
                'message' => 'Your admin account is ready. Explore the dashboard to get started.',
                'url' => '/',
                'icon' => 'bell',
                'minutes_ago' => 2,
            ],
            [
                'title' => 'Invoice module ready',
                'message' => 'You can now create and review invoices from the Invoice menu.',
                'url' => '/invoice/invoice_list',
                'icon' => 'file-text',
                'minutes_ago' => 15,
            ],
            [
                'title' => 'Customer module ready',
                'message' => 'Add customers with multiple sites and view their details.',
                'url' => '/customer/customer_list',
                'icon' => 'users',
                'minutes_ago' => 60,
            ],
            [
                'title' => 'Payments enabled',
                'message' => 'Record payments against invoices and review them from the Payment menu.',
                'url' => '/payment/payment_list',
                'icon' => 'dollar-sign',
                'minutes_ago' => 180,
            ],
            [
                'title' => 'Sales orders enabled',
                'message' => 'Create sales orders with product lines and automatic totals.',
                'url' => '/salesorder/sales_order_list',
                'icon' => 'clipboard',
                'minutes_ago' => 300,
            ],
        ];

        foreach ($items as $item) {
            DB::table('notifications')->insert([
                'id' => (string) Str::uuid(),
                'type' => 'App\\Notifications\\SystemNotification',
                'notifiable_type' => User::class,
                'notifiable_id' => $user->id,
                'data' => json_encode([
                    'title' => $item['title'],
                    'message' => $item['message'],
                    'url' => $item['url'],
                    'icon' => $item['icon'],
                ]),
                'read_at' => null,
                'created_at' => now()->subMinutes($item['minutes_ago']),
                'updated_at' => now()->subMinutes($item['minutes_ago']),
            ]);
        }
    }
}
