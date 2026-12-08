<x-app-layout>
    <div class="container py-4" style="max-width: 700px;">
        <a href="{{ route('client.errands.index') }}" class="btn btn-link px-0 mb-2">&larr; My errands</a>

        <div class="card mb-4">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <h1 class="h4 mb-1">{{ $errand->category->name }}</h1>
                    @if ($errand->is_urgent)
                        <span class="badge bg-danger">Urgent</span>
                    @endif
                </div>
                <div class="text-body-secondary mb-2">For {{ $errand->familyMember?->name }}</div>
                <p class="mb-2">{{ $errand->description }}</p>
                <dl class="row mb-0 small">
                    <dt class="col-sm-4">Scheduled</dt>
                    <dd class="col-sm-8">{{ $errand->scheduled_at->format('d M Y, h:i A') }}</dd>
                    <dt class="col-sm-4">Runner</dt>
                    <dd class="col-sm-8">{{ $errand->runner?->name ?? 'Not assigned yet' }}</dd>
                </dl>
            </div>
        </div>

        <h2 class="h5">Progress</h2>
        <ul class="list-group mb-2">
            @foreach ($steps as $step)
                <li class="list-group-item d-flex justify-content-between align-items-center
                    {{ $step['state'] === 'current' ? 'list-group-item-primary fw-semibold' : '' }}
                    {{ $step['state'] === 'upcoming' ? 'text-body-secondary' : '' }}">
                    <div>
                        {{ $step['label'] }}
                        <div class="small fw-normal">
                            {{ $step['time'] ? $step['time']->format('d M Y, h:i A') : '-' }}
                        </div>
                    </div>
                    @if ($step['state'] === 'done')
                        <span class="badge bg-success">Done</span>
                    @elseif ($step['state'] === 'current')
                        <span class="badge bg-primary">Current</span>
                    @else
                        <span class="badge bg-secondary">Waiting</span>
                    @endif
                </li>
            @endforeach
        </ul>

        @if ($errand->status !== \App\Enums\ErrandStatus::Completed)
            <p class="small text-body-secondary">This page updates by itself when the runner moves to the next step.</p>

            <script>
                const currentStatus = @json($errand->status->value);

                setInterval(async () => {
                    try {
                        const response = await fetch(@json(route('client.errands.status', $errand)), {
                            headers: { 'Accept': 'application/json' },
                        });
                        if (!response.ok) return;
                        const data = await response.json();
                        if (data.status !== currentStatus) {
                            window.location.reload();
                        }
                    } catch (error) {
                        // network hiccup: try again at the next tick
                    }
                }, 5000);
            </script>
        @endif
    </div>
</x-app-layout>