<x-app-layout>
    <x-slot name="header">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                My Errands
            </h2>

            <a href="{{ route('errands.create') }}" class="btn btn-primary">
                {{ __('Post an errand') }}
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <x-auth-session-status class="mb-3" :status="session('status')" />

            @if (session('error'))
                <div class="alert alert-danger py-2 small" role="alert">{{ session('error') }}</div>
            @endif

            <div class="bg-white shadow-sm sm:rounded-lg p-6">

                <h3 class="text-lg font-semibold mb-6">
                    My Errand List
                </h3>

                @forelse ($errands as $errand)
                    <div class="border rounded-lg p-5 mb-5">

                        <h4 class="font-semibold text-lg">
                            Errand #{{ $errand->id }}
                        </h4>

                        <p class="mt-2">
                            <strong>Family Member:</strong>
                            {{ $errand->familyMember->name ?? 'N/A' }}
                        </p>

                        <p>
                            <strong>Category:</strong>
                            {{ $errand->category->name ?? 'N/A' }}
                        </p>

                        <p>
                            <strong>Description:</strong>
                            {{ $errand->description }}
                        </p>

                        <p>
                            <strong>Status:</strong>
                            {{ $errand->status->label() }}
                            @if ($errand->is_urgent)
                                <span class="badge text-bg-danger ms-1">{{ __('Emergency') }}</span>
                            @endif
                        </p>

                        <div class="d-flex flex-wrap gap-2 mt-2">
                            <a href="{{ route('client.errands.track', $errand) }}" class="btn btn-sm btn-outline-primary">
                                {{ __('Track') }}
                            </a>

                            @if ($errand->status === \App\Enums\ErrandStatus::Posted && $errand->runner_id === null)
                                <a href="{{ route('errands.choose-runner', $errand) }}" class="btn btn-sm btn-primary">
                                    {{ __('Choose runner') }}
                                </a>
                            @endif

                            {{-- F8: pay for the errand, or open the receipt --}}
                            @if ($errand->payment)
                                <a href="{{ route('payments.receipt', $errand) }}" class="btn btn-sm btn-outline-success">
                                    {{ __('Receipt') }} ({{ $errand->payment->status->label() }})
                                </a>
                            @elseif ($errand->status !== \App\Enums\ErrandStatus::Completed)
                                <a href="{{ route('payments.checkout', $errand) }}" class="btn btn-sm btn-success">
                                    {{ __('Pay now') }}
                                </a>
                            @endif

                            {{-- F10: report a problem, or show how the report is going --}}
                            @if ($errand->dispute)
                                <span class="badge text-bg-secondary align-self-center">
                                    {{ __('Problem report') }}: {{ $errand->dispute->status->label() }}
                                    @if ($errand->dispute->refund_amount)
                                        (BDT {{ number_format((float) $errand->dispute->refund_amount, 2) }} {{ __('refunded') }})
                                    @endif
                                </span>
                            @elseif ($errand->status === \App\Enums\ErrandStatus::Completed && $errand->payment?->status === \App\Enums\PaymentStatus::Released)
                                <a href="{{ route('disputes.create', $errand) }}" class="btn btn-sm btn-outline-danger">
                                    {{ __('Report a problem') }}
                                </a>
                            @endif

                            {{-- F9: rate the runner once, or show the rating already given --}}
                            @if ($errand->review)
                                <span class="badge text-bg-warning align-self-center">
                                    {{ __('You rated') }} {{ $errand->review->rating }} / 5 {{ str_repeat('★', $errand->review->rating) }}
                                </span>
                            @elseif ($errand->status === \App\Enums\ErrandStatus::Completed && $errand->runner_id)
                                <a href="{{ route('reviews.create', $errand) }}" class="btn btn-sm btn-warning">
                                    {{ __('Rate runner') }}
                                </a>
                            @endif
                        </div>

                        @if ($errand->status->value === 'completed')
                            <div class="mt-4 p-4 bg-green-100 rounded">
                                <p class="font-semibold text-green-800">
                                    Errand Completed
                                </p>
                                <p class="text-sm text-green-700">
                                    Family OTP confirmation was successful.
                                </p>
                            </div>

                        @elseif ($errand->otp_code && $errand->runner_id)
                            <div class="mt-4 p-4 bg-blue-50 border border-blue-200 rounded">
                                <p class="font-semibold text-blue-800">
                                    Family Confirmation OTP
                                </p>

                                <p class="text-3xl font-bold tracking-widest mt-2">
                                    {{ $errand->otp_code }}
                                </p>

                                <p class="text-sm text-gray-600 mt-2">
                                    Share this OTP manually with your family member.
                                    The runner will collect it during handover.
                                </p>
                            </div>

                        @else
                            <p class="mt-4 text-sm text-gray-600">
                                OTP will be available after a runner accepts this errand.
                            </p>
                        @endif

                    </div>
                @empty
                    <p class="text-gray-600">
                        You have not created any errands yet.
                    </p>
                @endforelse

            </div>
        </div>
    </div>
</x-app-layout>
