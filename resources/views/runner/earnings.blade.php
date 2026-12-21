<x-app-layout>
    <x-slot name="header">
        <h2 class="h4 mb-0">{{ __('Earnings and withdrawals') }}</h2>
    </x-slot>

    <div class="container">
        <x-auth-session-status class="mb-3" :status="session('status')" />

        @if ($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="card shadow-sm h-100">
                    <div class="card-body">
                        <div class="small text-body-secondary">{{ __('Balance you can withdraw') }}</div>
                        <div class="h3 mb-0">BDT {{ number_format($balance, 2) }}</div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card shadow-sm h-100">
                    <div class="card-body">
                        <div class="small text-body-secondary">{{ __('Total earned') }}</div>
                        <div class="h3 mb-0">BDT {{ number_format($totalEarned, 2) }}</div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card shadow-sm h-100">
                    <div class="card-body">
                        <div class="small text-body-secondary">{{ __('Total withdrawn') }}</div>
                        <div class="h3 mb-0">BDT {{ number_format($totalWithdrawn, 2) }}</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card shadow-sm mb-4">
            <div class="card-body p-4">
                <h3 class="h6 mb-3">{{ __('Withdraw to bKash') }}</h3>

                <form method="POST" action="{{ route('runner.withdraw') }}" class="row g-3 align-items-start">
                    @csrf

                    <div class="col-sm-4">
                        <x-input-label for="amount" :value="__('Amount (BDT)')" />
                        <x-text-input id="amount" name="amount" type="number" step="0.01" min="0.01"
                                      :value="old('amount')" required />
                    </div>

                    <div class="col-sm-5">
                        <x-input-label for="bkash_number" :value="__('bKash number')" />
                        <x-text-input id="bkash_number" name="bkash_number" type="text" maxlength="11"
                                      placeholder="01712345678" :value="old('bkash_number')" required />
                    </div>

                    <div class="col-sm-3 d-flex align-items-end">
                        <x-primary-button class="w-100 mt-sm-4">{{ __('Withdraw') }}</x-primary-button>
                    </div>
                </form>

                <p class="small text-body-secondary mt-3 mb-0">
                    {{ __('bKash payouts are simulated, so no real money moves. You can withdraw up to your balance.') }}
                </p>
            </div>
        </div>

        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white fw-semibold">{{ __('Earnings history') }}</div>
            @if ($earnings->isEmpty())
                <div class="card-body text-center text-body-secondary">
                    {{ __('No earnings yet. You earn money when a family member confirms a handover for a paid errand.') }}
                </div>
            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>{{ __('Errand') }}</th>
                                <th>{{ __('Paid') }}</th>
                                <th>{{ __('Commission') }}</th>
                                <th>{{ __('You earned') }}</th>
                                <th>{{ __('Status') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($earnings as $payment)
                                <tr>
                                    <td>
                                        #{{ $payment->errand_id }} {{ $payment->errand->category->name }}
                                        <div class="small text-body-secondary">{{ $payment->errand->familyMember?->name }}</div>
                                    </td>
                                    <td>BDT {{ number_format((float) $payment->amount_bdt, 2) }}</td>
                                    <td>BDT {{ number_format((float) $payment->commission, 2) }}</td>
                                    <td class="fw-semibold">BDT {{ number_format($payment->runnerShare(), 2) }}</td>
                                    <td>
                                        <span class="badge {{ $payment->status->value === 'released' ? 'text-bg-success' : 'text-bg-secondary' }}">
                                            {{ $payment->status->label() }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="card-footer bg-white">{{ $earnings->links('pagination::bootstrap-5') }}</div>
            @endif
        </div>

        <div class="card shadow-sm">
            <div class="card-header bg-white fw-semibold">{{ __('Withdrawal history') }}</div>
            @if ($withdrawals->isEmpty())
                <div class="card-body text-center text-body-secondary">{{ __('You have not withdrawn anything yet.') }}</div>
            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>{{ __('When') }}</th>
                                <th>{{ __('bKash number') }}</th>
                                <th>{{ __('Amount') }}</th>
                                <th>{{ __('Status') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($withdrawals as $withdrawal)
                                <tr>
                                    <td>{{ $withdrawal->requested_at->format('d M Y, h:i A') }}</td>
                                    <td>{{ $withdrawal->bkash_number }}</td>
                                    <td>BDT {{ number_format((float) $withdrawal->amount, 2) }}</td>
                                    <td><span class="badge text-bg-success">{{ $withdrawal->status->label() }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="card-footer bg-white">{{ $withdrawals->links('pagination::bootstrap-5') }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
