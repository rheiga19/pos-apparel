<x-guest-layout>
    <h4 class="mb-4">{{ __('Login') }}</h4>
    <x-auth-session-status class="alert alert-success mb-3" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="needs-validation" novalidate>
        @csrf

        <div class="form-group">
            <label for="email">{{ __('Email') }}</label>
            <input id="email" class="form-control" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
            <x-input-error :messages="$errors->get('email')" class="text-danger mt-2 d-block" />
        </div>

        <div class="form-group">
            <div class="d-block">
                <label for="password" class="control-label">{{ __('Password') }}</label>
                @if (Route::has('password.request'))
                    <div class="float-right">
                        <a href="{{ route('password.request') }}" class="text-small">
                            {{ __('Forgot your password?') }}
                        </a>
                    </div>
                @endif
            </div>
            <input id="password" class="form-control" type="password" name="password" required autocomplete="current-password">
            <x-input-error :messages="$errors->get('password')" class="text-danger mt-2 d-block" />
        </div>

        <div class="form-group">
            <div class="custom-control custom-checkbox">
                <input type="checkbox" name="remember" class="custom-control-input" id="remember_me">
                <label class="custom-control-label" for="remember_me">{{ __('Remember me') }}</label>
            </div>
        </div>

        <div class="form-group">
            <button type="submit" class="btn btn-primary btn-lg btn-block" tabindex="4">
                {{ __('Log in') }}
            </button>
        </div>
    </form>
</x-guest-layout>
