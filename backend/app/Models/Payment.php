<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Str;

class Payment extends Model
{
    protected $fillable = [
        'payable_type', 'payable_id', 'user_id', 'gateway', 'gateway_order_id', 'gateway_payment_id',
        'amount', 'currency', 'status', 'purpose', 'gateway_response', 'failure_reason', 'paid_at',
    ];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'gateway_response' => 'array', 'paid_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::creating(function (Payment $p) {
            $p->uuid ??= (string) Str::uuid();
        });
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function payable(): MorphTo
    {
        return $this->morphTo();
    }

    /** Amount in the currency's smallest unit (paise / cents). */
    public function minorAmount(): int
    {
        return (int) round(((float) $this->amount) * 100);
    }
}
