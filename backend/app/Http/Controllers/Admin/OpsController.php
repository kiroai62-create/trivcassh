<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiProvider;
use App\Models\AiUsageLog;
use App\Models\Provider;
use App\Models\ProviderCallLog;
use App\Models\Setting;
use App\Models\SystemError;
use App\Models\User;
use App\Services\Messaging\MessagingService;
use App\Services\Payments\PaymentService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Operations centre: live health checks, the error inbox (assign → investigate →
 * resolve, with notes), provider API health and AI provider health.
 */
class OpsController extends Controller
{
    public function index(MessagingService $messaging, PaymentService $payments): View
    {
        return view('admin.ops.index', [
            'checks' => $this->checks($messaging, $payments),
            'openErrors' => SystemError::whereIn('status', ['open', 'investigating'])->count(),
            'errors24h' => (int) SystemError::where('last_seen_at', '>=', now()->subDay())->sum('occurrences'),
            'providerHealth' => ProviderCallLog::query()
                ->where('created_at', '>=', now()->subDay())
                ->selectRaw("provider_id, COUNT(*) as calls, SUM(CASE WHEN status = 'error' THEN 1 ELSE 0 END) as errors, AVG(latency_ms) as avg_ms, MAX(latency_ms) as max_ms")
                ->groupBy('provider_id')->get()->map(function ($row) {
                    $row->provider = Provider::find($row->provider_id);

                    return $row;
                }),
            'aiHealth' => AiProvider::orderBy('priority')->get()->map(function (AiProvider $p) {
                $stats = AiUsageLog::where('ai_provider_id', $p->id)->where('created_at', '>=', now()->subDay())
                    ->selectRaw("COUNT(*) as calls, SUM(CASE WHEN status = 'error' THEN 1 ELSE 0 END) as errors, AVG(latency_ms) as avg_ms")->first();

                return ['provider' => $p, 'calls' => (int) $stats->calls, 'errors' => (int) $stats->errors, 'avg_ms' => (int) $stats->avg_ms];
            }),
            'failedJobs' => Schema::hasTable('failed_jobs') ? DB::table('failed_jobs')->latest('failed_at')->limit(10)->get(['id', 'uuid', 'queue', 'failed_at', 'exception']) : collect(),
        ]);
    }

    public function errors(Request $request): View
    {
        $status = $request->query('status', 'open');

        return view('admin.ops.errors', [
            // Not named "errors": that would shadow Laravel's validation error bag.
            'incidents' => SystemError::with('assignee:id,name')
                ->when($status !== 'all', fn ($q) => $q->where('status', $status))
                ->orderByDesc('last_seen_at')->paginate(30)->withQueryString(),
            'status' => $status,
        ]);
    }

    public function showError(SystemError $error): View
    {
        return view('admin.ops.error', [
            'error' => $error->load('assignee:id,name'),
            'staff' => User::whereHas('roles', fn ($q) => $q->whereIn('name', ['admin', 'manager', 'support']))->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function updateError(Request $request, SystemError $error): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:'.implode(',', SystemError::STATUSES)],
            'assigned_to' => ['nullable', 'exists:users,id'],
            'resolution_note' => ['nullable', 'string', 'max:5000'],
        ]);
        $data['resolved_at'] = $data['status'] === 'resolved' ? now() : null;
        $error->update($data);

        return back()->with('status', 'Incident updated.');
    }

    /** @return array<int, array{name:string, ok:bool|null, detail:string}> */
    private function checks(MessagingService $messaging, PaymentService $payments): array
    {
        $checks = [];
        $add = function (string $name, ?bool $ok, string $detail) use (&$checks) {
            $checks[] = compact('name', 'ok', 'detail');
        };

        try {
            $t = microtime(true);
            DB::select('select 1');
            $add('Database', true, DB::connection()->getDriverName().' · '.(int) ((microtime(true) - $t) * 1000).' ms');
        } catch (\Throwable $e) {
            $add('Database', false, $e->getMessage());
        }

        try {
            Cache::put('ops:ping', 1, 10);
            $add('Cache', Cache::get('ops:ping') === 1, config('cache.default'));
        } catch (\Throwable $e) {
            $add('Cache', false, $e->getMessage());
        }

        try {
            $pending = Schema::hasTable('jobs') ? DB::table('jobs')->count() : null;
            $failed = Schema::hasTable('failed_jobs') ? DB::table('failed_jobs')->where('failed_at', '>=', now()->subDay())->count() : 0;
            $add('Queue', $failed === 0 ? ($pending !== null && $pending > 500 ? null : true) : false,
                config('queue.default').' · pending '.($pending ?? 'n/a').' · failed (24h) '.$failed);
        } catch (\Throwable $e) {
            $add('Queue', false, $e->getMessage());
        }

        try {
            Storage::disk('local')->put('ops-write-test.txt', (string) now());
            Storage::disk('local')->delete('ops-write-test.txt');
            $add('Storage writable', true, storage_path());
        } catch (\Throwable $e) {
            $add('Storage writable', false, $e->getMessage());
        }

        $lastSchedule = Cache::get('ops:scheduler:heartbeat');
        $add('Scheduler heartbeat', $lastSchedule ? now()->diffInMinutes($lastSchedule) < 10 : false,
            $lastSchedule ? 'last run '.\Illuminate\Support\Carbon::parse($lastSchedule)->diffForHumans() : 'never — run `php artisan schedule:work` (or cron)');

        $activeAi = AiProvider::where('is_active', true)->get()->filter->hasKey()->count();
        $add('AI providers', $activeAi > 0, $activeAi.' active with keys');

        $ms = $messaging->status();
        $add('Email delivery', $ms['email']['configured'] ? true : null, 'mailer: '.config('mail.default'));
        $add('SMS / WhatsApp OTP', ($ms['sms']['configured'] && $ms['sms']['enabled']) || ($ms['whatsapp']['configured'] && $ms['whatsapp']['enabled']) ? true : null,
            'Phone OTP needs Twilio SMS or WhatsApp Cloud API in Integrations');

        $gateways = array_keys($payments->gateways());
        $add('Payment gateways (partner fee)', $gateways ? true : null, $gateways ? implode(', ', $gateways) : 'none configured — partner fee cannot be collected');

        $add('Debug mode off', ! config('app.debug'), config('app.debug') ? 'APP_DEBUG=true — disable in production' : 'ok');
        $add('HTTPS app URL', str_starts_with((string) config('app.url'), 'https://'), (string) config('app.url'));
        $add('Ops alerts', (Setting::get('ops.alert_email') || Setting::get('ops.slack_webhook_secret')) ? true : null, 'Set an alert email or Slack webhook in Settings → ops');

        return $checks;
    }
}
