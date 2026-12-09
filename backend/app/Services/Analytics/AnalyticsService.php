<?php

namespace App\Services\Analytics;

use App\Models\AnalyticsEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * First-party analytics. Stores no IP address and no raw user agent — only a
 * random visitor cookie id, coarse device type, source classification and the
 * event properties the platform needs (search, partner clicks, planner use...).
 */
class AnalyticsService
{
    public const VISITOR_COOKIE = 'tc_vid';

    public function __construct(private readonly TrafficClassifier $classifier) {}

    public function visitorId(Request $request): string
    {
        $id = (string) $request->cookie(self::VISITOR_COOKIE, '');
        if (! preg_match('/^[a-z0-9]{20,40}$/', $id)) {
            $id = $request->attributes->get('tc_new_vid') ?: Str::lower(Str::random(26));
            $request->attributes->set('tc_new_vid', $id);
        }

        return $id;
    }

    public function track(string $event, array $properties = [], ?Request $request = null, string $platform = 'web'): void
    {
        try {
            $request ??= request();
            $ua = (string) $request->userAgent();
            $bot = $this->classifier->botName($ua);
            $refHost = parse_url((string) $request->headers->get('referer', ''), PHP_URL_HOST) ?: null;
            [$source] = $this->classifier->source(
                $refHost,
                $request->getHost(),
                $request->query('utm_source'),
                $request->query('utm_medium'),
            );

            AnalyticsEvent::create([
                'event' => $event,
                'user_id' => optional($request->user())->id,
                'visitor_id' => $bot ? null : $this->visitorId($request),
                'session_id' => $request->hasSession() ? substr(hash('sha256', $request->session()->getId()), 0, 32) : null,
                'path' => mb_substr('/'.ltrim($request->path(), '/'), 0, 500),
                'referrer_host' => $refHost ? mb_substr($refHost, 0, 190) : null,
                'source' => $source,
                'utm_source' => $this->clip($request->query('utm_source')),
                'utm_medium' => $this->clip($request->query('utm_medium')),
                'utm_campaign' => $this->clip($request->query('utm_campaign')),
                'device' => $bot ? 'bot' : $this->classifier->device($ua),
                'bot_name' => $bot,
                'platform' => $platform,
                'properties' => $properties ?: null,
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            Log::debug('analytics track failed', ['event' => $event, 'error' => $e->getMessage()]);
        }
    }

    private function clip(mixed $v): ?string
    {
        return is_string($v) && $v !== '' ? mb_substr($v, 0, 120) : null;
    }
}
