<x-app-layout>
    <x-slot name="header">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
            <h2 class="h4 mb-0">
                {{ __('Notifications') }}
                @if ($unreadCount > 0)
                    <span class="badge text-bg-danger ms-1">{{ $unreadCount }} {{ __('unread') }}</span>
                @endif
            </h2>

            @if ($unreadCount > 0)
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="btn btn-sm btn-outline-secondary">{{ __('Mark all as read') }}</button>
                </form>
            @endif
        </div>
    </x-slot>

    <div class="container">
        <x-auth-session-status class="mb-3" :status="session('status')" />

        <div class="card shadow-sm">
            <ul class="list-group list-group-flush">
                @forelse ($notifications as $notification)
                    <li class="list-group-item d-flex justify-content-between align-items-start gap-3 {{ $notification->is_read ? '' : 'bg-body-tertiary' }}">
                        <div>
                            <div class="{{ $notification->is_read ? 'text-body-secondary' : 'fw-semibold' }}">
                                {{ $notification->message }}
                            </div>
                            <div class="small text-body-secondary">
                                {{ str_replace('_', ' ', $notification->type) }} &middot; {{ $notification->created_at->diffForHumans() }}
                            </div>
                        </div>

                        @unless ($notification->is_read)
                            <form method="POST" action="{{ route('notifications.read', $notification) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn btn-sm btn-outline-primary text-nowrap">{{ __('Mark as read') }}</button>
                            </form>
                        @endunless
                    </li>
                @empty
                    <li class="list-group-item text-center text-body-secondary py-5">
                        {{ __('You have no notifications yet.') }}
                    </li>
                @endforelse
            </ul>
        </div>

        <div class="mt-3">
            {{ $notifications->links('pagination::bootstrap-5') }}
        </div>
    </div>
</x-app-layout>
