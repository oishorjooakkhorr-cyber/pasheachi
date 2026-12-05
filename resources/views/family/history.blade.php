<x-app-layout>
    <x-slot name="header">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div>
                <h2 class="h4 mb-0">{{ __('Care history') }}: {{ $familyMember->name }}</h2>
                <div class="small text-body-secondary">{{ $familyMember->relation }}, {{ $familyMember->district }}</div>
            </div>

            <a href="{{ route('family.index') }}" class="btn btn-outline-secondary">
                {{ __('Back to family') }}
            </a>
        </div>
    </x-slot>

    <div class="container">
        @if ($errands->isEmpty())
            <div class="card shadow-sm">
                <div class="card-body p-4 text-center">
                    <p class="mb-3">{{ __('No errands for :name yet.', ['name' => $familyMember->name]) }}</p>
                    <a href="{{ route('errands.create') }}" class="btn btn-primary">
                        {{ __('Post an errand') }}
                    </a>
                </div>
            </div>
        @else
            @foreach ($errands as $errand)
                <div class="card shadow-sm mb-3">
                    <div class="card-body p-4">
                        <!-- Date, category and status -->
                        <div class="d-flex flex-wrap align-items-start justify-content-between gap-2 mb-2">
                            <div>
                                <div class="small text-body-secondary">{{ $errand->scheduled_at->format('d M Y, h:i A') }}</div>
                                <h3 class="h5 mb-0">{{ $errand->category->name }}</h3>
                            </div>

                            <span class="badge {{ $errand->status->badgeClass() }}">{{ $errand->status->label() }}</span>
                        </div>

                        <p class="mb-3">{{ $errand->description }}</p>

                        <!-- Runner and cost -->
                        <div class="row small mb-3">
                            <div class="col-sm-6">
                                <span class="text-body-secondary">{{ __('Runner') }}:</span>
                                {{ $errand->runner?->name ?? __('Not assigned yet') }}
                            </div>
                            <div class="col-sm-6">
                                <span class="text-body-secondary">{{ __('Cost') }}:</span>
                                <span class="fw-semibold">৳{{ number_format($errand->total_cost, 2) }}</span>
                            </div>
                        </div>

                        <!-- Proof photos and receipts -->
                        @if ($errand->proofs->isEmpty())
                            <p class="small text-body-secondary mb-0">{{ __('No proof uploaded yet.') }}</p>
                        @else
                            <h4 class="h6">{{ __('Proof') }} ({{ $errand->proofs->count() }})</h4>
                            <div class="row g-3">
                                @foreach ($errand->proofs as $proof)
                                    <div class="col-sm-6 col-lg-4">
                                        <div class="border rounded p-2 h-100">
                                            @if ($proof->type === 'photo')
                                                <a href="{{ Storage::disk('public')->url($proof->file_path) }}" target="_blank" rel="noopener">
                                                    <img src="{{ Storage::disk('public')->url($proof->file_path) }}"
                                                         alt="{{ __('Proof photo') }}" class="img-fluid rounded mb-2">
                                                </a>
                                            @else
                                                <a href="{{ Storage::disk('public')->url($proof->file_path) }}" target="_blank" rel="noopener"
                                                   class="btn btn-sm btn-outline-primary mb-2">
                                                    {{ __('Open receipt (PDF)') }}
                                                </a>
                                            @endif

                                            <div class="small text-body-secondary">{{ $proof->uploaded_at->format('d M Y, h:i A') }}</div>
                                            @if ($proof->note)
                                                <div class="small">{{ $proof->note }}</div>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach

            {{ $errands->links('pagination::bootstrap-5') }}
        @endif
    </div>
</x-app-layout>
