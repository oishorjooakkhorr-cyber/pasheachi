<x-app-layout>
    <x-slot name="header">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
            <h2 class="h4 mb-0">{{ __('Payment receipt') }}</h2>
            <a href="{{ route('payments.receipt.pdf', $errand) }}" class="btn btn-primary">
                {{ __('Download PDF') }}
            </a>
        </div>
    </x-slot>

    <div class="container" style="max-width: 720px;">
        <x-auth-session-status class="mb-3" :status="session('status')" />

        <div class="card shadow-sm">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <div class="fw-bold">{{ $payment->receiptNumber() }}</div>
                        <div class="small text-body-secondary">{{ $payment->paid_at->format('d M Y, h:i A') }}</div>
                    </div>
                    <span class="badge {{ $payment->status->value === 'held' ? 'text-bg-warning' : ($payment->status->value === 'released' ? 'text-bg-success' : 'text-bg-secondary') }}">
                        {{ $payment->status->label() }}
                    </span>
                </div>

                <h3 class="h6">{{ $errand->category->name }}</h3>
                <p class="small text-body-secondary mb-3">
                    {{ __('For') }} {{ $errand->familyMember?->name }}, {{ $errand->scheduled_at->format('d M Y, h:i A') }}
                </p>

                <table class="table mb-3">
                    <tbody>
                        <tr>
                            <td>{{ __('Service fee') }}</td>
                            <td class="text-end">BDT {{ number_format((float) $errand->service_fee, 2) }}</td>
                        </tr>
                        <tr>
                            <td>{{ __('Cost of items') }}</td>
                            <td class="text-end">BDT {{ number_format((float) $errand->item_cost, 2) }}</td>
                        </tr>
                        <tr>
                            <td>{{ __('Priority fee') }}</td>
                            <td class="text-end">BDT {{ number_format((float) $errand->priority_fee, 2) }}</td>
                        </tr>
                        <tr class="fw-bold">
                            <td>{{ __('Total paid') }}</td>
                            <td class="text-end">BDT {{ number_format((float) $payment->amount_bdt, 2) }}</td>
                        </tr>
                        @if ($payment->currency !== 'BDT')
                            <tr>
                                <td class="text-body-secondary">
                                    {{ __('In') }} {{ $payment->currency }}
                                    <span class="small">(1 {{ $payment->currency }} = BDT {{ number_format((float) $payment->exchange_rate, 4) }})</span>
                                </td>
                                <td class="text-end fw-bold">{{ $payment->currency }} {{ number_format((float) $payment->amount_foreign, 2) }}</td>
                            </tr>
                        @endif
                    </tbody>
                </table>

                <p class="small text-body-secondary mb-0">
                    @if ($payment->status->value === 'held')
                        {{ __('Your money is held in escrow. It is released to the runner once the family member confirms the handover with the one-time code.') }}
                    @elseif ($payment->status->value === 'released')
                        {{ __('The handover was confirmed and the payment was released to the runner.') }}
                    @else
                        {{ __('This payment was refunded after a dispute.') }}
                    @endif
                </p>
            </div>
        </div>

        <div class="mt-3">
            <a href="{{ route('client.errands.index') }}" class="btn btn-link px-0">&larr; {{ __('My errands') }}</a>
        </div>
    </div>
</x-app-layout>
