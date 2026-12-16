@props(['tool'])
<a href="{{ route('tools.show', $tool['slug']) }}" class="card card-hover p-4 flex items-start gap-3 group h-full">
    <span class="w-10 h-10 rounded-xl grid place-items-center shrink-0 text-brand" style="background:rgba(0,184,169,.1)">
        <i data-lucide="{{ $tool['icon'] }}" class="w-5 h-5"></i>
    </span>
    <span class="min-w-0">
        <span class="block font-semibold leading-snug group-hover:text-primary">{{ $tool['name'] }}</span>
        <span class="block text-xs text-muted mt-0.5 line-clamp-2">{{ $tool['summary'] }}</span>
    </span>
</a>
