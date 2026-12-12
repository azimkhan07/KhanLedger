<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;

class Avatar
{
    public const DEFAULT = 'assets/img/profiles/avatar-01.jpg';

    /**
     * Store an uploaded avatar inside public/assets/img/profiles and return
     * the relative asset path (e.g. assets/img/profiles/user-....png).
     */
    public static function store(UploadedFile $file): string
    {
        $ext = strtolower($file->getClientOriginalExtension() ?: 'png');
        if (! in_array($ext, ['png', 'jpg', 'jpeg', 'webp', 'gif'], true)) {
            $ext = 'png';
        }

        $dir = public_path('assets/img/profiles');
        if (! is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        $name = 'user-'.date('YmdHis').'-'.bin2hex(random_bytes(4)).'.'.$ext;
        $file->move($dir, $name);

        return 'assets/img/profiles/'.$name;
    }
}
