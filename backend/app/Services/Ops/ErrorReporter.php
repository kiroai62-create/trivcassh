<?php

namespace App\Services\Ops;

use App\Models\Setting;
use App\Models\SystemError;
use App\Support\RequestContext;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Groups exceptions by fingerprint into `system_errors` (the team's incident inbox)
 * and alerts on new or re-opened issues via email / Slack-compatible webhook.
 * Must never throw: reporting failures are swallowed and logged.
 */
class ErrorReporter
{
    public function report(Throwable $e): void
    {
        try {
            $fingerprint = $this->fingerprint($e);
            $request = request();
            $now = now();

            $error = SystemError::where('fingerprint', $fingerprint)->first();
            $isNew = $error === null;
            $reopened = false;

            if ($isNew) {
                $error = SystemError::create([
                    'fingerprint' => $fingerprint,
                    'level' => 'error',
                    'exception_class' => $e::class,
                    'message' => mb_substr($e->getMessage(), 0, 2000),
                    'file' => $this->relativeFile($e->getFile()),
                    'line' => $e->getLine(),
                    'trace_excerpt' => mb_substr($e->getTraceAsString(), 0, 4000),
                    'first_seen_at' => $now,
                    'last_seen_at' => $now,
                    'status' => 'open',
                ] + $this->requestFields($request));
            } else {
                $reopened = $error->status === 'resolved';
                $error->forceFill([
                    'occurrences' => $error->occurrences + 1,
                    'last_seen_at' => $now,
                    'message' => mb_substr($e->getMessage(), 0, 2000),
                    'status' => $reopened ? 'open' : $error->status,
                    'resolved_at' => $reopened ? null : $error->resolved_at,
                ] + $this->requestFields($request))->save();
            }

            if (($isNew || $reopened) && $error->status !== 'ignored') {
                $this->alert($error, $reopened ? 'Regression (re-opened)' : 'New error');
            }
        } catch (Throwable $inner) {
            Log::warning('ErrorReporter failed', ['error' => $inner->getMessage()]);
        }
    }

    private function requestFields($request): array
    {
        if (! $request || app()->runningInConsole()) {
            return ['last_request_id' => RequestContext::id()];
        }

        return [
            'last_url' => mb_substr($request->fullUrl(), 0, 1000),
            'last_method' => $request->method(),
            'last_request_id' => RequestContext::id(),
            'last_user_id' => optional($request->user())->id,
        ];
    }

    private function fingerprint(Throwable $e): string
    {
        // Normalise numbers/ids so "User 12 not found" and "User 13 not found" group together.
        $shape = preg_replace('/\d+/', '#', mb_substr($e->getMessage(), 0, 300));

        return hash('sha256', $e::class.'|'.$this->relativeFile($e->getFile()).'|'.$e->getLine().'|'.$shape);
    }

    private function relativeFile(string $file): string
    {
        return str_replace(base_path().DIRECTORY_SEPARATOR, '', $file);
    }

    private function alert(SystemError $error, string $kind): void
    {
        // At most one alert per fingerprint per 15 minutes.
        if (! Cache::add('ops:alert:'.$error->fingerprint, 1, now()->addMinutes(15))) {
            return;
        }

        $title = "[TrivCash] {$kind}: {$error->exception_class}";
        $text = $title."\n".$error->message."\n".$error->file.':'.$error->line
            ."\nRequest: ".($error->last_request_id ?? '-')."\n".route('admin.ops.errors.show', $error);

        $email = (string) Setting::get('ops.alert_email', '');
        if ($email !== '') {
            try {
                Mail::raw($text, fn ($m) => $m->to($email)->subject($title));
            } catch (Throwable $e) {
                Log::warning('Ops alert email failed', ['error' => $e->getMessage()]);
            }
        }

        $webhook = (string) Setting::get('ops.slack_webhook_secret', '');
        if ($webhook !== '' && str_starts_with($webhook, 'https://')) {
            try {
                Http::timeout(5)->post($webhook, ['text' => $text]);
            } catch (Throwable $e) {
                Log::warning('Ops alert webhook failed', ['error' => $e->getMessage()]);
            }
        }
    }
}
