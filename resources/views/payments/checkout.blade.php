<x-app-layout>
    <x-slot name="header">
        <h2 class="h4 mb-0">{{ __('Pay for your errand') }}</h2>
    </x-slot>

    <div class="container" style="max-width: 720px;">
        @if ($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="card shadow-sm mb-4">
            <div class="card-body p-4">
                <h3 class="h5 mb-1">{{ $errand->category->name }}</h3>
                <div class="text-body-secondary small mb-3">
                    {{ __('For') }} {{ $errand->familyMember?->name }}
                    ({{ $errand->familyMember?->district }}),
                    {{ $errand->scheduled_at->format('d M Y, h:i A') }}
                </div>
                <p class="mb-4">{{ $errand->description }}</p>

                <table class="table mb-0">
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
                            <td>{{ __('Total') }}</td>
                            <td class="text-end">BDT {{ number_format($errand->total_cost, 2) }}</td>
                        </tr>
                        @if ($foreignTotal !== null)
                            <tr>
                                <td class="text-body-secondary">
                                    {{ __('You pay in') }} {{ $rate->code }}
                                    <span class="small">(1 {{ $rate->code }} = BDT {{ number_format((float) $rate->rate_to_bdt, 4) }})</span>
                                </td>
                                <td class="text-end fw-bold">{{ $rate->code }} {{ number_format($foreignTotal, 2) }}</td>
                            </tr>
                        @endif
                    </tbody>
                </table>

                @if ($foreignTotal === null)
                    <p class="small text-body-secondary mt-3 mb-0">
                        {{ __('This payment is in BDT. Choose a preferred currency in your') }}
                        <a href="{{ route('profile.edit') }}">{{ __('profile') }}</a>
                        {{ __('to pay in your own currency.') }}
                    </p>
                @endif
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-body p-4">
                <p class="small text-body-secondary">
                    {{ __('This is a simulated payment, so no real money moves. Your money is held in escrow. It is released to the runner only after your family member gives the runner the one-time code at handover.') }}
                </p>

                <form method="POST" action="{{ route('payments.store', $errand) }}">
                    @csrf

                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="agree" id="agree" value="1" @checked(old('agree'))>
                        <label class="form-check-label" for="agree">
                            {{ __('I understand that the payment is held in escrow until the handover is confirmed.') }}
                        </label>
                    </div>

                    <div class="d-flex justify-content-end gap-2">
                        <a href="{{ route('client.errands.index') }}" class="btn btn-outline-secondary">{{ __('Cancel') }}</a>
                        <x-primary-button>
                            {{ __('Pay') }} BDT {{ number_format($errand->total_cost, 2) }}
                        </x-primary-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
