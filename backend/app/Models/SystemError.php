<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SystemError extends Model
{
    public const STATUSES = ['open', 'investigating', 'resolved', 'ignored'];

    protected $fillable = [
        'fingerprint', 'level', 'exception_class', 'message', 'file', 'line', 'trace_excerpt', 'last_url',
        'last_method', 'last_request_id', 'last_user_id', 'occurrences', 'status', 'assigned_to',
        'resolution_note', 'first_seen_at', 'last_seen_at', 'resolved_at',
    ];

    protected function casts(): array
    {
        return ['first_seen_at' => 'datetime', 'last_seen_at' => 'datetime', 'resolved_at' => 'datetime'];
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }
}
