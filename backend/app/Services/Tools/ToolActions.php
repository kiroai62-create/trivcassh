<?php

namespace App\Services\Tools;

use App\Models\ContactMessage;
use App\Services\Search\PartnerLinkService;
use App\Services\Sponsor\SponsoredListingService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Shared tool actions used by both the web pages and the API: validating a tool's
 * form from its field definitions, partner links and concierge requests.
 */
class ToolActions
{
    public function __construct(
        private readonly PartnerLinkService $links,
        private readonly SponsoredListingService $sponsored,
    ) {}

    /** Laravel rules generated from the tool's field definitions. */
    public function rules(array $tool, string $prefix = ''): array
    {
        $rules = [];
        foreach ((array) $tool['fields'] as $f) {
            $r = [$f['required'] ? 'required' : 'nullable'];
            switch ($f['type']) {
                case 'number':
                    $r[] = 'numeric';
                    if ($f['min'] !== null) {
                        $r[] = 'min:'.$f['min'];
                    }
                    if ($f['max'] !== null) {
                        $r[] = 'max:'.$f['max'];
                    }
                    break;
                case 'date':
                    $r[] = 'date';
                    break;
                case 'select':
                    $r[] = 'string';
                    if ($f['options']) {
                        $r[] = 'in:'.implode(',', array_column($f['options'], 'value'));
                    }
                    break;
                default:
                    $r[] = 'string';
                    $r[] = 'max:200';
            }
            if ($f['pattern']) {
                $r[] = 'regex:/^(?:'.str_replace('/', '\/', $f['pattern']).')$/';
            }
            $rules[$prefix.$f['key']] = $r;
        }

        return $rules;
    }

    /** Normalise values used in partner URL templates (e.g. "ai 101" → "AI101"). */
    public function templateVars(array $vars): array
    {
        $out = [];
        foreach ($vars as $k => $v) {
            if (! is_scalar($v)) {
                continue;
            }
            $v = trim((string) $v);
            $out[$k] = match ($k) {
                'flight' => strtoupper(str_replace(' ', '', $v)),
                'pnr', 'train' => preg_replace('/\D/', '', $v),
                'airport' => strtoupper($v),
                default => $v,
            };
        }

        return $out;
    }

    public function partners(array $tool, array $vars): array
    {
        if (! $tool['partner_category']) {
            return ['partners' => [], 'sponsored' => []];
        }
        $vars = $this->templateVars($vars);
        $city = $vars['city'] ?? $vars['destination'] ?? $vars['country'] ?? null;

        return [
            'partners' => $this->links->linksForVars($tool['partner_category'], $vars),
            'sponsored' => $this->sponsored->for('search', null, $city, 2),
        ];
    }

    public function concierge(array $data, Request $request): string
    {
        $ref = 'TC-'.strtoupper(Str::random(8));
        $lines = array_filter([
            'Destination: '.$data['destination'],
            ! empty($data['travel_dates']) ? 'Dates: '.$data['travel_dates'] : null,
            ! empty($data['travellers']) ? 'Travellers: '.$data['travellers'] : null,
            ! empty($data['budget']) ? 'Budget: ₹'.number_format((float) $data['budget']) : null,
            ! empty($data['phone']) ? 'Phone: '.$data['phone'] : null,
            '',
            $data['message'],
        ], fn ($l) => $l !== null);

        ContactMessage::create([
            'user_id' => $request->user()?->id,
            'name' => $data['name'],
            'email' => mb_strtolower($data['email']),
            'subject' => "Concierge request {$ref}",
            'message' => implode("\n", $lines),
            'status' => ContactMessage::NEW,
            'ip_address' => $request->ip(),
        ]);

        return $ref;
    }

    public function conciergeRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:32'],
            'destination' => ['required', 'string', 'max:160'],
            'travel_dates' => ['nullable', 'string', 'max:120'],
            'travellers' => ['nullable', 'integer', 'min:1', 'max:100'],
            'budget' => ['nullable', 'numeric', 'min:0', 'max:100000000'],
            'message' => ['required', 'string', 'min:10', 'max:3000'],
        ];
    }

    public static function fail(string $field, string $msg): never
    {
        throw ValidationException::withMessages([$field => $msg]);
    }
}
