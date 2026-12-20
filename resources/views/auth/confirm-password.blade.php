<x-guest-layout>
    <h4 class="mb-3">{{ __('Confirm Password') }}</h4>
    <div class="mb-4 text-muted">
        {{ __('This is a secure area of the application. Please confirm your password before continuing.') }}
    </div>
    <form method="POST" action="{{ route('password.confirm') }}">
        @csrf
        <div class="form-group">
            <label for="password">{{ __('Password') }}</label>
            <input id="password" class="form-control" type="password" name="password" required autocomplete="current-password">
            <x-input-error :messages="$errors->get('password')" class="text-danger mt-2 d-block" />
        </div>
        <button type="submit" class="btn btn-primary btn-lg btn-block">{{ __('Confirm') }}</button>
    </form>
</x-guest-layout>
