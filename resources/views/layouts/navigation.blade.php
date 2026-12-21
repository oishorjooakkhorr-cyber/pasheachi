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
