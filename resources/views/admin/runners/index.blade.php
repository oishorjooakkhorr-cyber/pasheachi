<x-app-layout>
    <div class="container py-4">
        <h1 class="h3 mb-3">Runner approvals</h1>

        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        <ul class="nav nav-tabs mb-3">
            @foreach ($counts as $value => $count)
                <li class="nav-item">
                    <a class="nav-link {{ $status->value === $value ? 'active' : '' }}"
                       href="{{ route('admin.runners.index', ['status' => $value]) }}">
                        {{ ucfirst($value) }} ({{ $count }})
                    </a>
                </li>
            @endforeach
        </ul>

        <table class="table table-bordered align-middle">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>District</th>
                    <th>Signed up</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($runners as $runner)
                    <tr>
                        <td>{{ $runner->name }}</td>
                        <td>{{ $runner->email }}</td>
                        <td>{{ $runner->phone ?? '-' }}</td>
                        <td>{{ $runner->district ?? '-' }}</td>
                        <td>{{ $runner->created_at->format('d M Y') }}</td>
                        <td class="text-end">
                            <a href="{{ route('admin.runners.show', $runner) }}" class="btn btn-sm btn-outline-primary">Review</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-body-secondary">No {{ $status->value }} runners.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-app-layout>