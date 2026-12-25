@props(['status'])

<span class="badge {{ \App\Support\PaymentPresentation::orderStatusClass((string) $status) }}">
    {{ __('payments.status.'.$status) }}
</span>
