<x-app-layout>
    <x-slot name="header">
        <h2 class="h4 mb-0">{{ __('Admin dashboard') }}</h2>
    </x-slot>

    <div class="container">
        {{-- Headline numbers --}}
        <div class="row g-3 mb-4">
            <div class="col-6 col-lg-3">
                <div class="card shadow-sm h-100">
                    <div class="card-body">
                        <div class="text-body-secondary small">{{ __('Total errands') }}</div>
                        <div class="h3 mb-0">{{ number_format($totalErrands) }}</div>
                        <div class="small text-body-secondary">{{ $urgentErrands }} {{ __('emergency') }}</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card shadow-sm h-100">
                    <div class="card-body">
                        <div class="text-body-secondary small">{{ __('Commission earned') }}</div>
                        <div class="h3 mb-0">BDT {{ number_format($commissionEarned, 2) }}</div>
                        <div class="small text-body-secondary">{{ __('from released payments') }}</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card shadow-sm h-100">
                    <div class="card-body">
                        <div class="text-body-secondary small">{{ __('Commission in escrow') }}</div>
                        <div class="h3 mb-0">BDT {{ number_format($commissionPending, 2) }}</div>
                        <div class="small text-body-secondary">{{ __('not earned until released') }}</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card shadow-sm h-100">
                    <div class="card-body">
                        <div class="text-body-secondary small">{{ __('Runners waiting for approval') }}</div>
                        <div class="h3 mb-0">{{ $pendingRunners }}</div>
                        <a href="{{ route('admin.runners.index') }}" class="small">{{ __('Review runners') }}</a>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3">
            {{-- Errands by status --}}
            <div class="col-lg-6">
                <div class="card shadow-sm h-100">
                    <div class="card-body">
                        <h3 class="h6 mb-3">{{ __('Errands by status') }}</h3>
                        @foreach ($errandsByStatus as $row)
                            @php($percent = $totalErrands > 0 ? round($row['total'] / $totalErrands * 100) : 0)
                            <div class="mb-3">
                                <div class="d-flex justify-content-between small mb-1">
                                    <span><span class="badge {{ $row['status']->badgeClass() }}">{{ $row['status']->label() }}</span></span>
                                    <span>{{ $row['total'] }}</span>
                                </div>
                                <div class="progress" style="height: 6px;">
                                    <div class="progress-bar" role="progressbar" style="width: {{ $percent }}%"
                                         aria-valuenow="{{ $percent }}" aria-valuemin="0" aria-valuemax="100"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Disputes --}}
            <div class="col-lg-6">
                <div class="card shadow-sm h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h3 class="h6 mb-0">{{ __('Disputes') }}</h3>
                            <a href="{{ route('admin.disputes.index') }}" class="small">{{ __('View all') }}</a>
                        </div>
                        <dl class="row mb-0">
                            <dt class="col-7 fw-normal">{{ __('Total disputes') }}</dt>
                            <dd class="col-5 text-end">{{ $totalDisputes }}</dd>
                            @foreach ($disputes as $row)
                                <dt class="col-7 fw-normal">{{ $row['status']->label() }}</dt>
                                <dd class="col-5 text-end">{{ $row['total'] }}</dd>
                            @endforeach
                            <dt class="col-7 border-top pt-2">{{ __('Total refunded') }}</dt>
                            <dd class="col-5 text-end border-top pt-2 mb-0">BDT {{ number_format($totalRefunded, 2) }}</dd>
                        </dl>
                    </div>
                </div>
            </div>

            {{-- Active districts --}}
            <div class="col-12">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <h3 class="h6 mb-3">
                            {{ __('Active districts') }}
                            <span class="badge text-bg-secondary">{{ $districts->count() }}</span>
                        </h3>

                        @if ($districts->isEmpty())
                            <p class="text-body-secondary mb-0">{{ __('No errands have been posted yet.') }}</p>
                        @else
                            <div class="table-responsive">
                                <table class="table table-sm align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <th>{{ __('District') }}</th>
                                            <th class="text-end">{{ __('Errands') }}</th>
                                            <th class="text-end">{{ __('Approved runners') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($districts as $district)
                                            <tr>
                                                <td>{{ $district->district }}</td>
                                                <td class="text-end">{{ $district->errands_count }}</td>
                                                <td class="text-end">{{ $runnersByDistrict[$district->district] ?? 0 }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
