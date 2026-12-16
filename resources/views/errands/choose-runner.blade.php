<x-app-layout>
    <x-slot name="header">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
            <h2 class="h4 mb-0">{{ __('Choose a runner') }}</h2>

            <a href="{{ route('errands.awaiting-runner') }}" class="btn btn-outline-secondary">
                {{ __('Back') }}
            </a>
        </div>
    </x-slot>

    <div class="container">
        @if (session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif

        <x-input-error :messages="$errors->get('runner_id')" class="mb-3" />

        <div class="card shadow-sm mb-4">
            <div class="card-body p-4">
                <h3 class="h6 mb-1">{{ $errand->category->name }}</h3>
                <p class="mb-2">{{ $errand->description }}</p>
                <p class="small text-body-secondary mb-0">
                    {{ __('For') }} {{ $errand->familyMember->name }} · {{ $errand->familyMember->district }}
                    · {{ $errand->scheduled_at->format('d M Y, H:i') }}
                </p>
            </div>
        </div>

        @if ($runners->isEmpty())
            <div class="card shadow-sm">
                <div class="card-body p-4 text-center">
                    {{ __('No verified runners in :district yet.', ['district' => $errand->familyMember->district]) }}
                </div>
            </div>
        @else
            <div class="card shadow-sm mb-3">
                <div class="card-body p-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <span>{{ __('Let the system pick the best available runner in :district.', ['district' => $errand->familyMember->district]) }}</span>

                    <form method="POST" action="{{ route('errands.auto-assign', $errand) }}">
                        @csrf
                        <x-primary-button>{{ __('Auto-assign') }}</x-primary-button>
                    </form>
                </div>
            </div>

            <div class="card shadow-sm">
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>{{ __('Runner') }}</th>
                                <th>{{ __('Trust level') }}</th>
                                <th>{{ __('Rating') }}</th>
                                <th>{{ __('Completed') }}</th>
                                <th class="text-end">{{ __('Action') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($runners as $runner)
                                <tr>
                                    <td class="fw-semibold">{{ $runner->name }}</td>
                                    <td>
                                        <span class="badge {{ $runner->trust_level?->value === 'gold' ? 'text-bg-warning' : ($runner->trust_level?->value === 'silver' ? 'text-bg-light border' : 'text-bg-secondary') }}">
                                            {{ $runner->trust_level?->label() ?? 'Bronze' }}
                                        </span>
                                    </td>
                                    <td>
                                        @if ($runner->average_rating !== null)
                                            {{ number_format($runner->average_rating, 1) }} / 5
                                        @else
                                            <span class="text-body-secondary">{{ __('No ratings yet') }}</span>
                                        @endif
                                    </td>
                                    <td>{{ $runner->completed_count }}</td>
                                    <td class="text-end text-nowrap">
                                        @if ($matcher->isAvailable($runner) && $matcher->canTake($errand, $runner))
                                            <form method="POST" action="{{ route('errands.assign-runner', $errand) }}" class="d-inline">
                                                @csrf
                                                <input type="hidden" name="runner_id" value="{{ $runner->id }}">
                                                <button type="submit" class="btn btn-sm btn-outline-primary">
                                                    {{ __('Choose') }}
                                                </button>
                                            </form>
                                        @else
                                            @if (! $matcher->canTake($errand, $runner))
                                                <span class="badge text-bg-warning">{{ __('Gold runners only') }}</span>
                                            @else
                                                <span class="badge text-bg-secondary">{{ __('Busy') }}</span>
                                            @endif
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
</x-app-layout>
