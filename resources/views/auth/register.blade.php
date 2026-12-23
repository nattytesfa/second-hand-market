<x-guest-layout>
    <div class="mb-7">
        <h1 class="display-title text-[1.9rem] leading-tight sm:text-[2rem]">{{ __('registration.submit') }}</h1>
    </div>

    <form method="POST" action="{{ route('register') }}" class="space-y-5">
        @csrf

        <div>
            <x-input-label for="name" :value="__('registration.name')" />
            <x-text-input id="name" class="mt-1.5 block w-full" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="phone" :value="__('registration.phone_number')" />
            <x-text-input id="phone" class="mt-1.5 block w-full" type="tel" name="phone" :value="old('phone')" required autocomplete="tel" />
            <x-input-error :messages="$errors->get('phone')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="password" :value="__('registration.password')" />
            <x-password-input id="password" class="mt-1.5 block w-full"
                            name="password"
                            required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="password_confirmation" :value="__('registration.confirm_password')" />
            <x-password-input id="password_confirmation" class="mt-1.5 block w-full"
                            name="password_confirmation" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <div class="pt-1">
            <x-primary-button class="w-full py-3">
                {{ __('registration.submit') }}
            </x-primary-button>
        </div>

        <p class="border-t border-slate-200/80 pt-5 text-center text-sm text-stone">
            <a class="font-semibold text-forest transition hover:text-forest-deep focus:outline-none focus-visible:underline" href="{{ route('login') }}">
                {{ __('registration.already_registered') }}
            </a>
        </p>
    </form>
</x-guest-layout>
