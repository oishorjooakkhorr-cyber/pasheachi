<x-guest-layout>
    <h1 class="h4 mb-4">{{ __('Log in') }}</h1>

    <!-- Session Status -->
    <x-auth-session-status class="mb-3" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <!-- Email Address -->
        <div class="mb-3">
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <!-- Password -->
        <div class="mb-3">
            <x-input-label for="password" :value="__('Password')" />
            <x-text-input id="password" type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <!-- Remember Me -->
        <div class="form-check mb-3">
            <input id="remember_me" type="checkbox" class="form-check-input" name="remember">
            <label for="remember_me" class="form-check-label">{{ __('Remember me') }}</label>
        </div>

        <div class="d-flex flex-wrap align-items-center justify-content-end gap-3">
            @if (Route::has('password.request'))
                <a class="small link-secondary" href="{{ route('password.request') }}">
                    {{ __('Forgot your password?') }}
                </a>
            @endif

            <x-primary-button>
                {{ __('Log in') }}
            </x-primary-button>
        </div>
    </form>

    @if (Route::has('register'))
        <p class="small text-body-secondary text-center mt-4 mb-0">
            {{ __('New to PasheAchi?') }}
            <a href="{{ route('register') }}">{{ __('Create an account') }}</a>
        </p>
    @endif

    <p class="small text-body-secondary text-center mt-2 mb-0">
        {{ __('Want to run errands?') }}
        <a href="{{ route('runner.register') }}">{{ __('Register as a runner') }}</a>
    </p>
</x-guest-layout>
