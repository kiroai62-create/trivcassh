<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gives every request a correlation id (X-Request-Id). It is added to every log
 * line, stored on errors/AI calls/provider calls, and returned to the client so a
 * user-reported problem can be traced end to end.
 */
class AssignRequestId
{
    public function handle(Request $request, Closure $next): Response
    {
        $incoming = (string) $request->headers->get('X-Request-Id', '');
        $id = preg_match('/^[A-Za-z0-9\-_.]{8,64}$/', $incoming) ? $incoming : (string) Str::ulid();

        $request->attributes->set('request_id', $id);
        app()->instance('request_id', $id);
        Log::withContext(['request_id' => $id, 'path' => $request->path()]);

        $response = $next($request);
        $response->headers->set('X-Request-Id', $id);

        return $response;
    }
}
