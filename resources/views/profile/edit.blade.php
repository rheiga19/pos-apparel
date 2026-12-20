<x-app-layout>
    <x-slot name="header">{{ __('Profile') }}</x-slot>
    <div class="section-body">
        <div class="row">
            <div class="col-12 col-lg-8">
                <div class="card"><div class="card-body">
                    @include('profile.partials.update-profile-information-form')
                </div></div>
            </div>
            <div class="col-12 col-lg-8">
                <div class="card"><div class="card-body">
                    @include('profile.partials.update-password-form')
                </div></div>
            </div>
            <div class="col-12 col-lg-8">
                <div class="card"><div class="card-body">
                    @include('profile.partials.delete-user-form')
                </div></div>
            </div>
        </div>
    </div>
</x-app-layout>
