
<x-app-layout>
    <x-slot name="header">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h1 class="h4 mb-1">Available Errands</h1>
                <p class="text-muted mb-0">Find errands available in your district.</p>
            </div>
            <span class="badge bg-primary">
                {{ $errands->total() }} Available
            </span>
        </div>
    </x-slot>

    <div class="container">

        @if (session('success'))
            <div class="alert alert-success">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="alert alert-danger">
                {{ session('error') }}
            </div>
        @endif

        @if ($errands->isEmpty())
            <div class="card shadow-sm">
                <div class="card-body text-center py-5">
                    <h2 class="h5">No errands available right now</h2>
                    <p class="text-muted mb-0">
                        New errands from your district will appear here.
                    </p>
                </div>
            </div>
        @else
            <div class="row g-3">
                @foreach ($errands as $errand)
                    <div class="col-12">
                        <div class="card shadow-sm">
                            <div class="card-body">

                                <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                                    <div>
                                        <h2 class="h5 mb-2">
                                            {{ $errand->category->name }}
                                        </h2>

                                        @if ($errand->is_urgent)
                                            <span class="badge bg-danger">Urgent</span>
                                        @else
                                            <span class="badge bg-secondary">Regular</span>
                                        @endif
                                    </div>

                                    <span class="badge bg-success">Open</span>
                                </div>

                                <p class="mt-3 mb-3">
                                    {{ $errand->description }}
                                </p>

                                <div class="row text-muted small g-2">
                                    <div class="col-md-4">
                                        <strong>Family member:</strong>
                                        {{ $errand->familyMember->name }}
                                    </div>

                                    <div class="col-md-4">
                                        <strong>District:</strong>
                                        {{ $errand->familyMember->district }}
                                    </div>

                                    <div class="col-md-4">
                                        <strong>Scheduled:</strong>
                                        {{ $errand->scheduled_at->format('d M Y, h:i A') }}
                                    </div>
                                </div>

                                <hr>

                                <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                                    <div>
                                        <span class="text-muted small">Service fee</span>
                                        <div class="fw-bold">
                                            ৳{{ number_format((float) $errand->service_fee, 2) }}
                                        </div>
                                    </div>

                                    <div class="d-flex align-items-center gap-3">
                                        <span class="text-muted small">
                                            Errand #{{ $errand->id }}
                                        </span>

                                        <form method="POST"
                                              action="{{ route('runner.errands.accept', $errand) }}">
                                            @csrf

                                            <button type="submit" class="btn btn-primary">
                                                Accept Errand
                                            </button>
                                        </form>
                                    </div>
                                </div>

                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            {{ $errands->links('pagination::bootstrap-5') }}
        @endif

    </div>
</x-app-layout>
