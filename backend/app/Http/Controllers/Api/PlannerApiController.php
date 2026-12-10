<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Concerns\ApiResponses;
use App\Http\Controllers\Concerns\PlannerRequestRules;
use App\Http\Controllers\Controller;
use App\Services\Ai\AiUnavailableException;
use App\Services\Analytics\AnalyticsService;
use App\Services\Planner\ItineraryPlanner;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PlannerApiController extends Controller
{
    use ApiResponses, PlannerRequestRules;

    public function generate(Request $request, ItineraryPlanner $planner, AnalyticsService $analytics): JsonResponse
    {
        $input = $request->validate($this->plannerRules());
        $this->enforcePlannerQuota($request);

        try {
            $draft = $planner->draft($input, $request->user()?->id);
        } catch (AiUnavailableException) {
            return response()->json(['error' => [
                'code' => 'service_unavailable',
                'message' => 'The AI planner is busy right now. Please try again in a minute.',
                'request_id' => \App\Support\RequestContext::id(),
            ]], 503);
        }
        $analytics->track('planner_generate', ['destination' => $input['destination'], 'days' => (int) $input['days']], $request, 'android');

        return $this->ok($draft);
    }
}
