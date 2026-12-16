<?php

namespace App\Services\Tools;

use App\Models\ToolEntry;
use Illuminate\Support\Collection;

/**
 * Admin-verified entries for "data" tools. Lookups match the tool's filter fields
 * case-insensitively; an empty filter value matches everything.
 */
class ToolDataService
{
    public static function normalise(?string $v): string
    {
        return mb_strtolower(trim((string) $v));
    }

    /** Values stored for lookup, derived from the entry data and the tool filters. */
    public static function searchKeys(array $tool, array $data): array
    {
        $out = [];
        foreach ((array) ($tool['filters'] ?? []) as $k) {
            $out[$k] = self::normalise($data[$k] ?? '');
        }

        return $out;
    }

    /** @return Collection<int, ToolEntry> */
    public function lookup(array $tool, array $filters): Collection
    {
        $wanted = [];
        foreach ((array) ($tool['filters'] ?? []) as $k) {
            $v = self::normalise($filters[$k] ?? '');
            if ($v !== '' && $v !== 'any') {
                $wanted[$k] = $v;
            }
        }

        return ToolEntry::where('tool_slug', $tool['slug'])->where('is_active', true)
            ->orderBy('sort_order')->orderBy('title')->limit(500)->get()
            ->filter(function (ToolEntry $e) use ($wanted) {
                foreach ($wanted as $k => $v) {
                    $have = (string) (($e->search_keys ?? [])[$k] ?? '');
                    if ($have !== '' && $have !== $v) {
                        return false;
                    }
                }

                return true;
            })->values();
    }
}
