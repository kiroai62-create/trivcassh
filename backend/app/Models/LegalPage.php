<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class LegalPage extends Model
{
    protected $fillable = ['slug', 'title', 'summary', 'body', 'version', 'effective_at', 'is_published', 'updated_by'];

    protected function casts(): array
    {
        return ['effective_at' => 'date', 'is_published' => 'boolean'];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * Render Markdown. Business placeholders like {{legal_name}} are filled from
     * admin Settings so the same text stays correct when company details change.
     */
    public function bodyHtml(): string
    {
        return Str::markdown($this->fillPlaceholders($this->body ?? ''), ['html_input' => 'strip', 'allow_unsafe_links' => false]);
    }

    public function summaryText(): string
    {
        return $this->fillPlaceholders((string) $this->summary);
    }

    public function fillPlaceholders(string $text): string
    {
        $vars = [
            '{{site_name}}' => (string) (Setting::get('site.name') ?: config('app.name')),
            '{{domain}}' => (string) (Setting::get('site.domain') ?: 'trivcash.com'),
            '{{legal_name}}' => (string) (Setting::get('business.legal_name') ?: '[Registered company name]'),
            '{{address}}' => (string) (Setting::get('business.address') ?: '[Registered office address]'),
            '{{support_email}}' => (string) (Setting::get('site.support_email') ?: 'support@trivcash.com'),
            '{{grievance_name}}' => (string) (Setting::get('grievance.officer_name') ?: '[Grievance Officer name]'),
            '{{grievance_email}}' => (string) (Setting::get('grievance.officer_email') ?: 'grievance@trivcash.com'),
            '{{sponsor_fee}}' => (string) (Setting::get('sponsor.fee_currency') ?: 'USD').' '.number_format((float) (Setting::get('sponsor.fee_amount') ?? 9), 2),
            '{{hold_days}}' => (string) (Setting::get('cashback.hold_days') ?? config('tripcash.cashback.hold_days', 30)),
            '{{min_withdrawal}}' => (string) (Setting::get('cashback.min_withdrawal') ?? config('tripcash.cashback.min_withdrawal', 500)),
        ];

        return strtr($text, $vars);
    }
}
