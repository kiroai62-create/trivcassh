<?php

namespace App\Http\Controllers;

use App\DTO\SearchQuery;
use App\Http\Requests\SearchRequest;
use App\Services\Search\SearchService;
use App\Services\Seo\Seo;
use Illuminate\Contracts\View\View;

class SearchController extends Controller
{
    public function __construct(private readonly SearchService $search) {}

    public function index(SearchRequest $request, Seo $seo): View
    {
        $query = SearchQuery::fromArray($request->validated());
        $result = $this->search->search(
            $query,
            userId: $request->user()?->id,
            sessionId: $request->session()->getId(),
        );

        $label = config('tripcash.categories')[$query->category]['label'] ?? 'Travel';
        $seo->title($query->destination ? "{$label} in {$query->destination} — compare partner sites" : "Compare {$label} across partner sites")
            ->description("Compare {$label} ".($query->destination ? "in {$query->destination} " : '').'across trusted travel sites on TrivCash. Live prices where available, cashback on eligible partners.')
            ->canonical(route('search', ['category' => $query->category]))
            // Only the plain category pages are indexable; result pages for specific
            // destinations/dates/filters are thin and change constantly.
            ->noindex(count(array_filter($request->except(['category']))) > 0);

        return view('search', [
            'query' => $query,
            'offers' => $result['offers'],
            'partners' => $result['partners'],
            'sponsored' => $result['sponsored'],
            'meta' => $result['meta'],
            'categories' => config('tripcash.categories'),
        ]);
    }
}
