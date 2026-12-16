<?php

namespace App\Services\Tools;

use App\Models\Provider;
use Illuminate\Support\Facades\Cache;

/**
 * Catalogue of the free travel tools (config/tools.php) shaped for web views and the API.
 */
class ToolRegistry
{
    public function all(): array
    {
        return (array) config('tools.tools', []);
    }

    public function groups(): array
    {
        return (array) config('tools.groups', []);
    }

    public function exists(string $slug): bool
    {
        return isset($this->all()[$slug]);
    }

    public function get(string $slug): ?array
    {
        $tool = $this->all()[$slug] ?? null;

        return $tool ? $tool + ['slug' => $slug] : null;
    }

    /** @return array<string, array> group key => tools (with slug) */
    public function grouped(): array
    {
        $out = [];
        foreach ($this->groups() as $key => $g) {
            $out[$key] = [];
        }
        foreach ($this->all() as $slug => $t) {
            $out[$t['group']][] = $t + ['slug' => $slug];
        }

        return array_filter($out);
    }

    public function summary(string $slug): array
    {
        $t = $this->get($slug);
        $groups = $this->groups();

        return [
            'slug' => $slug,
            'name' => $t['name'],
            'group' => $t['group'],
            'group_label' => $groups[$t['group']]['label'] ?? $t['group'],
            'icon' => $t['icon'],
            'kind' => $t['kind'],
            'engine' => $t['engine'],
            'search_category' => $t['search_category'],
            'summary' => $t['summary'],
            'web_url' => route('tools.show', $slug),
        ];
    }

    public function detail(string $slug): array
    {
        $t = $this->get($slug);

        return $this->summary($slug) + [
            'h1' => $t['h1'],
            'answer' => $t['answer'],
            'how_to' => $t['how_to'],
            'faqs' => $t['faqs'],
            'fields' => $t['fields'],
            'data_fields' => $t['data_fields'],
            'partner_category' => $t['partner_category'],
            'official_sources' => $t['official_sources'],
            'disclaimer' => $t['disclaimer'],
            'related' => array_values(array_map(fn ($s) => $this->summary($s), array_filter($t['related'], fn ($s) => $this->exists($s)))),
            'live_ready' => $this->liveReady($t),
        ];
    }

    /** Whether a live price source exists for search/alert tools. */
    public function liveReady(array $tool): bool
    {
        $category = $tool['kind'] === 'alerts' ? 'flights' : $tool['search_category'];
        if (! $category) {
            return false;
        }

        return Cache::remember("tools:live_ready:{$category}", 300, fn () => Provider::active()->forCategory($category)
            ->where('link_mode', 'api')->with('activeConfiguration')->get()->contains(fn ($p) => $p->hasLiveApi()));
    }
}
