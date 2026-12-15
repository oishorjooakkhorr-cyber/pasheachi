<x-app-layout>
    <x-slot name="header">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div>
                <h2 class="h4 mb-0">{{ __('Monthly errands') }}</h2>
                <p class="text-body-secondary small mb-0">
                    {{ __('PasheAchi posts these errands for you on the same day every month.') }}
                </p>
            </div>

            <a href="{{ route('recurring.create') }}" class="btn btn-primary">
                {{ __('Add monthly errand') }}
            </a>
        </div>
    </x-slot>

    <div class="container">
        <x-auth-session-status class="mb-3" :status="session('status')" />

        @if ($recurringErrands->isEmpty())
            <div class="card shadow-sm">
                <div class="card-body p-4 text-center">
                    <p class="mb-3">{{ __("You haven't set up any monthly errands yet.") }}</p>
                    <a href="{{ route('recurring.create') }}" class="btn btn-primary">
                        {{ __('Add your first monthly errand') }}
                    </a>
                </div>
            </div>
        @else
            <div class="card shadow-sm">
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>{{ __('Family member') }}</th>
                                <th>{{ __('Errand') }}</th>
                                <th>{{ __('When') }}</th>
                                <th>{{ __('Item cost') }}</th>
                                <th>{{ __('Next errand') }}</th>
                                <th>{{ __('Status') }}</th>
                                <th class="text-end">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($recurringErrands as $recurringErrand)
                                <tr>
                                    <td class="fw-semibold">{{ $recurringErrand->familyMember->name }}</td>
                                    <td>
                                        {{ $recurringErrand->category->name }}
                                        <div class="small text-body-secondary">{{ $recurringErrand->description }}</div>
                                    </td>
                                    <td class="text-nowrap">
                                        {{ __('Day :day of every month', ['day' => $recurringErrand->day_of_month]) }}
                                        <div class="small text-body-secondary">
                                            {{ \Illuminate\Support\Carbon::parse($recurringErrand->scheduled_time)->format('g:i A') }}
                                        </div>
                                    </td>
                                    <td class="text-nowrap">৳{{ number_format($recurringErrand->estimated_item_cost, 2) }}</td>
                                    <td class="text-nowrap">
                                        @if ($recurringErrand->is_active)
                                            {{ $recurringErrand->next_run_date->format('j M Y') }}
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td>
                                        @if ($recurringErrand->is_active)
                                            <span class="badge text-bg-success">{{ __('Active') }}</span>
                                        @else
                                            <span class="badge text-bg-secondary">{{ __('Paused') }}</span>
                                        @endif
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <a href="{{ route('recurring.edit', $recurringErrand) }}" class="btn btn-sm btn-outline-secondary">
                                            {{ __('Edit') }}
                                        </a>

                                        <form method="POST" action="{{ route('recurring.toggle', $recurringErrand) }}" class="d-inline">
                                            @csrf
                                            @method('PATCH')
                                            @if ($recurringErrand->is_active)
                                                <button type="submit" class="btn btn-sm btn-outline-warning">
                                                    {{ __('Pause') }}
                                                </button>
                                            @else
                                                <button type="submit" class="btn btn-sm btn-outline-success">
                                                    {{ __('Resume') }}
                                                </button>
                                            @endif
                                        </form>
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
