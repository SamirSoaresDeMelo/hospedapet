@php
    $verificationPending = $user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail();
    $statusMessages = [
        'profile-updated' => __('profile.updated'),
        'password-updated' => __('profile.password_updated'),
        'verification-link-sent' => __('profile.verification_sent'),
    ];
@endphp

<x-page :title="__('layout.profile')" width="max-w-2xl">
    <x-slot name="actions">
        <a href="{{ route('users.show', $user) }}" class="font-semibold text-ink-surface underline">{{ __('account.view_public_profile') }}</a>
    </x-slot>

    {{-- Right after the sign up, an invitation to complete the profile. --}}
    @if (session('welcome'))
        <div role="status" class="animate-fade-in-up flex flex-col gap-1 rounded-lg border-l-4 border-primary bg-primary-light px-4 py-3">
            <p class="font-semibold text-ink-surface">{{ __('profile.welcome_title', ['name' => \Illuminate\Support\Str::before($user->name, ' ')]) }}</p>
            <p class="text-sm text-ink">{{ __('profile.welcome_text') }}</p>
        </div>
    @endif

    @if (isset($statusMessages[session('status')]))
        <p role="status" class="animate-fade-in-up rounded-lg border border-secondary bg-neutral-0 px-4 py-3 text-secondary">{{ $statusMessages[session('status')] }}</p>
    @endif

    {{-- RF-03: the public data and the contact. --}}
    <x-card>
        <section class="flex flex-col gap-5" aria-labelledby="profile-data-title">
            <div>
                <h2 id="profile-data-title" class="text-xl font-semibold text-ink-surface">{{ __('profile.data_title') }}</h2>
                <p class="text-sm text-neutral-600">{{ __('profile.data_hint') }}</p>
            </div>

            <form id="send-verification" method="POST" action="{{ route('verification.send') }}">
                @csrf
            </form>

            <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="flex flex-col gap-4">
                @csrf
                @method('PATCH')

                <x-photo-field name="photo" :label="__('profile.photo')" :current="$user->photoUrl()" remove-name="remove_photo" />

                <x-field name="name" :label="__('auth.screens.full_name')" :value="$user->name" :placeholder="__('auth.screens.name_placeholder')" maxlength="100" required autocomplete="name" />

                <div class="flex flex-col gap-1">
                    <x-field name="email" type="email" :label="__('auth.screens.email')" :value="$user->email" :placeholder="__('auth.screens.email_example')" maxlength="100" required autocomplete="username" />
                    @if ($verificationPending)
                        <p class="text-sm text-ink">
                            {{ __('profile.unverified') }}
                            <button form="send-verification" class="font-semibold text-ink-surface underline">{{ __('profile.resend_verification') }}</button>
                        </p>
                    @endif
                </div>

                {{-- Shown only to the other party of a booking (RNF-03). --}}
                <x-field name="phone" type="tel" :label="__('account.phone')" :value="$user->phone" :placeholder="__('auth.screens.phone_placeholder')" x-data x-phone-mask inputmode="numeric" maxlength="15" required autocomplete="tel-national" />

                <div class="grid gap-4 sm:grid-cols-2">
                    <x-field name="city" :label="__('account.city')" :value="$user->city" :placeholder="__('auth.screens.city_placeholder')" maxlength="60" required autocomplete="address-level2" />
                    <x-field name="neighborhood" :label="__('account.neighborhood')" :value="$user->neighborhood" :placeholder="__('auth.screens.neighborhood_placeholder')" maxlength="60" required autocomplete="address-level3" />
                </div>
                <p class="-mt-2 text-sm text-neutral-600">{{ __('auth.screens.address_hint') }}</p>

                <div class="flex justify-end">
                    <x-button type="submit" class="px-8">{{ __('profile.save') }}</x-button>
                </div>
            </form>
        </section>
    </x-card>

    {{-- RF-02: a new password. --}}
    <x-card>
        <section class="flex flex-col gap-5" aria-labelledby="profile-password-title">
            <div>
                <h2 id="profile-password-title" class="text-xl font-semibold text-ink-surface">{{ __('profile.password_title') }}</h2>
                <p class="text-sm text-neutral-600">{{ __('profile.password_hint') }}</p>
            </div>

            <form method="POST" action="{{ route('password.update') }}" class="flex flex-col gap-4">
                @csrf
                @method('PUT')

                <x-field id="update_password_current_password" name="current_password" type="password" bag="updatePassword" :label="__('profile.current_password')" required autocomplete="current-password" />
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-field id="update_password_password" name="password" type="password" bag="updatePassword" :label="__('auth.screens.new_password')" :placeholder="__('auth.screens.password_placeholder')" minlength="8" required autocomplete="new-password" />
                    <x-field id="update_password_password_confirmation" name="password_confirmation" type="password" bag="updatePassword" :label="__('auth.screens.password_confirmation')" :placeholder="__('auth.screens.confirmation_placeholder')" minlength="8" required autocomplete="new-password" />
                </div>

                <div class="flex justify-end">
                    <x-button type="submit" variant="tertiary" class="h-[47px] px-8">{{ __('profile.change_password') }}</x-button>
                </div>
            </form>
        </section>
    </x-card>

    {{-- RF-05: closing the account anonymizes it. --}}
    <x-card>
        <section class="flex flex-col gap-4" aria-labelledby="profile-delete-title">
            <div>
                <h2 id="profile-delete-title" class="text-xl font-semibold text-ink-surface">{{ __('profile.delete_title') }}</h2>
                <p class="text-sm text-neutral-600">{{ __('profile.delete_hint') }}</p>
            </div>
            <div>
                <button type="button" x-data x-on:click="$dispatch('open-dialog', 'delete-account')" class="inline-flex h-[47px] items-center justify-center rounded-lg bg-red-700 px-6 font-body text-lg font-semibold text-neutral-0 transition-colors duration-200 hover:bg-red-800">{{ __('profile.delete_action') }}</button>
            </div>
        </section>
    </x-card>

    <x-dialog name="delete-account" :title="__('profile.delete_confirm_title')" :show="$errors->userDeletion->isNotEmpty()" class="max-w-md">
        <form method="POST" action="{{ route('profile.destroy') }}" class="flex flex-col gap-4">
            @csrf
            @method('DELETE')

            <p class="text-ink">{{ __('profile.delete_confirm') }}</p>
            <x-field id="delete_password" name="password" type="password" bag="userDeletion" :label="__('auth.screens.password')" required autocomplete="current-password" />

            <div class="flex flex-wrap justify-end gap-3">
                <x-button variant="tertiary" class="h-[47px] px-6" x-on:click="open = false">{{ __('layout.confirm.cancel') }}</x-button>
                <button type="submit" class="inline-flex h-[47px] items-center justify-center rounded-lg bg-red-700 px-6 font-body text-lg font-semibold text-neutral-0 transition-colors duration-200 hover:bg-red-800">{{ __('profile.delete_action') }}</button>
            </div>
        </form>
    </x-dialog>
</x-page>
