<x-guest-layout>
    <h4 class="mb-3">{{ __('Forgot Password') }}</h4>
    <div class="mb-4 text-muted">
        {{ __('Forgot your password? No problem. Just let us know your email address and we will email you a password reset link that will allow you to choose a new one.') }}
    </div>
    <x-auth-session-status class="alert alert-success mb-3" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}">
        @csrf
        <div class="form-group">
            <label for="email">{{ __('Email') }}</label>
            <input id="email" class="form-control" type="email" name="email" value="{{ old('email') }}" required autofocus>
            <x-input-error :messages="$errors->get('email')" class="text-danger mt-2 d-block" />
        </div>
        <div class="form-group">
            <button type="submit" class="btn btn-primary btn-lg btn-block">
                {{ __('Email Password Reset Link') }}
            </button>
        </div>
        <div class="text-center"><a href="{{ route('login') }}">{{ __('Back to login') }}</a></div>
    </form>
</x-guest-layout>
