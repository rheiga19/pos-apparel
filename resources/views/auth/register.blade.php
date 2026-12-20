<x-guest-layout>
    <h4 class="mb-4">{{ __('Register') }}</h4>
    <form method="POST" action="{{ route('register') }}">
        @csrf
        <div class="form-group">
            <label for="name">{{ __('Name') }}</label>
            <input id="name" class="form-control" type="text" name="name" value="{{ old('name') }}" required autofocus autocomplete="name">
            <x-input-error :messages="$errors->get('name')" class="text-danger mt-2 d-block" />
        </div>
        <div class="form-group">
            <label for="email">{{ __('Email') }}</label>
            <input id="email" class="form-control" type="email" name="email" value="{{ old('email') }}" required autocomplete="username">
            <x-input-error :messages="$errors->get('email')" class="text-danger mt-2 d-block" />
        </div>
        <div class="form-group">
            <label for="password">{{ __('Password') }}</label>
            <input id="password" class="form-control" type="password" name="password" required autocomplete="new-password">
            <x-input-error :messages="$errors->get('password')" class="text-danger mt-2 d-block" />
        </div>
        <div class="form-group">
            <label for="password_confirmation">{{ __('Confirm Password') }}</label>
            <input id="password_confirmation" class="form-control" type="password" name="password_confirmation" required autocomplete="new-password">
            <x-input-error :messages="$errors->get('password_confirmation')" class="text-danger mt-2 d-block" />
        </div>
        <button type="submit" class="btn btn-primary btn-lg btn-block">{{ __('Register') }}</button>
        <div class="text-center mt-3"><a href="{{ route('login') }}">{{ __('Already registered?') }}</a></div>
    </form>
</x-guest-layout>
