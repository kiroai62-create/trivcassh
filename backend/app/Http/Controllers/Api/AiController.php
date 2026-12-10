<?php

namespace App\Http\Controllers\Api;

use App\DTO\SearchQuery;
use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\Ai\AiGateway;
use App\Services\Ai\AiUnavailableException;
use App\Services\Search\SearchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AiController extends Controller
{
    public function __construct(
        private readonly SearchService $search,
        private readonly AiGateway $ai,
    ) {}

    /**
     * Travel assistant. Grounds the model with real partner options (live API offers
     * and tracked partner links) and calls the admin-configured AI providers through
     * AiGateway (priority + fallback). Partner cards are returned with the reply.
     */
    public function assistant(Request $request): JsonResponse
    {
        if (! (bool) Setting::get('ai.enabled', true)) {
            return response()->json(['message' => 'The AI assistant is currently turned off.'], 503);
        }

        $data = $request->validate([
            'message' => ['required', 'string', 'max:1000'],
            'category' => ['nullable', 'string'],
            'destination' => ['nullable', 'string', 'max:120'],
            'history' => ['nullable', 'array', 'max:20'],
            'history.*.role' => ['required_with:history', 'in:user,assistant'],
            'history.*.content' => ['required_with:history', 'string', 'max:2000'],
        ]);

        // Resolve category/destination — prefer what the UI sent, else infer from the text.
        // Use ?? (not ?:) because validate() omits keys that weren't submitted.
        $category = ($data['category'] ?? null) ?: $this->detectCategory($data['message']);
        $destination = ($data['destination'] ?? null) ?: $this->detectDestination($data['message']);
        $origin = $this->detectOrigin($data['message']);

        // Ground the model with real, cashback + affiliate-enriched offers.
        $context = [];
        $partners = [];
        if ($category) {
            $result = $this->search->search(SearchQuery::fromArray([
                'category' => $category,
                'destination' => $destination,
                'origin' => $origin,
                'limit' => 6,
                'sort' => 'best_value',
            ]));
            $context = $result['offers'];
            $partners = $result['partners'];
        }

        // Compact offer cards (with affiliate go_url) for the chat UI.
        $offerCards = collect($context)->take(5)->map(fn ($o) => [
            'title' => $o['title'] ?? '',
            'provider_name' => $o['provider_name'] ?? '',
            'price' => $o['price'] ?? null,
            'cashback' => $o['cashback'] ?? null,
            'currency' => $o['currency'] ?? 'INR',
            'rating' => $o['rating'] ?? null,
            'image' => $o['images'][0] ?? null,
            'go_url' => $o['go_url'] ?? null,         // signed affiliate redirect
            'category' => $o['category'] ?? $category,
            'cashback_eligible' => (bool) ($o['cashback_eligible'] ?? false),
        ])->values()->all();

        foreach (array_slice($partners, 0, max(0, 5 - count($offerCards))) as $p) {
            $offerCards[] = [
                'title' => 'Check '.($destination ? $destination.' ' : '').($p['category'] ?? $category).' on '.$p['provider_name'],
                'provider_name' => $p['provider_name'],
                'price' => null,
                'cashback' => $p['cashback_label'],
                'currency' => 'INR',
                'rating' => null,
                'image' => null,
                'go_url' => $p['go_url'],
                'category' => $p['category'],
                'cashback_eligible' => $p['cashback_eligible'],
            ];
        }

        $suggestions = array_values(array_filter(array_map(
            'trim',
            preg_split('/\r\n|\r|\n/', (string) Setting::get('ai.suggestions', ''))
        )));

        $messages = [['role' => 'system', 'content' => $this->systemPrompt($offerCards)]];
        foreach (array_slice($data['history'] ?? [], -6) as $turn) {
            $messages[] = ['role' => $turn['role'], 'content' => mb_substr($turn['content'], 0, 2000)];
        }
        $messages[] = ['role' => 'user', 'content' => $data['message']];

        try {
            $result = $this->ai->chat($messages, ['feature' => 'assistant', 'max_tokens' => 700, 'user_id' => $request->user()?->id]);

            return response()->json([
                'message' => $result->content,
                'provider_used' => $result->provider,
                'suggestions' => array_slice($suggestions, 0, 4),
                'offers' => $offerCards,
                'category' => $category,
                'destination' => $destination,
            ]);
        } catch (AiUnavailableException) {
            // Even if the AI text fails, still return real partner options if we found any.
            return response()->json([
                'message' => $offerCards
                    ? 'Here are partner options I found for you:'
                    : 'The AI assistant is unavailable right now. Please try again in a moment.',
                'provider_used' => null,
                'suggestions' => array_slice($suggestions, 0, 4),
                'offers' => $offerCards,
            ], 200);
        }
    }

    private function systemPrompt(array $offers): string
    {
        $custom = trim((string) Setting::get('ai.system_prompt', ''));
        $prompt = ($custom !== '' ? $custom : 'You are the TrivCash travel assistant for Indian travellers. Be concise, friendly and practical.')
            ."\nRules: TrivCash does not sell or book travel; users book on partner sites. Never invent prices, availability or booking links. "
            .'Only mention prices that appear in the partner options below, and say they can change. '
            .'If asked to plan a full trip, suggest the free AI trip planner at '.route('planner').'.';

        if ($offers) {
            $prompt .= "\nPartner options available right now (title | partner | price | cashback):";
            foreach (array_slice($offers, 0, 8) as $o) {
                $price = $o['price'] !== null ? ($o['currency'] ?? 'INR').' '.$o['price'] : 'price on partner site';
                $cb = ! empty($o['cashback']) ? 'cashback '.$o['cashback'] : 'no cashback';
                $prompt .= "\n- {$o['title']} | {$o['provider_name']} | {$price} | {$cb}";
            }
        }

        return $prompt;
    }

    private function detectCategory(string $msg): ?string
    {
        $m = ' '.strtolower($msg).' ';
        $map = [
            'flights' => ['flight', 'fly ', 'airfare', 'airline', 'air ticket'],
            'trains' => ['train', 'rail', 'irctc'],
            'cabs' => ['cab', 'taxi', 'ride', 'transfer', 'uber', 'ola'],
            'packages' => ['package', 'holiday', 'tour ', 'itinerary', 'honeymoon'],
            'hotels' => ['hotel', 'stay', 'resort', 'room', 'accommodation', 'lodge', 'villa'],
        ];
        foreach ($map as $cat => $words) {
            foreach ($words as $w) {
                if (str_contains($m, $w)) {
                    return $cat;
                }
            }
        }

        return null;
    }

    private function detectDestination(string $msg): ?string
    {
        // Capture 1-2 words after in/at/near/to (e.g. "hotels in Bengaluru").
        if (preg_match('/\b(?:in|at|near|to|for)\s+([a-zA-Z][a-zA-Z]+(?:\s[A-Z][a-zA-Z]+)?)/', $msg, $m)) {
            $candidate = trim($m[1]);
            // Avoid grabbing filler words.
            if (! in_array(strtolower($candidate), ['the', 'a', 'an', 'me', 'my', 'best', 'cheap'], true)) {
                return ucwords($candidate);
            }
        }

        return null;
    }

    private function detectOrigin(string $msg): ?string
    {
        if (preg_match('/\bfrom\s+([a-zA-Z][a-zA-Z]+(?:\s[A-Z][a-zA-Z]+)?)\s+to\b/i', $msg, $m)) {
            return ucwords(trim($m[1]));
        }

        return null;
    }
}
