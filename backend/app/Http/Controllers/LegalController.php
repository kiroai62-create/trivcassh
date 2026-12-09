<?php

namespace App\Http\Controllers;

use App\Models\LegalPage;
use App\Services\Seo\Seo;
use Illuminate\Contracts\View\View;

class LegalController extends Controller
{
    public function show(Seo $seo, string $slug): View
    {
        $page = LegalPage::where('slug', $slug)->where('is_published', true)->firstOrFail();

        $seo->title($page->title)
            ->description($page->summaryText() ?: $page->title.' for '.config('tripcash.brand'))
            ->canonical(route('legal.show', $page->slug))
            ->breadcrumb($page->title, route('legal.show', $page->slug));

        return view('legal.show', [
            'page' => $page,
            'others' => LegalPage::where('is_published', true)->orderBy('title')->get(['slug', 'title']),
        ]);
    }
}
