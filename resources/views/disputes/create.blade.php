<x-app-layout>
    <x-slot name="header">
        <h2 class="h4 mb-0">{{ __('Report a problem') }}</h2>
    </x-slot>

    <div class="container" style="max-width: 720px;">
        <div class="card shadow-sm mb-4">
            <div class="card-body p-4">
                <h3 class="h6 mb-1">#{{ $errand->id }} {{ $errand->category->name }}</h3>
                <div class="small text-body-secondary mb-2">
                    {{ __('For') }} {{ $errand->familyMember?->name }},
                    {{ __('runner') }}: {{ $errand->runner?->name ?? '-' }}
                </div>
                <p class="mb-0">{{ $errand->description }}</p>
                <p class="small text-body-secondary mt-2 mb-0">
                    {{ __('You paid') }} BDT {{ number_format((float) $errand->payment->amount_bdt, 2) }}.
                    {{ __('An admin will look at the runner\'s photos and receipts, then refund you fully, partly, or not at all.') }}
                </p>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-body p-4">
                <form method="POST" action="{{ route('disputes.store', $errand) }}">
                    @csrf

                    <div class="mb-3">
                        <x-input-label for="reason" :value="__('What went wrong?')" />
                        <select id="reason" name="reason" class="form-select" required>
                            <option value="">{{ __('Choose a reason') }}</option>
                            @foreach ($reasons as $reason)
                                <option value="{{ $reason }}" @selected(old('reason') === $reason)>{{ $reason }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('reason')" />
                    </div>

                    <div class="mb-4">
                        <x-input-label for="description" :value="__('Tell us what happened')" />
                        <textarea id="description" name="description" rows="5" class="form-control" maxlength="2000" required>{{ old('description') }}</textarea>
                        <x-input-error :messages="$errors->get('description')" />
                    </div>

                    <div class="d-flex justify-content-end gap-2">
                        <a href="{{ route('client.errands.index') }}" class="btn btn-outline-secondary">{{ __('Cancel') }}</a>
                        <x-primary-button>{{ __('Send report') }}</x-primary-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
