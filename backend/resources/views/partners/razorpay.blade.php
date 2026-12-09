@extends('layouts.app')

@section('content')
<div class="max-w-xl mx-auto px-4 py-12 text-center">
    <div class="card p-7">
        <h1 class="font-display text-2xl font-extrabold">Opening secure checkout…</h1>
        <p class="text-muted mt-2">If nothing happens, press the button below.</p>
        <button id="rzp-open" type="button" class="btn btn-primary mt-5">Pay {{ $payment->currency }} {{ number_format($payment->amount, 2) }}</button>
        <form id="rzp-verify" method="POST" action="{{ route('partners.pay.razorpay.verify', $payment) }}" class="hidden">
            @csrf
            <input type="hidden" name="razorpay_order_id">
            <input type="hidden" name="razorpay_payment_id">
            <input type="hidden" name="razorpay_signature">
        </form>
        <a href="{{ route('partners.pay', $application) }}" class="block text-sm text-muted mt-4">Choose another method</a>
    </div>
</div>
@push('scripts')
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
(function () {
    var cfg = @json($checkout);
    var form = document.getElementById('rzp-verify');
    var rzp = new Razorpay({
        key: cfg.key_id, order_id: cfg.order_id, amount: cfg.amount, currency: cfg.currency,
        name: cfg.name, description: cfg.description, prefill: cfg.prefill, theme: { color: '#0F62FE' },
        handler: function (r) {
            form.razorpay_order_id.value = r.razorpay_order_id;
            form.razorpay_payment_id.value = r.razorpay_payment_id;
            form.razorpay_signature.value = r.razorpay_signature;
            form.submit();
        }
    });
    document.getElementById('rzp-open').addEventListener('click', function () { rzp.open(); });
    rzp.open();
})();
</script>
@endpush
@endsection
