<x-app-layout>
    @php
        $badge = match ($runner->verification_status) {
            \App\Enums\VerificationStatus::Approved => 'bg-success',
            \App\Enums\VerificationStatus::Rejected => 'bg-danger',
            default => 'bg-warning text-dark',
        };
    @endphp

    <div class="container py-4" style="max-width: 800px;">
        <a href="{{ route('admin.runners.index') }}" class="btn btn-link px-0 mb-2">&larr; Back to runners</a>

        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        <div class="card mb-3">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <h1 class="h4 mb-1">{{ $runner->name }}</h1>
                        <div class="text-body-secondary">{{ $runner->email }}</div>
                    </div>
                    <span class="badge {{ $badge }}">{{ $runner->verification_status?->label() }}</span>
                </div>

                @if ($runner->profile_photo)
                    <img src="{{ asset('storage/'.$runner->profile_photo) }}" alt="Profile photo"
                         class="img-thumbnail mb-3" style="max-height: 160px;">
                @endif

                <dl class="row mb-0">
                    <dt class="col-sm-4">Phone</dt>
                    <dd class="col-sm-8">{{ $runner->phone ?? '-' }}</dd>

                    <dt class="col-sm-4">District</dt>
                    <dd class="col-sm-8">{{ $runner->district ?? '-' }}</dd>

                    <dt class="col-sm-4">Signed up</dt>
                    <dd class="col-sm-8">{{ $runner->created_at->format('d M Y, H:i') }}</dd>

                    @if ($runner->verified_at)
                        <dt class="col-sm-4">Reviewed</dt>
                        <dd class="col-sm-8">
                            {{ $runner->verified_at->format('d M Y, H:i') }}
                            @if ($runner->verifiedBy) by {{ $runner->verifiedBy->name }} @endif
                        </dd>
                    @endif

                    @if ($runner->rejection_reason)
                        <dt class="col-sm-4">Rejection reason</dt>
                        <dd class="col-sm-8">{{ $runner->rejection_reason }}</dd>
                    @endif
                </dl>
            </div>
        </div>

        <h2 class="h5">Documents</h2>
        <ul class="list-group mb-4">
            <li class="list-group-item d-flex justify-content-between align-items-center">
                National ID
                @if ($runner->nid_document)
                    <a href="{{ route('admin.runners.document', [$runner, 'nid']) }}" target="_blank"
                       class="btn btn-sm btn-outline-primary">View</a>
                @else
                    <span class="text-body-secondary">Not uploaded</span>
                @endif
            </li>
            <li class="list-group-item d-flex justify-content-between align-items-center">
                Police clearance
                @if ($runner->police_clearance)
                    <a href="{{ route('admin.runners.document', [$runner, 'police']) }}" target="_blank"
                       class="btn btn-sm btn-outline-primary">View</a>
                @else
                    <span class="text-body-secondary">Not uploaded</span>
                @endif
            </li>
        </ul>

        @if ($runner->verification_status !== \App\Enums\VerificationStatus::Approved)
            <form method="POST" action="{{ route('admin.runners.approve', $runner) }}" class="mb-4">
                @csrf
                @method('PATCH')
                <button class="btn btn-success">Approve runner</button>
            </form>
        @endif

        @if ($runner->verification_status !== \App\Enums\VerificationStatus::Rejected)
            <form method="POST" action="{{ route('admin.runners.reject', $runner) }}">
                @csrf
                @method('PATCH')
                <div class="mb-2">
                    <label for="rejection_reason" class="form-label">Reason for rejecting</label>
                    <textarea id="rejection_reason" name="rejection_reason" rows="3"
                              class="form-control @error('rejection_reason') is-invalid @enderror">{{ old('rejection_reason') }}</textarea>
                    @error('rejection_reason') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <button class="btn btn-outline-danger">Reject runner</button>
            </form>
        @endif
    </div>
</x-app-layout>