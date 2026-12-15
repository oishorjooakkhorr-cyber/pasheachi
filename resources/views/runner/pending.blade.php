<x-guest-layout>
    <h1 class="h4 mb-3">Your runner account</h1>

    @if ($runner->verification_status === \App\Enums\VerificationStatus::Approved)
        <div class="alert alert-success">
            Your account is approved. You can now accept errands.
        </div>
        <a href="{{ route('runner.errands.index') }}" class="btn btn-primary">Browse available errands</a>
    @elseif ($runner->verification_status === \App\Enums\VerificationStatus::Rejected)
        <div class="alert alert-danger">
            Your application was not approved.
            @if ($runner->rejection_reason)
                <div class="mt-2"><strong>Reason:</strong> {{ $runner->rejection_reason }}</div>
            @endif
        </div>
    @else
        <div class="alert alert-warning">
            Thank you, {{ $runner->name }}. We received your documents for
            <strong>{{ $runner->district }}</strong>. An admin will check them soon.
            You cannot accept errands until your account is approved.
        </div>
    @endif

    <form method="POST" action="{{ route('logout') }}" class="mt-3">
        @csrf
        <button type="submit" class="btn btn-outline-secondary btn-sm">Log out</button>
    </form>
</x-guest-layout>