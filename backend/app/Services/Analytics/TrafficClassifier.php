<?php

namespace App\Services\Analytics;

/**
 * Classifies a visit's traffic source (incl. AI assistants) and detects bots,
 * including AI crawlers, so GEO efforts can be measured.
 */
class TrafficClassifier
{
    /** Hosts of AI answer engines that send referral traffic. */
    public const AI_REFERRERS = [
        'chatgpt.com' => 'ChatGPT', 'chat.openai.com' => 'ChatGPT', 'perplexity.ai' => 'Perplexity',
        'www.perplexity.ai' => 'Perplexity', 'gemini.google.com' => 'Gemini', 'bard.google.com' => 'Gemini',
        'copilot.microsoft.com' => 'Copilot', 'claude.ai' => 'Claude', 'chat.deepseek.com' => 'DeepSeek',
        'you.com' => 'You.com', 'meta.ai' => 'Meta AI', 'grok.com' => 'Grok',
    ];

    /** User-agent fragments of crawlers (AI first). */
    public const BOTS = [
        'GPTBot' => 'GPTBot', 'OAI-SearchBot' => 'OAI-SearchBot', 'ChatGPT-User' => 'ChatGPT-User',
        'PerplexityBot' => 'PerplexityBot', 'Perplexity-User' => 'Perplexity-User', 'ClaudeBot' => 'ClaudeBot',
        'Claude-User' => 'Claude-User', 'Claude-SearchBot' => 'Claude-SearchBot', 'anthropic-ai' => 'anthropic-ai',
        'Google-Extended' => 'Google-Extended', 'Applebot' => 'Applebot', 'CCBot' => 'CCBot', 'Bytespider' => 'Bytespider',
        'meta-externalagent' => 'Meta AI', 'Amazonbot' => 'Amazonbot', 'DuckAssistBot' => 'DuckAssistBot',
        'Googlebot' => 'Googlebot', 'bingbot' => 'Bingbot', 'YandexBot' => 'YandexBot', 'DuckDuckBot' => 'DuckDuckBot',
        'facebookexternalhit' => 'Facebook', 'Twitterbot' => 'Twitter', 'LinkedInBot' => 'LinkedIn', 'WhatsApp' => 'WhatsApp',
        'Slackbot' => 'Slack', 'AhrefsBot' => 'Ahrefs', 'SemrushBot' => 'Semrush',
    ];

    private const SEARCH = ['google.', 'bing.com', 'duckduckgo.com', 'yahoo.', 'yandex.', 'ecosia.org', 'baidu.com'];

    private const SOCIAL = ['facebook.com', 'instagram.com', 't.co', 'twitter.com', 'x.com', 'linkedin.com', 'youtube.com',
        'reddit.com', 'pinterest.', 'quora.com', 'whatsapp.com', 'wa.me', 't.me', 'telegram.', 'threads.net', 'lm.facebook.com'];

    public function botName(?string $ua): ?string
    {
        if (! $ua) {
            return null;
        }
        foreach (self::BOTS as $needle => $name) {
            if (stripos($ua, $needle) !== false) {
                return $name;
            }
        }
        if (preg_match('/bot|crawler|spider|slurp|headless/i', $ua)) {
            return 'Other bot';
        }

        return null;
    }

    public function device(?string $ua): string
    {
        $ua = (string) $ua;
        if (preg_match('/iPad|Tablet/i', $ua)) {
            return 'tablet';
        }

        return preg_match('/Mobile|Android|iPhone/i', $ua) ? 'mobile' : 'desktop';
    }

    /** @return array{0:string,1:?string} [source, label] */
    public function source(?string $referrerHost, ?string $ownHost, ?string $utmSource, ?string $utmMedium): array
    {
        $medium = strtolower((string) $utmMedium);
        if (in_array($medium, ['cpc', 'ppc', 'paid', 'paidsocial', 'display'], true)) {
            return ['paid', $utmSource];
        }
        if ($medium === 'email' || $medium === 'newsletter') {
            return ['email', $utmSource];
        }
        $utm = strtolower((string) $utmSource);
        foreach (self::AI_REFERRERS as $host => $label) {
            if ($utm !== '' && str_contains($utm, explode('.', $host)[0])) {
                return ['ai', $label];
            }
        }

        $host = strtolower((string) $referrerHost);
        if ($host === '') {
            return [$utm !== '' ? 'referral' : 'direct', $utmSource];
        }
        if ($ownHost && ($host === strtolower($ownHost) || str_ends_with($host, '.'.strtolower($ownHost)))) {
            return ['internal', null];
        }
        if (isset(self::AI_REFERRERS[$host])) {
            return ['ai', self::AI_REFERRERS[$host]];
        }
        foreach (self::SEARCH as $s) {
            if (str_contains($host, $s)) {
                return ['search', $host];
            }
        }
        foreach (self::SOCIAL as $s) {
            if (str_contains($host, $s)) {
                return ['social', $host];
            }
        }

        return ['referral', $host];
    }
}
