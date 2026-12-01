<x-app-layout>
    <x-slot name="header">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h1 class="h4 mb-1">My Errands</h1>
                <p class="text-muted mb-0">Manage your assigned errands and upload proof.</p>
            </div>

            <span class="badge bg-primary">
                {{ $errands->count() }} Active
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

        @if ($errors->any())
            <div class="alert alert-danger">
                <strong>Please fix the following errors:</strong>
                <ul class="mb-0 mt-2">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="mb-3">
            <a href="{{ route('runner.errands.index') }}" class="btn btn-outline-secondary">
                Browse Available Errands
            </a>
        </div>

        @if ($errands->isEmpty())
            <div class="card shadow-sm">
                <div class="card-body text-center py-5">
                    <h2 class="h5">No active errands</h2>
                    <p class="text-muted mb-3">
                        Errands you accept will appear here.
                    </p>

                    <a href="{{ route('runner.errands.index') }}" class="btn btn-primary">
                        Find Errands
                    </a>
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

                                        <span class="text-muted small">
                                            Errand #{{ $errand->id }}
                                        </span>
                                    </div>

                                    <span class="badge
                                        @if ($errand->status->value === 'accepted')
                                            bg-primary
                                        @elseif ($errand->status->value === 'on_the_way')
                                            bg-info text-dark
                                        @else
                                            bg-warning text-dark
                                        @endif
                                    ">
                                        {{ $errand->status->label() }}
                                    </span>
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

                                <h3 class="h6 mb-3">Update Progress</h3>

                                @if ($errand->status->value === 'accepted')
                                    <form method="POST"
                                          action="{{ route('runner.errands.status', $errand) }}">
                                        @csrf
                                        @method('PATCH')

                                        <input type="hidden" name="status" value="on_the_way">

                                        <button type="submit" class="btn btn-primary">
                                            Mark as On the Way
                                        </button>
                                    </form>

                                @elseif ($errand->status->value === 'on_the_way')
                                    <form method="POST"
                                          action="{{ route('runner.errands.status', $errand) }}">
                                        @csrf
                                        @method('PATCH')

                                        <input type="hidden" name="status" value="in_progress">

                                        <button type="submit" class="btn btn-primary">
                                            Mark as In Progress
                                        </button>
                                    </form>

                                @else
                                    <p class="text-muted small mb-0">
                                        Errand is in progress. Upload proof when ready.
                                    </p>
                                @endif

                                @if ($errand->status->value === 'in_progress')
                                    <hr>

                                    <div class="p-3 border rounded bg-light">
                                        <h3 class="h6 mb-2">
                                            Family OTP Confirmation
                                        </h3>

                                        <p class="text-muted small">
                                            Collect the six-digit OTP from the family member
                                            during handover. Enter it below to complete this errand.
                                        </p>

                                        <form method="POST"
                                              action="{{ route('runner.errands.confirm', $errand) }}">
                                            @csrf

                                            <div class="mb-3">
                                                <label for="otp-{{ $errand->id }}" class="form-label">
                                                    Enter Family OTP
                                                </label>

                                                <input
                                                    type="text"
                                                    class="form-control"
                                                    id="otp-{{ $errand->id }}"
                                                    name="otp_code"
                                                    inputmode="numeric"
                                                    pattern="[0-9]{6}"
                                                    minlength="6"
                                                    maxlength="6"
                                                    autocomplete="one-time-code"
                                                    placeholder="Enter 6-digit OTP"
                                                    required
                                                >
                                            </div>

                                            <button type="submit" class="btn btn-success">
                                                Verify OTP & Complete Errand
                                            </button>
                                        </form>
                                    </div>
                                @endif

                                <hr>

                                <h3 class="h6 mb-3">Upload Proof</h3>

                                <form method="POST"
                                      action="{{ route('runner.errands.proof', $errand) }}"
                                      enctype="multipart/form-data">

                                    @csrf

                                    <div class="mb-3">
                                        <label for="proof-{{ $errand->id }}" class="form-label">
                                            Photo or receipt
                                        </label>

                                        <input
                                            type="file"
                                            class="form-control"
                                            id="proof-{{ $errand->id }}"
                                            name="proof"
                                            accept=".jpg,.jpeg,.png,.pdf"
                                            required
                                        >

                                        <div class="form-text">
                                            Allowed: JPG, JPEG, PNG, PDF. Maximum size: 5 MB.
                                        </div>
                                    </div>

                                    <div class="mb-3">
                                        <label for="note-{{ $errand->id }}" class="form-label">
                                            Note (optional)
                                        </label>

                                        <textarea
                                            class="form-control"
                                            id="note-{{ $errand->id }}"
                                            name="note"
                                            rows="2"
                                            maxlength="2000"
                                            placeholder="Add details about this proof..."
                                        ></textarea>
                                    </div>

                                    <button type="submit" class="btn btn-success">
                                        Upload Proof
                                    </button>
                                </form>

                                @if ($errand->proofs->isNotEmpty())
                                    <hr>

                                    <h3 class="h6 mb-3">
                                        Uploaded Proofs ({{ $errand->proofs->count() }})
                                    </h3>

                                    <div class="list-group">
                                        @foreach ($errand->proofs as $proof)
                                            <div class="list-group-item">
                                                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                                                    <div>
                                                        <strong>
                                                            {{ ucfirst($proof->type) }}
                                                        </strong>

                                                        <div class="text-muted small">
                                                            {{ $proof->uploaded_at->format('d M Y, h:i A') }}
                                                        </div>

                                                        @if ($proof->note)
                                                            <p class="mb-0 mt-2">
                                                                {{ $proof->note }}
                                                            </p>
                                                        @endif
                                                    </div>

                                                    <a
                                                        href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($proof->file_path) }}"
                                                        target="_blank"
                                                        rel="noopener noreferrer"
                                                        class="btn btn-sm btn-outline-primary"
                                                    >
                                                        View Proof
                                                    </a>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif

                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

    </div>
</x-app-layout>
