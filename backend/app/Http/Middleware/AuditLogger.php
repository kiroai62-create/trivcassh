<?php

namespace App\Http\Middleware;

use App\Models\AuditLog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Records privileged, state-changing admin actions to the audit trail (OWASP A09).
 * Only logs authenticated, non-GET requests under /admin to avoid noise.
 */
class AuditLogger
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        try {
            $user = $request->user();
            if ($user
                && ! in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true)
                && $request->is('admin*')
                && $response->getStatusCode() < 400
            ) {
                AuditLog::create([
                    'user_id' => $user->id,
                    'action' => $request->method().' '.$request->path(),
                    'new_values' => $this->safePayload($request),
                    'ip_address' => $request->ip(),
                    'user_agent' => (string) $request->userAgent(),
                    'created_at' => now(),
                ]);
            }
        } catch (\Throwable) {
            // Auditing must never break the response.
        }

        return $response;
    }

    private function safePayload(Request $request): array
    {
        return collect($this->redact($request->except(['_token', '_method'])))->take(40)->all();
    }

    /**
     * Recursively masks anything that looks like a credential or personal payout data
     * (api_key, groq_key, twilio_token, *_secret, password, config, payout_details...).
     */
    private function redact(array $input): array
    {
        $out = [];
        foreach ($input as $k => $v) {
            $key = strtolower((string) $k);
            if (preg_match('/key|token|secret|password|passwd|config|payout|signature|otp|(^|_)pan$|(^|_)code$/', $key)) {
                $out[$k] = '[redacted]';
            } elseif (is_array($v)) {
                $out[$k] = $this->redact($v);
            } elseif (is_string($v) && mb_strlen($v) > 500) {
                $out[$k] = mb_substr($v, 0, 500).'…';
            } else {
                $out[$k] = $v;
            }
        }

        return $out;
    }
}
