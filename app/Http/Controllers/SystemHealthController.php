<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\File;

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
}
