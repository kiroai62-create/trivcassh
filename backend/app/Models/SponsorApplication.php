<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class SponsorApplication extends Model
{
    use SoftDeletes;

    public const TYPES = ['listing', 'sponsorship'];

    public const STATUSES = ['draft', 'submitted', 'under_review', 'approved', 'rejected'];

    public const PAYMENT_STATUSES = ['unpaid', 'pending', 'paid', 'failed', 'refunded', 'waived'];

    protected $fillable = [
        'user_id', 'type', 'category', 'business_name', 'contact_name', 'email', 'phone', 'website',
        'city', 'country', 'description', 'details', 'fee_amount', 'fee_currency', 'payment_status',
        'status', 'reviewed_by', 'review_note', 'submitted_at', 'reviewed_at', 'accepted_terms',
        'terms_version', 'ip_address',
    ];

    protected function casts(): array
    {
        return [
            'details' => 'array',
            'fee_amount' => 'decimal:2',
            'accepted_terms' => 'boolean',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (SponsorApplication $a) {
            $a->uuid ??= (string) Str::uuid();
        });
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function payments(): MorphMany
    {
        return $this->morphMany(Payment::class, 'payable');
    }

    public function listings(): HasMany
    {
        return $this->hasMany(SponsoredListing::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function isPaid(): bool
    {
        return in_array($this->payment_status, ['paid', 'waived'], true);
    }

    public function needsPayment(): bool
    {
        return (float) $this->fee_amount > 0 && ! $this->isPaid();
    }
}
