@php $icons = ['activity' => 'map', 'stay' => 'bed', 'transport' => 'bus', 'food' => 'utensils', 'note' => 'sticky-note']; @endphp
<span class="w-9 h-9 rounded-xl grid place-items-center bg-slate-100 text-ink shrink-0"><i data-lucide="{{ $icons[$type] ?? 'map' }}" class="w-4 h-4"></i></span>
