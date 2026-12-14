<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\AuditLog;
use App\Models\Country;
use App\Models\SystemError;
use App\Models\User;
use App\Services\NotificationService;
use App\Support\CountryConfig;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

class SystemHealthController extends Controller
{
    public function __construct(private NotificationService $notifier) {}

    public function errors(Request $request)
    {
        $this->authorizeSuperAdmin();

        $status = in_array($request->query('status'), ['open', 'fixed', 'all'], true)
            ? $request->query('status')
            : 'open';

        $errorLogs = SystemError::query()
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->orderByDesc('updated_at')
            ->paginate(20)
            ->withQueryString();

        $counts = [
            'open' => SystemError::open()->count(),
            'fixed' => SystemError::fixed()->count(),
            'total' => SystemError::count(),
        ];

        [$lines, $logPath, $exists] = $this->rawLogTail();

        return view('settings.errors', compact('errorLogs', 'counts', 'status', 'lines', 'logPath', 'exists'));
    }

    public function markFixed(Request $request, SystemError $error)
    {
        $this->authorizeSuperAdmin();

        $data = $request->validate([
            'resolution_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $wasOpen = ! $error->isFixed();

        $error->forceFill([
            'status' => 'fixed',
            'resolved_by' => $request->user()->id,
            'resolved_at' => now(),
            'resolution_note' => $data['resolution_note'] ?? $error->resolution_note,
        ])->save();

        if ($wasOpen) {
            $this->notifyOwnersOfFix($error);
        }

        return back()->with('success', 'Error #'.$error->id.' marked as fixed and shop owners notified.');
    }

    public function reopen(SystemError $error)
    {
        $this->authorizeSuperAdmin();

        $error->forceFill([
            'status' => 'open',
            'resolved_by' => null,
            'resolved_at' => null,
        ])->save();

        return back()->with('success', 'Error #'.$error->id.' reopened.');
    }

    public function report(Request $request)
    {
        $this->authorizeSuperAdmin();

        [$from, $to] = $this->reportRange($request);

        $errors = $this->fixedErrorsQuery($from, $to)->get();

        $summary = [
            'fixed' => $errors->count(),
            'occurrences' => (int) $errors->sum('occurrences'),
            'from' => $from,
            'to' => $to,
        ];

        return view('settings.errors-report', compact('errors', 'summary'));
    }

    public function exportReport(Request $request)
    {
        $this->authorizeSuperAdmin();

        [$from, $to] = $this->reportRange($request);

        $errors = $this->fixedErrorsQuery($from, $to)->get();

        $summary = [
            'fixed' => $errors->count(),
            'occurrences' => (int) $errors->sum('occurrences'),
            'from' => $from,
            'to' => $to,
        ];

        $format = strtolower((string) $request->query('format', 'pdf'));
        $stamp = now()->format('Ymd-His');

        if ($format === 'xls' || $format === 'excel') {
            $html = view('settings.errors-report-xls', compact('errors', 'summary'))->render();

            return response($html, 200, [
                'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="errors-fixed-report-'.$stamp.'.xls"',
                'Cache-Control' => 'max-age=0',
            ]);
        }

        return Pdf::loadView('settings.errors-report-pdf', compact('errors', 'summary'))
            ->setPaper('a4', 'landscape')
            ->download('errors-fixed-report-'.$stamp.'.pdf');
    }

    public function clearErrors()
    {
        $this->authorizeSuperAdmin();

        $log = storage_path('logs/laravel.log');
        if (File::exists($log)) {
            File::put($log, '');
        }

        return back()->with('success', 'Log cleared.');
    }

    public function auditLogs()
    {
        $this->authorizeSuperAdmin();

        $logs = Schema::hasTable('audit_logs')
            ? AuditLog::with('user')->orderByDesc('id')->limit(300)->get()
            : collect();

        return view('settings.audit-logs', compact('logs'));
    }

    public function backupConfig()
    {
        $this->authorizeSuperAdmin();

        $payload = [
            'generated_at' => now()->toIso8601String(),
            'app_name' => AppSetting::getValue('app_name', config('app.name')),
            'app_logo' => AppSetting::getValue('app_logo'),
            'module_visibility' => AppSetting::getValue('module_visibility', []),
            'countries' => Country::query()->orderBy('sort_order')->get()->toArray(),
            'countries_effective' => CountryConfig::all(),
            'languages' => \App\Models\Language::query()->orderBy('sort_order')->get()->toArray(),
            'country_languages' => \Illuminate\Support\Facades\DB::table('country_language')->get()->toArray(),
            'language_translations' => \App\Models\LanguageTranslation::query()->get()->toArray(),
            'users' => User::select('id', 'name', 'email', 'role', 'country_code', 'owner_id', 'is_super_admin', 'status', 'permissions', 'preferences', 'allowed_locales')->get(),
            'admins' => \App\Models\Admin::select('id','name','email','is_super_admin','status','preferences','created_at')->get(),
        ];
        $name = 'khanledger-config-backup-'.now()->format('Ymd-His').'.json';

        return response()->streamDownload(function () use ($payload) {
            echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }, $name, ['Content-Type' => 'application/json']);
    }

    private function authorizeSuperAdmin(): void
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);
    }

    private function fixedErrorsQuery($from, $to)
    {
        return SystemError::query()
            ->fixed()
            ->with(['resolver', 'reporter'])
            ->when($from, fn ($q) => $q->where('resolved_at', '>=', $from->startOfDay()))
            ->when($to, fn ($q) => $q->where('resolved_at', '<=', $to->endOfDay()))
            ->orderByDesc('resolved_at');
    }

    private function reportRange(Request $request): array
    {
        $from = $request->filled('from') ? Carbon::parse($request->query('from')) : null;
        $to = $request->filled('to') ? Carbon::parse($request->query('to')) : null;

        return [$from, $to];
    }

    private function notifyOwnersOfFix(SystemError $error): void
    {
        $owners = User::query()
            ->where('role', 'shop_owner')
            ->where('status', 'active')
            ->where('is_super_admin', false)
            ->get();

        $subject = 'System issue fixed (Ref #'.$error->id.')';
        $message = 'A reported system issue has been fixed: '.$error->shortMessage(160)
            .' You can continue using the system normally. Thank you for your patience.';

        foreach ($owners as $owner) {
            $this->notifier->notify('system_error.fixed', $subject, $message, [
                'channels' => ['app', 'mail'],
                'user' => $owner,
                'email' => $owner->email,
                'icon' => 'check-circle',
                'url' => route('notifications.index'),
                'ref_type' => SystemError::class,
                'ref_id' => $error->id,
            ]);
        }
    }

    private function rawLogTail(): array
    {
        $log = storage_path('logs/laravel.log');
        $content = '';

        if (File::exists($log)) {
            $size = File::size($log);
            $content = $size > 120000 ? File::get($log, false, null, $size - 120000) : File::get($log);
        }

        $lines = collect(preg_split("/\r?\n/", (string) $content))->filter()->take(-150)->values();

        return [$lines, $log, File::exists($log)];
    }
}
