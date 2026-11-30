{{--
    Sign in and sign up (Figma "Login/Register"), a modal over the page the visitor is on. The menu
    opens it with the "open-auth" event; /login and /register open it over the home page; after a
    refused attempt it opens again on the same step (_auth_panel).

    Step "email" asks only for the e-mail; "password" signs in; "register" creates the account. The
    steps never reveal whether an account exists for the e-mail (RF-02).
--}}
@php
    $queryEmail = request()->query('email');
    $email = old('email', is_string($queryEmail) ? $queryEmail : '');
    $panel = old('_auth_panel') ?? match (true) {
        request()->routeIs('register') => 'register',
        request()->routeIs('login') => filter_var($email, FILTER_VALIDATE_EMAIL) ? 'password' : 'email',
        default => null,
    };
    $section = 'text-base font-semibold text-ink-surface';
@endphp

<div
    x-data="{ open: @js($panel !== null), panel: @js($panel ?? 'email'), email: @js($email) }"
    x-on:open-auth.window="open = true; panel = $event.detail || 'email'"
    x-on:keydown.escape.window="open = false"
    x-on:close-auth="open = false"
    x-effect="pageScroll.set('auth-modal', open)"
>
    <x-auth-dialog x-show="open" x-transition.opacity.duration.300ms :style="$panel === null ? 'display: none' : null">
        <x-slot:back x-show="panel !== 'email'" x-transition.opacity x-on:click="panel = panel === 'forgot' ? 'password' : 'email'"></x-slot:back>
        <x-slot:close x-on:click="open = false"></x-slot:close>

        {{-- Step 1: the e-mail only. --}}
        <div x-show="panel === 'email'" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 translate-x-6" x-transition:enter-end="opacity-100 translate-x-0" @if ($panel !== null && $panel !== 'email') style="display: none" @endif class="flex flex-col gap-6">
            <x-auth-heading :title="__('auth.screens.login_title')" logo />
            <form class="flex flex-col gap-4" x-on:submit.prevent="if ($refs.email.checkValidity()) panel = 'password'">
                <x-field id="auth_email" name="identify_email" type="email" :label="__('auth.screens.email')" :placeholder="__('auth.screens.email_placeholder')" x-model="email" x-ref="email" required autocomplete="username" />
                <p class="-mt-2 text-sm text-neutral-600">{{ __('auth.screens.email_hint') }}</p>
                <x-button type="submit" class="w-full">{{ __('auth.screens.continue') }}</x-button>
            </form>
        </div>

        {{-- Step 2: the password. --}}
        <div x-show="panel === 'password'" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 translate-x-6" x-transition:enter-end="opacity-100 translate-x-0" @if ($panel !== 'password') style="display: none" @endif class="flex flex-col gap-6">
            <x-auth-heading :title="__('auth.screens.login_title')" :subtitle="__('auth.screens.login_subtitle')" logo />
            <x-auth-session-status :status="session('status')" />

            <form method="POST" action="{{ route('login') }}" class="flex flex-col gap-4">
                @csrf
                <input type="hidden" name="_auth_panel" value="password">
                <x-field id="login_email" name="email" type="email" :label="__('auth.screens.email')" :value="$email" x-model="email" required autocomplete="username" />
                <x-field id="login_password" name="password" type="password" :label="__('auth.screens.password')" required autocomplete="current-password" />

                <div class="flex flex-wrap items-center justify-between gap-3 text-sm">
                    <label class="flex items-center gap-2 text-ink">
                        <input type="checkbox" name="remember" class="size-4 rounded border-neutral-300 text-primary focus:ring-primary">
                        {{ __('auth.screens.remember') }}
                    </label>
                    <button type="button" x-on:click="panel = 'forgot'" class="font-medium text-ink-surface underline">{{ __('auth.screens.forgot') }}</button>
                </div>

                <x-button type="submit" class="w-full">{{ __('auth.screens.log_in') }}</x-button>
            </form>

            <p class="text-center text-sm text-ink">
                {{ __('auth.screens.no_account') }}
                <button type="button" x-on:click="panel = 'register'" class="font-semibold text-primary underline">{{ __('auth.screens.create_account') }}</button>
            </p>
        </div>

        {{-- Forgot password (RF-02): in the modal itself, sent in the background; it slides in from the left. --}}
        <div x-show="panel === 'forgot'" style="display: none" class="flex flex-col gap-6"
             x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 -translate-x-10" x-transition:enter-end="opacity-100 translate-x-0"
             x-data="{
                 sending: false,
                 sent: '',
                 error: '',
                 async send(address) {
                     this.sending = true;
                     this.sent = '';
                     this.error = '';

                     try {
                         const response = await fetch(@js(route('password.email')), {
                             method: 'POST',
                             headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                             body: JSON.stringify({ email: address }),
                         });
                         const data = await response.json();

                         response.ok ? (this.sent = data.status) : (this.error = data.errors?.email?.[0] ?? data.message);
                     } catch {
                         this.error = @js(__('auth.screens.forgot_failed'));
                     } finally {
                         this.sending = false;
                     }
                 },
             }">
            <x-auth-heading :title="__('auth.screens.forgot_title')" :subtitle="__('auth.screens.forgot_subtitle')" />

            <p x-show="sent" x-text="sent" style="display: none" role="status" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 -translate-y-1" x-transition:enter-end="opacity-100 translate-y-0"
               class="rounded-lg border border-secondary bg-neutral-0 px-4 py-3 text-center text-secondary"></p>

            <form class="flex flex-col gap-4" x-on:submit.prevent="send(email)">
                <x-field id="forgot_email" name="forgot_email" type="email" :label="__('auth.screens.email')" :placeholder="__('auth.screens.email_placeholder')" x-model="email" required autocomplete="username" />
                <p x-show="error" x-text="error" style="display: none" role="alert" x-transition.opacity class="-mt-2 text-sm text-red-700"></p>
                <x-button type="submit" class="w-full" x-bind:disabled="sending">{{ __('auth.screens.send_reset_link') }}</x-button>
            </form>
        </div>

        {{-- Sign up (RF-01, RF-04). --}}
        <div x-show="panel === 'register'" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 translate-x-6" x-transition:enter-end="opacity-100 translate-x-0" @if ($panel !== 'register') style="display: none" @endif class="flex flex-col gap-6">
            <x-auth-heading :title="__('auth.screens.register_title')" :subtitle="__('auth.screens.register_subtitle')" />

            {{-- "Concordar e continuar" is enabled only when every field is valid and the passwords match. --}}
            <form method="POST" action="{{ route('register') }}" class="flex flex-col gap-6"
                  x-data="{
                      complete: false,
                      check() {
                          {{-- By name: the password fields have their own scope (the eye), which $refs does not reach. --}}
                          const fields = this.$root.elements;
                          const confirmation = fields.namedItem('password_confirmation');
                          confirmation.setCustomValidity(confirmation.value && confirmation.value !== fields.namedItem('password').value ? @js(__('auth.screens.passwords_differ')) : '');
                          this.complete = this.$root.checkValidity();
                      },
                  }"
                  x-init="$nextTick(() => check())" x-on:input="check()" x-on:change="check()">
                @csrf
                <input type="hidden" name="_auth_panel" value="register">

                <fieldset class="flex flex-col gap-3">
                    <legend class="{{ $section }} mb-3">{{ __('auth.screens.name_section') }}</legend>
                    <x-field id="register_name" name="name" :label="__('auth.screens.full_name')" :placeholder="__('auth.screens.name_placeholder')" maxlength="100" required autocomplete="name" />
                    <p class="text-sm text-neutral-600">{{ __('auth.screens.name_hint') }}</p>
                </fieldset>

                {{-- RF-01: contact data, shown only to the other party of a booking (RNF-03). --}}
                <fieldset class="flex flex-col gap-3">
                    <legend class="{{ $section }} mb-3">{{ __('auth.screens.contact_section') }}</legend>
                    <x-field id="register_email" name="email" type="email" :label="__('auth.screens.email')" :placeholder="__('auth.screens.email_example')" :value="$email" x-model="email" maxlength="100" required autocomplete="username" />
                    <x-field id="register_phone" name="phone" type="tel" :label="__('account.phone')" :placeholder="__('auth.screens.phone_placeholder')" x-phone-mask inputmode="numeric" pattern="\(\d{2}\) \d{4,5}-\d{4}" maxlength="15" required autocomplete="tel-national" />
                </fieldset>

                <fieldset class="flex flex-col gap-3">
                    <legend class="{{ $section }} mb-3">{{ __('auth.screens.address_section') }}</legend>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <x-field id="register_city" name="city" :label="__('account.city')" :placeholder="__('auth.screens.city_placeholder')" maxlength="60" required autocomplete="address-level2" />
                        <x-field id="register_neighborhood" name="neighborhood" :label="__('account.neighborhood')" :placeholder="__('auth.screens.neighborhood_placeholder')" maxlength="60" required autocomplete="address-level3" />
                    </div>
                    <p class="text-sm text-neutral-600">{{ __('auth.screens.address_hint') }}</p>
                </fieldset>

                <fieldset class="flex flex-col gap-3">
                    <legend class="{{ $section }} mb-3">{{ __('auth.screens.password_section') }}</legend>
                    <x-field id="register_password" name="password" type="password" :label="__('auth.screens.password')" :placeholder="__('auth.screens.password_placeholder')" minlength="8" required autocomplete="new-password" />
                    <x-field id="register_password_confirmation" name="password_confirmation" type="password" :label="__('auth.screens.password_confirmation')" :placeholder="__('auth.screens.confirmation_placeholder')" minlength="8" required autocomplete="new-password" />
                </fieldset>

                {{-- RF-04: without the acceptance there is no account. --}}
                <div class="flex flex-col gap-1">
                    <label class="flex items-start gap-3 text-sm text-ink">
                        <input type="checkbox" name="terms" value="1" required @checked(old('terms')) class="mt-0.5 size-4 rounded border-neutral-300 text-primary focus:ring-primary">
                        <span>
                            {{ __('account.accept_prefix') }}
                            <a href="{{ route('legal.terms') }}" target="_blank" class="font-medium underline">{{ __('legal.terms_title') }}</a>
                            {{ __('account.accept_and') }}
                            <a href="{{ route('legal.privacy') }}" target="_blank" class="font-medium underline">{{ __('legal.privacy_title') }}</a>.
                        </span>
                    </label>
                    @error('terms')
                        <p class="text-sm text-red-700">{{ $message }}</p>
                    @enderror
                </div>

                <x-button type="submit" class="w-full" x-bind:disabled="! complete">{{ __('auth.screens.agree_and_continue') }}</x-button>
            </form>
        </div>
    </x-auth-dialog>
</div>
