<nav class="navbar navbar-expand-sm bg-white border-bottom">
    <div class="container">
        <a class="navbar-brand" href="{{ route('dashboard') }}">
            <x-application-logo />
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#main-nav"
                aria-controls="main-nav" aria-expanded="false" aria-label="{{ __('Toggle navigation') }}">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="main-nav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                        {{ __('Dashboard') }}
                    </x-nav-link>
                </li>

                @if (Auth::user()->isClient())
                    <li class="nav-item">
                        <x-nav-link :href="route('family.index')" :active="request()->routeIs('family.*')">
                            {{ __('Family') }}
                        </x-nav-link>
                    </li>
                    <li class="nav-item">
                        <x-nav-link :href="route('client.errands.index')" :active="request()->routeIs('client.errands.index')">
                            {{ __('My errands') }}
                        </x-nav-link>
                    </li>
                    <li class="nav-item">
                        <x-nav-link :href="route('errands.create')" :active="request()->routeIs('errands.create')">
                            {{ __('Post an errand') }}
                        </x-nav-link>
                    </li>
                    <li class="nav-item">
                        <x-nav-link :href="route('recurring.index')" :active="request()->routeIs('recurring.*')">
                            {{ __('Monthly errands') }}
                        </x-nav-link>
                    </li>
                    <li class="nav-item">
                        <x-nav-link :href="route('errands.awaiting-runner')" :active="request()->routeIs('errands.awaiting-runner', 'errands.choose-runner')">
                            {{ __('Find a runner') }}
                        </x-nav-link>
                    </li>
                    <li class="nav-item">
                        <x-nav-link :href="route('errands.cost')" :active="request()->routeIs('errands.cost')">
                            {{ __('Cost estimate') }}
                        </x-nav-link>
                    </li>
                @endif

                @if (Auth::user()->isRunner())
                    <li class="nav-item">
                        <x-nav-link :href="route('runner.errands.index')" :active="request()->routeIs('runner.errands.index')">
                            {{ __('Errand feed') }}
                        </x-nav-link>
                    </li>
                    <li class="nav-item">
                        <x-nav-link :href="route('runner.errands.mine')" :active="request()->routeIs('runner.errands.mine')">
                            {{ __('My errands') }}
                        </x-nav-link>
                    </li>
                    <li class="nav-item">
                        <x-nav-link :href="route('runner.earnings')" :active="request()->routeIs('runner.earnings')">
                            {{ __('Earnings') }}
                        </x-nav-link>
                    </li>
                    <li class="nav-item">
                        <x-nav-link :href="route('runner.profile')" :active="request()->routeIs('runner.profile')">
                            {{ __('Trust profile') }}
                        </x-nav-link>
                    </li>
                @endif

                @if (Auth::user()->isAdmin())
                    <li class="nav-item">
                        <x-nav-link :href="route('admin.runners.index')" :active="request()->routeIs('admin.runners.*')">
                            {{ __('Runners') }}
                        </x-nav-link>
                    </li>
                    <li class="nav-item">
                        <x-nav-link :href="route('admin.categories.index')" :active="request()->routeIs('admin.categories.*')">
                            {{ __('Categories') }}
                        </x-nav-link>
                    </li>
                    <li class="nav-item">
                        <x-nav-link :href="route('admin.rates.index')" :active="request()->routeIs('admin.rates.*')">
                            {{ __('Exchange rates') }}
                        </x-nav-link>
                    </li>
                    <li class="nav-item">
                        <x-nav-link :href="route('admin.disputes.index')" :active="request()->routeIs('admin.disputes.*')">
                            {{ __('Disputes') }}
                        </x-nav-link>
                    </li>
                @endif
            </ul>

            <ul class="navbar-nav align-items-sm-center">
                {{-- F16: notification bell with the unread count --}}
                @php($unreadCount = Auth::user()->notifications()->unread()->count())
                <li class="nav-item">
                    <a class="nav-link position-relative" href="{{ route('notifications.index') }}" aria-label="{{ __('Notifications') }}">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true">
                            <path d="M8 16a2 2 0 0 0 2-2H6a2 2 0 0 0 2 2zM8 1.918l-.797.161A4.002 4.002 0 0 0 4 6c0 .628-.134 2.197-.459 3.742-.16.767-.376 1.566-.663 2.258h10.244c-.287-.692-.502-1.49-.663-2.258C12.134 8.197 12 6.628 12 6a4.002 4.002 0 0 0-3.203-3.92L8 1.917zM14.22 12c.223.447.481.801.78 1H1c.299-.199.557-.553.78-1C2.68 10.2 3 6.88 3 6c0-2.42 1.72-4.44 4.005-4.901a1 1 0 1 1 1.99 0A5.002 5.002 0 0 1 13 6c0 .88.32 4.2 1.22 6z"/>
                        </svg>
                        @if ($unreadCount > 0)
                            <span class="badge rounded-pill text-bg-danger position-absolute top-0 start-100 translate-middle-x" style="margin-top: .35rem;">
                                {{ $unreadCount > 99 ? '99+' : $unreadCount }}
                            </span>
                        @endif
                    </a>
                </li>

                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        {{ Auth::user()->name }}
                    </a>

                    <ul class="dropdown-menu dropdown-menu-end">
                        <li>
                            <span class="dropdown-item-text small text-body-secondary">
                                {{ Auth::user()->email }}
                            </span>
                        </li>

                        <li><hr class="dropdown-divider"></li>

                        <li>
                            <a class="dropdown-item" href="{{ route('profile.edit') }}">
                                {{ __('Profile') }}
                            </a>
                        </li>

                        <li>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="dropdown-item">
                                    {{ __('Log Out') }}
                                </button>
                            </form>
                        </li>
                    </ul>
                </li>
            </ul>
        </div>
    </div>
</nav>
