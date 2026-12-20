<x-app-layout>
    <x-slot name="header">
        <h2 class="h4 mb-0">{{ __('Disputes') }}</h2>
    </x-slot>

    <div class="container">
        <div class="card shadow-sm">
            @if ($disputes->isEmpty())
                <div class="card-body p-4 text-center">{{ __('No disputes yet.') }}</div>
            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>{{ __('Errand') }}</th>
                                <th>{{ __('Client') }}</th>
                                <th>{{ __('Runner') }}</th>
                                <th>{{ __('Reason') }}</th>
                                <th>{{ __('Status') }}</th>
                                <th class="text-end">{{ __('Action') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($disputes as $dispute)
                                <tr>
                                    <td>#{{ $dispute->errand_id }} {{ $dispute->errand->category->name }}</td>
                                    <td>{{ $dispute->errand->client?->name }}</td>
                                    <td>{{ $dispute->errand->runner?->name ?? '-' }}</td>
                                    <td>{{ $dispute->reason }}</td>
                                    <td>
                                        <span class="badge {{ $dispute->status->value === 'open' ? 'text-bg-warning' : ($dispute->status->value === 'resolved' ? 'text-bg-success' : 'text-bg-secondary') }}">
                                            {{ $dispute->status->label() }}
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <a href="{{ route('admin.disputes.show', $dispute) }}" class="btn btn-sm btn-outline-primary">
                                            {{ $dispute->status->value === 'open' ? __('Review') : __('View') }}
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="card-footer bg-white">{{ $disputes->links('pagination::bootstrap-5') }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
