<x-guest-layout>
    <div class="mb-7">
        <h1 class="display-title text-[1.9rem] leading-tight sm:text-[2rem]">{{ __('login.submit') }}</h1>
    </div>

    <x-auth-session-status class="mb-5" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="space-y-5">
        @csrf

        <div>
            <x-input-label for="phone" :value="__('login.phone_number')" />
            <x-text-input id="phone" class="mt-1.5 block w-full" type="tel" name="phone" :value="old('phone')" required autofocus autocomplete="tel" />
            <x-input-error :messages="$errors->get('phone')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="password" :value="__('login.password')" />
            <x-password-input id="password" class="mt-1.5 block w-full"
                            name="password"
                            required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-3 pt-0.5">
            <label for="remember_me" class="group inline-flex cursor-pointer items-center gap-2.5">
                <input id="remember_me" type="checkbox" class="h-4 w-4 rounded-md border-slate-300 text-forest shadow-sm transition focus:ring-2 focus:ring-forest/20" name="remember">
                <span class="text-sm font-medium text-stone transition group-hover:text-ink">{{ __('login.remember_me') }}</span>
            </label>

            @if (Route::has('password.request'))
                <a class="text-sm font-semibold text-forest-soft transition hover:text-forest focus:outline-none focus-visible:underline" href="{{ route('password.request') }}">
                    {{ __('login.forgot_password') }}
                </a>
            @endif
        </div>

        <div class="pt-1">
            <x-primary-button class="w-full !rounded-xl !py-3 text-[0.95rem]">
                {{ __('login.submit') }}
            </x-primary-button>
        </div>

        @if (Route::has('register'))
            <p class="border-t border-slate-200/80 pt-5 text-center text-sm text-stone">
                <a class="font-semibold text-forest transition hover:text-forest-deep focus:outline-none focus-visible:underline" href="{{ route('register') }}">
                    {{ __('registration.submit') }}
                </a>
            </p>
        @endif
    </form>
</x-guest-layout>
