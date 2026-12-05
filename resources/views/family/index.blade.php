<x-app-layout>
    <x-slot name="header">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
            <h2 class="h4 mb-0">{{ __('My family members') }}</h2>

            <a href="{{ route('family.create') }}" class="btn btn-primary">
                {{ __('Add family member') }}
            </a>
        </div>
    </x-slot>

    <div class="container">
        <x-auth-session-status class="mb-3" :status="session('status')" />

        @if ($familyMembers->isEmpty())
            <div class="card shadow-sm">
                <div class="card-body p-4 text-center">
                    <p class="mb-3">{{ __("You haven't added any family members yet.") }}</p>
                    <a href="{{ route('family.create') }}" class="btn btn-primary">
                        {{ __('Add your first family member') }}
                    </a>
                </div>
            </div>
        @else
            <div class="card shadow-sm">
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>{{ __('Name') }}</th>
                                <th>{{ __('Relation') }}</th>
                                <th>{{ __('Phone') }}</th>
                                <th>{{ __('Address') }}</th>
                                <th>{{ __('Care notes') }}</th>
                                <th class="text-end">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($familyMembers as $familyMember)
                                <tr>
                                    <td class="fw-semibold">{{ $familyMember->name }}</td>
                                    <td>{{ $familyMember->relation }}</td>
                                    <td>{{ $familyMember->phone }}</td>
                                    <td>
                                        {{ $familyMember->address }}
                                        <div class="small text-body-secondary">{{ $familyMember->district }}</div>
                                    </td>
                                    <td class="small">{{ $familyMember->care_notes ?? '—' }}</td>
                                    <td class="text-end text-nowrap">
                                        <a href="{{ route('family.history', $familyMember) }}" class="btn btn-sm btn-outline-primary">
                                            {{ __('History') }}
                                        </a>

                                        <a href="{{ route('family.edit', $familyMember) }}" class="btn btn-sm btn-outline-secondary">
                                            {{ __('Edit') }}
                                        </a>

                                        <form method="POST" action="{{ route('family.destroy', $familyMember) }}" class="d-inline"
                                              onsubmit="return confirm('{{ __('Remove this family member?') }}')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                                {{ __('Remove') }}
                                            </button>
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
