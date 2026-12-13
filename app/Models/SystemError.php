<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SystemError extends Model
{
    protected $guarded = [];

    protected $casts = [
        'resolved_at' => 'datetime',
        'occurrences' => 'integer',
        'line' => 'integer',
    ];

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function scopeOpen($query)
    {
        return $query->where('status', 'open');
    }

    public function scopeFixed($query)
    {
        return $query->where('status', 'fixed');
    }

    public function isFixed(): bool
    {
        return $this->status === 'fixed';
    }

    public function shortMessage(int $limit = 120): string
    {
        $message = trim((string) preg_replace('/\s+/', ' ', (string) $this->message));

        return mb_strlen($message) > $limit ? mb_substr($message, 0, $limit).'…' : $message;
    }
}
