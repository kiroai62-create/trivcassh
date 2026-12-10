<?php

use App\Http\Middleware\AdminMiddleware;
use App\Http\Middleware\AssignRequestId;
use App\Http\Middleware\AuditLogger;
use App\Http\Middleware\EnsurePermission;
use App\Http\Middleware\EnsureRegularUser;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\TrackPageView;
use App\Services\Ops\ErrorReporter;
use App\Support\RequestContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Trust ONLY the reverse proxy (nginx/Cloudflare), not arbitrary clients, so
        // X-Forwarded-For cannot be spoofed to bypass rate limits, poison audit/IP logs,
        // or defeat referral self-referral checks. Override via TRUSTED_PROXIES (use a
        // comma-separated CIDR list, or '*' only if you fully control the network edge).
        $trustedProxies = env('TRUSTED_PROXIES', '10.0.0.0/8,172.16.0.0/12,192.168.0.0/16,127.0.0.1,::1');
        $middleware->trustProxies(
            at: $trustedProxies === '*' ? '*' : array_map('trim', explode(',', $trustedProxies)),
            headers: Request::HEADER_X_FORWARDED_FOR |
                Request::HEADER_X_FORWARDED_HOST |
                Request::HEADER_X_FORWARDED_PORT |
                Request::HEADER_X_FORWARDED_PROTO
        );

        // Correlation id first, so every later log line / error / AI call carries it.
        $middleware->prepend(AssignRequestId::class);
        $middleware->append(SecurityHeaders::class);

        // Route middleware aliases
        $middleware->alias([
            'admin' => AdminMiddleware::class,
            'permission' => EnsurePermission::class,
            'user.area' => EnsureRegularUser::class,
        ]);

        // Audit privileged actions globally (no-op on read-only/guest traffic)
        $middleware->append(AuditLogger::class);

        // First-party page-view analytics (incl. AI referrals + AI crawlers).
        $middleware->web(append: [TrackPageView::class]);

        // No CSRF exceptions: the api group has no CSRF middleware of its own (webhooks
        // and postbacks are signature-verified and never "stateful"), while Sanctum's
        // stateful frontend middleware must keep enforcing CSRF for cookie-authenticated
        // SPA requests. An 'api/*' exception here would silently disable that check.

        // API stateful + throttling
        $middleware->api(prepend: [
            \Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful::class,
        ]);
        $middleware->throttleApi();
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Expected client errors are not incidents.
        $exceptions->dontReport([
            ValidationException::class,
            AuthenticationException::class,
            AuthorizationException::class,
            ModelNotFoundException::class,
            ThrottleRequestsException::class,
        ]);

        // Group every unexpected exception into the Ops incident inbox (+ alerts).
        $exceptions->report(function (Throwable $e) {
            if ($e instanceof HttpExceptionInterface && $e->getStatusCode() < 500) {
                return;
            }
            app(ErrorReporter::class)->report($e);
        });

        $exceptions->context(fn () => ['request_id' => RequestContext::id()]);

        // Consistent JSON error envelope for the API / mobile app.
        $exceptions->render(function (Throwable $e, Request $request) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null; // default HTML error pages
            }

            [$status, $code, $message, $fields] = match (true) {
                $e instanceof ValidationException => [422, 'validation_failed', $e->validator->errors()->first(), $e->errors()],
                $e instanceof AuthenticationException => [401, 'unauthenticated', 'Please sign in again.', null],
                $e instanceof AuthorizationException => [403, 'forbidden', 'You are not allowed to do this.', null],
                $e instanceof ModelNotFoundException => [404, 'not_found', 'Not found.', null],
                $e instanceof ThrottleRequestsException => [429, 'rate_limited', 'Too many requests. Please slow down.', null],
                $e instanceof HttpExceptionInterface => [
                    $e->getStatusCode(),
                    match ($e->getStatusCode()) { 401 => 'unauthenticated', 403 => 'forbidden', 404 => 'not_found', 409 => 'conflict', 422 => 'validation_failed', 429 => 'rate_limited', 503 => 'service_unavailable', default => 'http_error' },
                    $e->getMessage() ?: 'Request failed.',
                    null,
                ],
                default => [500, 'server_error', 'Something went wrong on our side. Please try again.', null],
            };

            $body = ['error' => array_filter([
                'code' => $code,
                'message' => $message,
                'fields' => $fields,
                'request_id' => RequestContext::id(),
            ], fn ($v) => $v !== null)];
            if ($status === 500 && config('app.debug')) {
                $body['error']['debug'] = ['exception' => $e::class, 'message' => $e->getMessage()];
            }

            $headers = $e instanceof HttpExceptionInterface ? $e->getHeaders() : [];

            return response()->json($body, $status, $headers);
        });
    })->create();
