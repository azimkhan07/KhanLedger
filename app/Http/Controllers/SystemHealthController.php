<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\CountryConfig;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

class SystemHealthController extends Controller
{
    public function errors()
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);
        $log = storage_path('logs/laravel.log');
        $content = '';
        if (File::exists($log)) {
            $size = File::size($log);
            $content = $size > 200000 ? File::get($log, false, null, $size - 200000) : File::get($log);
        }
        $lines = collect(preg_split("/\r?\n/", (string)$content))->filter()->take(-400)->values();
        return view('settings.errors', ['lines' => $lines, 'logPath' => $log, 'exists' => File::exists($log)]);
    }

    public function clearErrors()
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);
        $log = storage_path('logs/laravel.log');
        if (File::exists($log)) File::put($log, '');
        return back()->with('success', 'Log cleared.');
    }

    public function auditLogs()
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);
        $logs = Schema::hasTable('audit_logs')
            ? AuditLog::with('user')->orderByDesc('id')->limit(300)->get()
            : collect();
        return view('settings.audit-logs', compact('logs'));
    }

    public function backupConfig()
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);
        $payload = [
            'generated_at' => now()->toIso8601String(),
            'app_name' => AppSetting::getValue('app_name', config('app.name')),
            'app_logo' => AppSetting::getValue('app_logo'),
            'module_visibility' => AppSetting::getValue('module_visibility', []),
            'active_countries' => AppSetting::getValue('active_countries', []),
            'custom_countries' => AppSetting::getValue('custom_countries', []),
            'countries_effective' => CountryConfig::all(),
            'users' => User::select('id','name','email','role','is_super_admin','status','permissions','preferences')->get(),
        ];
        $name = 'khanledger-config-backup-'.now()->format('Ymd-His').'.json';
        return response()->streamDownload(function () use ($payload) {
            echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }, $name, ['Content-Type' => 'application/json']);
    }
}
