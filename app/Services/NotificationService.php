<?php

namespace App\Services;

use App\Models\Admin;
use App\Models\NotificationLog;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

class NotificationService
{
    public function notify(string $event, string $subject, string $message, array $options = []): void
    {
        $channels = $options['channels'] ?? ['mail', 'sms', 'app'];
        $recipientEmail = $options['email'] ?? null;
        $recipientPhone = $options['phone'] ?? null;
        $user = $options['user'] ?? null;

        foreach ($channels as $channel) {
            $this->send($channel, $event, $subject, $message, $recipientEmail, $recipientPhone, $user, $options);
        }
    }

    public function send(string $channel, string $event, string $subject, string $message, ?string $email = null, ?string $phone = null, $user = null, array $options = []): void
    {
        $status = 'pending';
        $response = null;
        $recipient = $channel === 'sms' ? $phone : ($channel === 'mail' ? $email : ($user?->email ?? $email));

        try {
            if ($channel === 'mail') {
                if (! $email) { $status = 'skipped'; $response = 'No email recipient configured.'; }
                elseif (! config('mail.mailers.smtp.host') && ! env('MAIL_HOST')) { $status = 'skipped'; $response = 'MAIL not configured; logged only.'; Log::info('[NotifyMail skipped] '.$subject, compact('email','message','event')); }
                else { Mail::raw($message, function ($m) use ($email, $subject) { $m->to($email)->subject($subject); }); $status = 'sent'; $response = 'Mail sent.'; }
            } elseif ($channel === 'sms') {
                if (! $phone) { $status = 'skipped'; $response = 'No phone recipient configured.'; }
                elseif (! env('SMS_PROVIDER_URL') && ! env('SMS_PROVIDER_KEY')) { $status = 'skipped'; $response = 'SMS provider not configured; logged only.'; Log::info('[NotifySMS skipped] '.$subject, compact('phone','message','event')); }
                else {
                    $url = env('SMS_PROVIDER_URL');
                    $key = env('SMS_PROVIDER_KEY');
                    if ($url && $key) {
                        $payload = ['to'=>$phone,'message'=>$message,'sender'=>env('SMS_SENDER_ID','KhanLedger')];
                        $context = stream_context_create(['http'=>['method'=>'POST','header'=>"Content-Type: application/json\r\nAuthorization: Bearer {$key}\r\n",'content'=>json_encode($payload),'timeout'=>10]]);
                        $res = @file_get_contents($url, false, $context);
                        $status = $res !== false ? 'sent' : 'failed';
                        $response = $res !== false ? substr((string)$res,0,500) : 'SMS gateway request failed.';
                    } else { $status='skipped'; $response='SMS gateway URL/key missing.'; }
                }
            } elseif ($channel === 'app') {
                if ($user instanceof User || $user instanceof Admin) {
                    $user->notify(new \App\Notifications\SystemAlertNotification([
                        'title' => $subject,
                        'message' => $message,
                        'icon' => $options['icon'] ?? 'bell',
                        'url' => $options['url'] ?? route('dashboard'),
                    ]));
                    $status = 'sent';
                    $response = 'In-app notification created.';
                } else {
                    $status = 'skipped';
                    $response = 'No app user to notify.';
                }
            } else {
                $status = 'skipped';
                $response = 'Unknown channel.';
            }
        } catch (\Throwable $e) {
            $status = 'failed';
            $response = $e->getMessage();
            Log::warning('[Notify failed] '.$channel.': '.$e->getMessage());
        }

        try {
            if (Schema::hasTable('notification_logs')) {
                NotificationLog::create([
                    'channel' => $channel,
                    'event' => $event,
                    'recipient' => $recipient,
                    'subject' => $subject,
                    'message' => $message,
                    'status' => $status,
                    'response' => $response,
                    'notifiable_ref_type' => $options['ref_type'] ?? null,
                    'notifiable_ref_id' => $options['ref_id'] ?? null,
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning('[NotifyLog failed] '.$e->getMessage());
        }
    }

    public function notifyUsers(string $event, string $subject, string $message, array $options = []): void
    {
        foreach (User::where('status', 'active')->get() as $user) {
            $this->notify($event, $subject, $message, array_merge($options, [
                'user' => $user,
                'email' => $options['email'] ?? $user->email,
            ]));
        }
    }

    public function notifyAdmins(string $event, string $subject, string $message, array $options = []): void
    {
        foreach (Admin::where('status', 'active')->get() as $admin) {
            $this->notify($event, $subject, $message, array_merge($options, [
                'user' => $admin,
                'email' => $options['email'] ?? $admin->email,
            ]));
        }
    }
}
