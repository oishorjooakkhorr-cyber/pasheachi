<x-app-layout>
    <x-slot name="header">
        <h1 class="h4 mb-1">Runner Trust Profile</h1>
        <p class="text-muted mb-0">Your trust level and performance statistics.</p>
    </x-slot>

    <div class="container">
        <div class="card shadow-sm mb-4">
            <div class="card-body d-flex align-items-center justify-content-between flex-wrap gap-3 p-3 p-md-4">
                <div>
                    <h2 class="h5 mb-1">{{ $runner->name }}</h2>
                    <p class="text-muted mb-0">{{ $runner->district }} · {{ $runner->email }}</p>
                </div>
                <div>
                    <span class="small text-muted d-block mb-1">Current Trust Level</span>
                    <span class="badge fs-6 {{ match ($trustLevel->value) {
                        'gold' => 'bg-warning text-dark',
                        'silver' => 'bg-secondary',
                        default => 'bg-dark',
                    } }}">{{ $trustLevel->label() }}</span>
                </div>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-sm-4">
                <div class="card shadow-sm h-100">
                    <div class="card-body">
                        <p class="text-muted mb-2">Completed Errands</p>
                        <div class="display-6 fw-semibold">{{ $completedErrandsCount }}</div>
                    </div>
                </div>
            </div>
            <div class="col-sm-4">
                <div class="card shadow-sm h-100">
                    <div class="card-body">
                        <p class="text-muted mb-2">Average Rating</p>
                        @if ($averageRating !== null)
                            <div class="display-6 fw-semibold">{{ number_format($averageRating, 1) }} <small class="fs-5 text-muted">/ 5</small></div>
                        @else
                            <p class="h5 text-muted mb-0">No reviews yet</p>
                        @endif
                    </div>
                </div>
            </div>
            <div class="col-sm-4">
                <div class="card shadow-sm h-100">
                    <div class="card-body">
                        <p class="text-muted mb-2">Upheld Disputes</p>
                        <div class="display-6 fw-semibold">{{ $upheldDisputesCount }}</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card shadow-sm mb-4">
            <div class="card-body p-3 p-md-4">
                <h2 class="h5 mb-3">Trust Level Requirements</h2>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Level</th>
                                <th>Completed errands</th>
                                <th>Average rating</th>
                                <th>Upheld disputes</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <th><span class="badge bg-dark">Bronze</span></th>
                                <td colspan="3">Entry level / fallback</td>
                            </tr>
                            @foreach (['silver', 'gold'] as $level)
                                @php($rules = $trustRules[$level] ?? [])
                                <tr>
                                    <th><span class="badge {{ $level === 'gold' ? 'bg-warning text-dark' : 'bg-secondary' }}">{{ ucfirst($level) }}</span></th>
                                    <td>{{ $rules['minimum_completed_errands'] ?? 'Not set' }}</td>
                                    <td>{{ is_numeric($rules['minimum_average_rating'] ?? null) ? number_format($rules['minimum_average_rating'], 1).'+' : 'Not set' }}</td>
                                    <td>{{ is_numeric($rules['maximum_upheld_disputes'] ?? null) ? 'At most '.$rules['maximum_upheld_disputes'] : 'No limit' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if (is_numeric($highValueThreshold))
                    <p class="small text-muted mb-0 mt-3">
                        Only Gold runners can accept errands worth more than ৳{{ number_format((float) $highValueThreshold, 2) }}.
                    </p>
                @endif
            </div>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('runner.errands.index') }}" class="btn btn-primary">Browse Available Errands</a>
            <a href="{{ route('runner.errands.mine') }}" class="btn btn-outline-secondary">My Errands</a>
        </div>
    </div>
</x-app-layout>
