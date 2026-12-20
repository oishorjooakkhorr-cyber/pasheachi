@php
    $errand = $dispute->errand;
    $payment = $errand->payment;
    $isOpen = $dispute->status->value === 'open';
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
            <h2 class="h4 mb-0">{{ __('Dispute') }} #{{ $dispute->id }}</h2>
            <a href="{{ route('admin.disputes.index') }}" class="btn btn-outline-secondary btn-sm">&larr; {{ __('All disputes') }}</a>
        </div>
    </x-slot>

    <div class="container">
        <x-auth-session-status class="mb-3" :status="session('status')" />

        @if (session('error'))
            <div class="alert alert-danger py-2 small" role="alert">{{ session('error') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="row g-4">
            <div class="col-lg-7">
                <div class="card shadow-sm mb-4">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <h3 class="h6 mb-0">{{ $dispute->reason }}</h3>
                            <span class="badge {{ $isOpen ? 'text-bg-warning' : ($dispute->status->value === 'resolved' ? 'text-bg-success' : 'text-bg-secondary') }}">
                                {{ $dispute->status->label() }}
                            </span>
                        </div>
                        <p class="mb-0">{{ $dispute->description }}</p>
                        <div class="small text-body-secondary mt-2">
                            {{ __('Raised by') }} {{ $errand->client?->name }}, {{ $dispute->created_at->format('d M Y, h:i A') }}
                        </div>
                    </div>
                </div>

                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-white fw-semibold">{{ __('The errand') }}</div>
                    <div class="card-body">
                        <p class="mb-1"><strong>#{{ $errand->id }}</strong> {{ $errand->category->name }}, {{ __('for') }} {{ $errand->familyMember?->name }} ({{ $errand->familyMember?->district }})</p>
                        <p class="mb-1">{{ $errand->description }}</p>
                        <p class="small text-body-secondary mb-0">
                            {{ __('Runner') }}: {{ $errand->runner?->name ?? '-' }}
                            @if ($errand->completed_at)
                                , {{ __('completed') }} {{ $errand->completed_at->format('d M Y, h:i A') }}
                            @endif
                        </p>
                    </div>
                </div>

                <div class="card shadow-sm">
                    <div class="card-header bg-white fw-semibold">{{ __('Proof uploaded by the runner') }}</div>
                    @if ($errand->proofs->isEmpty())
                        <div class="card-body text-body-secondary">{{ __('The runner uploaded no proof.') }}</div>
                    @else
                        <ul class="list-group list-group-flush">
                            @foreach ($errand->proofs as $proof)
                                <li class="list-group-item d-flex justify-content-between align-items-start gap-3">
                                    <div>
                                        <span class="badge text-bg-light border">{{ ucfirst($proof->type) }}</span>
                                        <span class="small text-body-secondary">{{ $proof->uploaded_at?->format('d M Y, h:i A') }}</span>
                                        @if ($proof->note)
                                            <div class="small mt-1">{{ $proof->note }}</div>
                                        @endif
                                    </div>
                                    <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($proof->file_path) }}"
                                       target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-primary">
                                        {{ __('Open') }}
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-white fw-semibold">{{ __('Payment') }}</div>
                    <div class="card-body">
                        @if ($payment)
                            <dl class="row small mb-0">
                                <dt class="col-6">{{ __('Paid') }}</dt>
                                <dd class="col-6 text-end">BDT {{ number_format((float) $payment->amount_bdt, 2) }}</dd>
                                <dt class="col-6">{{ __('Commission') }}</dt>
                                <dd class="col-6 text-end">BDT {{ number_format((float) $payment->commission, 2) }}</dd>
                                <dt class="col-6">{{ __('Runner received') }}</dt>
                                <dd class="col-6 text-end">BDT {{ number_format($payment->runnerShare(), 2) }}</dd>
                                <dt class="col-6">{{ __('Status') }}</dt>
                                <dd class="col-6 text-end">{{ $payment->status->label() }}</dd>
                            </dl>
                        @else
                            <p class="mb-0 text-body-secondary">{{ __('This errand has no payment.') }}</p>
                        @endif
                    </div>
                </div>

                @if ($isOpen && $payment)
                    <div class="card shadow-sm mb-4">
                        <div class="card-header bg-white fw-semibold">{{ __('Refund the client') }}</div>
                        <div class="card-body">
                            <form method="POST" action="{{ route('admin.disputes.resolve', $dispute) }}">
                                @csrf
                                @method('PATCH')

                                <div class="mb-3">
                                    <x-input-label for="refund_amount" :value="__('Refund amount (BDT, at most the amount paid)')" />
                                    <x-text-input id="refund_amount" name="refund_amount" type="number" step="0.01" min="0.01"
                                                  :value="old('refund_amount', $payment->amount_bdt)" required />
                                </div>

                                <div class="mb-3">
                                    <x-input-label for="resolve_note" :value="__('Note to the client')" />
                                    <textarea id="resolve_note" name="resolution_note" rows="3" class="form-control" required>{{ old('resolution_note') }}</textarea>
                                </div>

                                <x-primary-button class="w-100">{{ __('Refund and resolve') }}</x-primary-button>
                            </form>
                        </div>
                    </div>
                @endif

                @if ($isOpen)
                    <div class="card shadow-sm">
                        <div class="card-header bg-white fw-semibold">{{ __('Reject the dispute') }}</div>
                        <div class="card-body">
                            <form method="POST" action="{{ route('admin.disputes.reject', $dispute) }}">
                                @csrf
                                @method('PATCH')

                                <div class="mb-3">
                                    <x-input-label for="reject_note" :value="__('Reason for rejecting')" />
                                    <textarea id="reject_note" name="resolution_note" rows="3" class="form-control" required></textarea>
                                </div>

                                <button type="submit" class="btn btn-outline-danger w-100">{{ __('Reject, no refund') }}</button>
                            </form>
                        </div>
                    </div>
                @else
                    <div class="card shadow-sm">
                        <div class="card-header bg-white fw-semibold">{{ __('Decision') }}</div>
                        <div class="card-body small">
                            <p class="mb-1">
                                {{ $dispute->status->label() }}
                                @if ($dispute->refund_amount)
                                    : BDT {{ number_format((float) $dispute->refund_amount, 2) }} {{ __('refunded') }}
                                @endif
                            </p>
                            <p class="mb-1">{{ $dispute->resolution_note }}</p>
                            <p class="text-body-secondary mb-0">{{ __('by') }} {{ $dispute->resolvedBy?->name }}</p>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
