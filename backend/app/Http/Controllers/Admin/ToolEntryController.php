<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ToolEntry;
use App\Services\Tools\ToolDataService;
use App\Services\Tools\ToolRegistry;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Admin → Tool data: verified reference entries for data tools (visa, baggage, lounges, roaming). */
class ToolEntryController extends Controller
{
    public function __construct(private readonly ToolRegistry $tools) {}

    private function dataTools(): array
    {
        return array_filter(array_map(fn ($s) => $this->tools->get($s), array_keys($this->tools->all())), fn ($t) => $t['kind'] === 'data');
    }

    private function tool(string $slug): array
    {
        $t = $this->tools->get($slug);
        abort_unless($t && $t['kind'] === 'data', 404);

        return $t;
    }

    public function index(Request $request): View
    {
        $dataTools = $this->dataTools();
        $slug = $request->query('tool', array_key_first(array_column($dataTools, null, 'slug')));
        $tool = $this->tool($slug);

        return view('admin.tool-entries.index', [
            'dataTools' => $dataTools,
            'tool' => $tool,
            'entries' => ToolEntry::where('tool_slug', $slug)->orderBy('sort_order')->orderBy('title')->paginate(50)->withQueryString(),
            'counts' => ToolEntry::selectRaw('tool_slug, COUNT(*) as c')->groupBy('tool_slug')->pluck('c', 'tool_slug'),
        ]);
    }

    public function create(Request $request): View
    {
        return view('admin.tool-entries.form', ['tool' => $this->tool((string) $request->query('tool')), 'entry' => new ToolEntry(['is_active' => true, 'sort_order' => 100, 'data' => []])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $tool = $this->tool((string) $request->input('tool_slug'));
        ToolEntry::create($this->validated($request, $tool));

        return redirect()->route('admin.tool-entries.index', ['tool' => $tool['slug']])->with('status', 'Entry added.');
    }

    public function edit(ToolEntry $toolEntry): View
    {
        return view('admin.tool-entries.form', ['tool' => $this->tool($toolEntry->tool_slug), 'entry' => $toolEntry]);
    }

    public function update(Request $request, ToolEntry $toolEntry): RedirectResponse
    {
        $tool = $this->tool($toolEntry->tool_slug);
        $toolEntry->update($this->validated($request, $tool));

        return redirect()->route('admin.tool-entries.index', ['tool' => $tool['slug']])->with('status', 'Entry saved.');
    }

    public function destroy(ToolEntry $toolEntry): RedirectResponse
    {
        $slug = $toolEntry->tool_slug;
        $toolEntry->delete();

        return redirect()->route('admin.tool-entries.index', ['tool' => $slug])->with('status', 'Entry deleted.');
    }

    private function validated(Request $request, array $tool): array
    {
        $rules = [
            'title' => ['required', 'string', 'max:190'],
            'source_url' => ['required', 'url:https', 'max:1024'],
            'verified_at' => ['required', 'date', 'before_or_equal:today'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:100000'],
        ];
        foreach ((array) $tool['data_fields'] as $f) {
            $r = [$f['required'] ? 'required' : 'nullable'];
            $r[] = match ($f['type']) {
                'number' => 'numeric',
                'date' => 'date',
                default => 'string',
            };
            if ($f['type'] === 'select' && $f['options']) {
                $r[] = 'in:'.implode(',', array_column($f['options'], 'value'));
            }
            if (str_ends_with($f['key'], '_url')) {
                $r[] = 'url:https';
            }
            if ($f['type'] !== 'number' && $f['type'] !== 'date') {
                $r[] = 'max:5000';
            }
            $rules['data.'.$f['key']] = $r;
        }
        $v = $request->validate($rules);
        $data = array_filter((array) ($v['data'] ?? []), fn ($x) => $x !== null && $x !== '');

        return [
            'tool_slug' => $tool['slug'],
            'title' => $v['title'],
            'data' => $data,
            'search_keys' => ToolDataService::searchKeys($tool, $data),
            'source_url' => $v['source_url'],
            'verified_at' => $v['verified_at'],
            'sort_order' => (int) ($v['sort_order'] ?? 100),
            'is_active' => $request->boolean('is_active'),
            'updated_by' => $request->user()->id,
        ];
    }
}
