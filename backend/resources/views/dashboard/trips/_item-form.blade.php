{{-- Add/edit an itinerary item. Vars: $action, $method, $item (array|null), $day, $types, $statuses, $categories --}}
<form method="POST" action="{{ $action }}" class="mt-3 ml-0 sm:ml-12 grid sm:grid-cols-6 gap-2 text-sm">
    @csrf
    @if ($method !== 'POST') @method($method) @endif
    <input type="hidden" name="day" value="{{ $item['day'] ?? $day }}">
    <input name="title" required maxlength="200" value="{{ $item['title'] ?? '' }}" class="input sm:col-span-4" placeholder="What (e.g. Baga Beach sunset)">
    <input name="time" value="{{ $item['time'] ?? '' }}" pattern="\d{1,2}:\d{2}" class="input sm:col-span-1" placeholder="10:30" aria-label="Time">
    <select name="type" class="input sm:col-span-1" aria-label="Type">
        @foreach ($types as $k => $label)<option value="{{ $k }}" @selected(($item['type'] ?? 'activity') === $k)>{{ $label }}</option>@endforeach
    </select>
    <input name="location" maxlength="200" value="{{ $item['location'] ?? '' }}" class="input sm:col-span-3" placeholder="Location">
    <input type="number" name="est_cost" min="0" step="1" value="{{ $item['est_cost'] ?? '' }}" class="input sm:col-span-1" placeholder="Est. ₹" aria-label="Estimated cost">
    <select name="category" class="input sm:col-span-2" aria-label="Bookable category">
        <option value="">Not bookable</option>
        @foreach ($categories as $k => $c)<option value="{{ $k }}" @selected(($item['category'] ?? null) === $k)>{{ $c['label'] }}</option>@endforeach
    </select>
    <input name="booking_provider" maxlength="120" value="{{ $item['booking_provider'] ?? '' }}" class="input sm:col-span-2" placeholder="Booked with (e.g. Agoda)">
    <input name="booking_ref" maxlength="120" value="{{ $item['booking_ref'] ?? '' }}" class="input sm:col-span-2 font-mono" placeholder="PNR / booking id">
    <select name="booking_status" class="input sm:col-span-2" aria-label="Booking status">
        @foreach ($statuses as $k => $label)<option value="{{ $k }}" @selected(($item['booking_status'] ?? 'none') === $k)>{{ $label }}</option>@endforeach
    </select>
    <textarea name="notes" rows="2" maxlength="2000" class="input sm:col-span-6" placeholder="Notes">{{ $item['notes'] ?? '' }}</textarea>
    <div class="sm:col-span-6"><button class="btn btn-primary text-sm">{{ $method === 'POST' ? 'Add item' : 'Save item' }}</button></div>
</form>
