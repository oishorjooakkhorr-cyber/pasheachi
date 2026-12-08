<x-app-layout>
    <x-slot name="header">
        <h2 class="h4 mb-0">{{ __('Find a runner') }}</h2>
    </x-slot>

    <div class="container">
        <x-auth-session-status class="mb-3" :status="session('status')" />

        @if ($errands->isEmpty())
            <div class="card shadow-sm">
                <div class="card-body p-4 text-center">
                    <p class="mb-3">{{ __('None of your errands is waiting for a runner.') }}</p>
                    <a href="{{ route('errands.create') }}" class="btn btn-primary">
                        {{ __('Post an errand') }}
                    </a>
                </div>
            </div>
        @else
            <div class="card shadow-sm">
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>{{ __('Errand') }}</th>
                                <th>{{ __('For') }}</th>
                                <th>{{ __('When') }}</th>
                                <th class="text-end">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($errands as $errand)
                                <tr>
                                    <td>
                                        <div class="fw-semibold">{{ $errand->category->name }}</div>
                                        <div class="small text-body-secondary">{{ \Illuminate\Support\Str::limit($errand->description, 60) }}</div>
                                    </td>
                                    <td>
                                        {{ $errand->familyMember->name }}
                                        <div class="small text-body-secondary">{{ $errand->familyMember->district }}</div>
                                    </td>
                                    <td class="text-nowrap">{{ $errand->scheduled_at->format('d M Y, H:i') }}</td>
                                    <td class="text-end text-nowrap">
                                        <a href="{{ route('errands.choose-runner', $errand) }}" class="btn btn-sm btn-primary">
                                            {{ __('Choose runner') }}
                                        </a>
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
