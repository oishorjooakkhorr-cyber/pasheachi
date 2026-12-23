<x-app-layout>
    <x-slot name="header">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h1 class="h4 mb-1">Available Errands</h1>
                <p class="text-muted mb-0">Find open errands in your district.</p>
            </div>
            <a href="{{ route('runner.errands.mine') }}" class="btn btn-outline-primary">My Errands</a>
        </div>
    </x-slot>

    <div class="container">
        @if (session('success'))
            <div class="alert alert-success" role="status">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
        @endif

        <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
            <span class="badge bg-primary">{{ $errands->total() }} Available</span>
            <span class="badge {{ $activeCount >= $activeLimit ? 'bg-warning text-dark' : 'bg-secondary' }}">
                {{ $activeCount }} / {{ $activeLimit }} Active
            </span>
        </div>

        @if ($activeCount >= $activeLimit)
            <div class="alert alert-warning">
                You have reached your active errand limit. Complete an existing errand before accepting another.
            </div>
        @endif

        @forelse ($errands as $errand)
            @php
                $requiresGold = in_array($errand->id, $highValueIds, true);
                $blocked = ($requiresGold && ! $isGold) || $activeCount >= $activeLimit;
            @endphp
            <article class="card shadow-sm mb-3 {{ $errand->is_urgent ? 'border-danger' : '' }}">
                <div class="card-body p-3 p-md-4">
                    <div class="d-flex align-items-start justify-content-between flex-wrap gap-2">
                        <div>
                            <h2 class="h5 mb-2">{{ $errand->category->name }}</h2>
                            @if ($errand->is_urgent)
                                <span class="badge bg-danger">Urgent</span>
                            @else
                                <span class="badge bg-secondary">Regular</span>
                            @endif
                            @if ($requiresGold)
                                <span class="badge bg-warning text-dark">Gold only</span>
                            @endif
                        </div>
                        <span class="text-muted small">#{{ $errand->id }}</span>
                    </div>

                    <p class="my-3">{{ $errand->description }}</p>

                    <dl class="row text-muted small mb-0 g-2">
                        <div class="col-sm-6">
                            <dt>District</dt>
                            <dd class="mb-0">{{ $errand->familyMember->district }}</dd>
                        </div>
                        <div class="col-sm-6">
                            <dt>Scheduled</dt>
                            <dd class="mb-0">{{ $errand->scheduled_at->format('d M Y, h:i A') }}</dd>
                        </div>
                    </dl>

                    <hr>

                    <div class="d-flex justify-content-between align-items-end flex-wrap gap-3">
                        <div class="d-flex flex-wrap gap-4">
                            <div>
                                <span class="text-muted small">Service fee</span>
                                <div class="fw-semibold">৳{{ number_format((float) $errand->service_fee, 2) }}</div>
                            </div>
                            @if ($errand->is_urgent)
                                <div>
                                    <span class="text-muted small">Priority fee</span>
                                    <div class="fw-semibold text-danger">৳{{ number_format((float) $errand->priority_fee, 2) }}</div>
                                </div>
                            @endif
                            <div>
                                <span class="text-muted small">Total errand value</span>
                                <div class="fw-bold">৳{{ number_format($errand->total_cost, 2) }}</div>
                            </div>
                        </div>
                        <form method="POST" action="{{ route('runner.errands.accept', $errand) }}" class="text-end">
                            @csrf
                            <button type="submit" class="btn btn-primary" @disabled($blocked)>
                                Accept Errand
                            </button>
                            @if ($requiresGold && ! $isGold)
                                <div class="small text-muted mt-1">Requires Gold trust level.</div>
                            @elseif ($activeCount >= $activeLimit)
                                <div class="small text-muted mt-1">Active errand limit reached.</div>
                            @endif
                        </form>
                    </div>
                </div>
            </article>
        @empty
            <div class="card shadow-sm">
                <div class="card-body text-center py-5">
                    <h2 class="h5">No errands available right now</h2>
                    <p class="text-muted mb-0">New errands from your district will appear here.</p>
                </div>
            </div>
        @endforelse

        {{ $errands->links('pagination::bootstrap-5') }}
    </div>
</x-app-layout>
