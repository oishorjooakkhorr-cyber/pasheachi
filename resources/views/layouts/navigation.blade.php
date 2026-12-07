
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

                @if (Auth::user()->role === \App\Enums\UserRole::Runner)
                    <li class="nav-item">
                        <x-nav-link
                            :href="route('runner.errands.index')"
                            :active="request()->routeIs('runner.errands.index')">
                            Available Errands
                        </x-nav-link>
                    </li>

                    <li class="nav-item">
                        <x-nav-link
                            :href="route('runner.errands.mine')"
                            :active="request()->routeIs('runner.errands.mine')">
                            My Errands
                        </x-nav-link>
                    </li>

                    <li class="nav-item">
                        <x-nav-link
                            :href="route('runner.profile')"
                            :active="request()->routeIs('runner.profile')">
                            Trust Profile
                        </x-nav-link>
                    </li>
                @endif
            </ul>

            <ul class="navbar-nav">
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
