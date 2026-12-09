<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AnalyticsEvent extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'event', 'user_id', 'visitor_id', 'session_id', 'path', 'referrer_host', 'source', 'utm_source',
        'utm_medium', 'utm_campaign', 'device', 'bot_name', 'platform', 'properties', 'created_at',
    ];

    protected function casts(): array
    {
        return ['properties' => 'array', 'created_at' => 'datetime'];
    }
}
