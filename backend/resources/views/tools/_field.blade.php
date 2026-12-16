{{-- One form field from a tool field definition. Vars: $f, $value --}}
@php $id = 'f-'.$f['key']; @endphp
<div>
    <label for="{{ $id }}" class="text-sm font-semibold">{{ $f['label'] }}@if ($f['required']) <span class="text-danger">*</span>@endif</label>
    @if ($f['type'] === 'select')
        <select id="{{ $id }}" name="{{ $f['key'] }}" class="input mt-1" @required($f['required'])>
            @unless ($f['required'])<option value="">Any / not sure</option>@endunless
            @foreach ((array) $f['options'] as $opt)
                <option value="{{ $opt['value'] }}" @selected((string) $value === (string) $opt['value'])>{{ $opt['label'] }}</option>
            @endforeach
        </select>
    @elseif ($f['type'] === 'city')
        @include('partials.city-input', ['name' => $f['key'], 'placeholder' => $f['placeholder'] ?? 'City', 'icon' => 'map-pin', 'value' => $value])
    @else
        <input id="{{ $id }}" name="{{ $f['key'] }}" value="{{ $value }}"
               type="{{ $f['type'] === 'number' ? 'number' : ($f['type'] === 'date' ? 'date' : 'text') }}"
               @if ($f['type'] === 'number') step="any" @endif
               @if ($f['min'] !== null) min="{{ $f['min'] }}" @endif
               @if ($f['max'] !== null) max="{{ $f['max'] }}" @endif
               @if ($f['pattern']) pattern="{{ $f['pattern'] }}" @endif
               @if ($f['type'] === 'airport') maxlength="3" style="text-transform:uppercase" @endif
               placeholder="{{ $f['placeholder'] }}" class="input mt-1" @required($f['required'])>
    @endif
    @error($f['key'])<p class="text-xs text-danger mt-1">{{ $message }}</p>@enderror
</div>
