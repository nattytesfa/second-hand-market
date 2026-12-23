<x-guest-layout>
    <div class="mb-7">
        <h1 class="display-title text-[1.9rem] leading-tight sm:text-[2rem]">{{ __('passwords.send_code') }}</h1>
        <p class="mt-2 text-sm leading-relaxed text-stone">{{ __('passwords.instructions') }}</p>
    </div>

    <x-auth-session-status class="mb-5" :status="session('status')" />

    <form method="POST" action="{{ route('password.request') }}" class="space-y-5">
        @csrf

        <div>
            <x-input-label for="phone" :value="__('login.phone_number')" />
            <x-text-input id="phone" class="mt-1.5 block w-full" type="tel" name="phone" :value="old('phone')" required autofocus autocomplete="tel" />
            <x-input-error :messages="$errors->get('phone')" class="mt-2" />
        </div>

        <div class="pt-1">
            <x-primary-button class="w-full py-3">
                {{ __('passwords.send_code') }}
            </x-primary-button>
        </div>

        <p class="border-t border-slate-200/80 pt-5 text-center text-sm">
            <a class="font-semibold text-forest-soft transition hover:text-forest focus:outline-none focus-visible:underline" href="{{ route('login') }}">
                {{ __('passwords.back_to_login') }}
            </a>
        </p>
    </form>
</x-guest-layout>
