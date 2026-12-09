<?php

namespace App\Http\Controllers\Api;

use App\DTO\SearchQuery;
use App\Http\Controllers\Concerns\ApiResponses;
use App\Http\Controllers\Controller;
use App\Http\Requests\SearchRequest;
use App\Services\Search\SearchService;
use Illuminate\Http\JsonResponse;

class SearchApiController extends Controller
{
    use ApiResponses;

    public function __construct(private readonly SearchService $search) {}

    public function search(SearchRequest $request): JsonResponse
    {
        $result = $this->search->search(
            SearchQuery::fromArray($request->validated()),
            userId: $request->user()?->id,
            sessionId: $request->hasSession() ? $request->session()->getId() : null,
        );

        return $this->ok([
            'offers' => $result['offers'],
            'partners' => $result['partners'],
            'sponsored' => $result['sponsored'],
        ], 200, $result['meta']);
    }

    public function categories(): JsonResponse
    {
        return $this->ok(collect(config('tripcash.categories'))->map(fn ($c, $k) => ['key' => $k, 'label' => $c['label'], 'icon' => $c['icon']])->values());
    }
}
