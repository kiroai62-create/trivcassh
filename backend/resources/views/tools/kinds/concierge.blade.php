<h2 class="font-display font-bold text-lg">Tell us about your trip</h2>
<p class="text-sm text-muted mt-1">A travel expert replies by email with suggestions and partner options. Free, no obligation. You always book and pay on the partner's site.</p>
<form method="POST" action="{{ route('tools.concierge') }}" class="mt-4 grid sm:grid-cols-2 gap-4">
    @csrf
    @foreach ($tool['fields'] as $f)
        @if ($f['key'] === 'message')
            <div class="sm:col-span-2">
                <label for="f-message" class="text-sm font-semibold">{{ $f['label'] }} <span class="text-danger">*</span></label>
                <textarea id="f-message" name="message" rows="4" minlength="10" maxlength="3000" required class="input mt-1" placeholder="{{ $f['placeholder'] }}">{{ old('message') }}</textarea>
            </div>
        @else
            @include('tools._field', ['f' => $f, 'value' => old($f['key'], $f['key'] === 'email' ? auth()->user()?->email : ($f['key'] === 'name' ? auth()->user()?->name : null))])
        @endif
    @endforeach
    <div class="sm:col-span-2"><button class="btn btn-primary"><i data-lucide="send" class="w-4 h-4"></i> Send request</button></div>
</form>
