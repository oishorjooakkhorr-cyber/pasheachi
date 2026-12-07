<x-app-layout>
    <x-slot name="header">
        <div>
            <h1 class="h4 mb-1">Runner Trust Profile</h1>
            <p class="text-muted mb-0">
                View your trust level and performance statistics.
            </p>
        </div>
    </x-slot>

    <div class="container">

        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
                    <div>
                        <h2 class="h5 mb-1">{{ $runner->name }}</h2>
                        <p class="text-muted mb-0">{{ $runner->email }}</p>
                    </div>

                    <div class="text-end">
                        <span class="text-muted small d-block mb-1">
                            Current Trust Level
                        </span>

                        @if ($trustLevel)
                            <span class="badge fs-6
                                @if ($trustLevel->value === 'gold')
                                    bg-warning text-dark
                                @elseif ($trustLevel->value === 'silver')
                                    bg-secondary
                                @else
                                    bg-dark
                                @endif
                            ">
                                {{ $trustLevel->label() }}
                            </span>
                        @else
                            <span class="badge bg-secondary">
                                Not assigned
                            </span>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="card shadow-sm h-100">
                    <div class="card-body">
                        <p class="text-muted mb-2">Completed Errands</p>
                        <h2 class="display-6 mb-0">
                            {{ $completedErrandsCount }}
                        </h2>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card shadow-sm h-100">
                    <div class="card-body">
                        <p class="text-muted mb-2">Average Rating</p>

                        @if ($averageRating !== null)
                            <h2 class="display-6 mb-0">
                                {{ number_format((float) $averageRating, 1) }}
                                <span class="fs-5 text-muted">/ 5</span>
                            </h2>
                        @else
                            <h2 class="h4 text-muted mb-0">
                                No reviews yet
                            </h2>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card shadow-sm h-100">
                    <div class="card-body">
                        <p class="text-muted mb-2">Upheld Disputes</p>
                        <h2 class="display-6 mb-0">
                            {{ $upheldDisputesCount }}
                        </h2>
                    </div>
                </div>
            </div>
        </div>

        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <h2 class="h5 mb-3">How Trust Levels Work</h2>

                <div class="mb-3">
                    <span class="badge bg-dark">Bronze</span>
                    <p class="text-muted small mt-1 mb-0">
                        Entry-level trust status for runners.
                    </p>
                </div>

                <div class="mb-3">
                    <span class="badge bg-secondary">Silver</span>
                    <p class="text-muted small mt-1 mb-0">
                        An intermediate trust level.
                    </p>
                </div>

                <div>
                    <span class="badge bg-warning text-dark">Gold</span>
                    <p class="text-muted small mt-1 mb-0">
                        The highest trust level. Only Gold runners can
                        accept high-value errands.
                    </p>
                </div>

                <hr>

                <p class="text-muted small mb-0">
                    Trust levels are evaluated using completed errands,
                    average ratings and upheld disputes. The numerical
                    qualification rules must be configured according
                    to the project's agreed requirements.
                </p>
            </div>
        </div>

        <a href="{{ route('runner.errands.index') }}"
           class="btn btn-outline-primary">
            Browse Available Errands
        </a>

        <a href="{{ route('runner.errands.mine') }}"
           class="btn btn-outline-secondary">
            My Errands
        </a>

    </div>
</x-app-layout>