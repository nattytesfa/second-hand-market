<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="eyebrow">{{ __('navigation.profile') }}</p>
                <h2 class="display-title mt-1.5 text-2xl leading-tight sm:text-[1.75rem]">{{ __('profile.title') }}</h2>
                <p class="mt-1.5 max-w-2xl text-sm leading-relaxed text-stone">{{ __('profile.account_information') }}</p>
            </div>
            <a href="{{ route('dashboard') }}" class="btn-ghost">{{ __('navigation.dashboard') }}</a>
        </div>
    </x-slot>

    <div class="space-y-5">
        <x-auth-session-status :status="session('status')" />

        <div class="grid items-start gap-6 xl:grid-cols-[20rem_minmax(0,1fr)]">
            <aside class="space-y-4">
                <section class="card card-pad animate-fade-up text-center">
                    <x-user-avatar :user="$user" size="3xl" ring="ring-4 ring-slate-100" class="mx-auto" />

                    <h3 class="mt-4 break-words font-display text-lg font-bold text-ink">{{ $user->name }}</h3>
                    <p class="mt-1 text-sm text-stone">{{ $user->phone }}</p>

                    <div class="mt-4 flex flex-wrap justify-center gap-2">
                        <span class="badge {{ $user->isPhoneVerified() ? 'bg-forest/10 text-forest' : 'bg-amber-50 text-amber-700' }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ $user->isPhoneVerified() ? 'bg-forest' : 'bg-amber-500' }}"></span>
                            {{ __('profile.phone_verification') }}:
                            {{ $user->isPhoneVerified() ? __('profile.verified') : __('profile.not_verified') }}
                        </span>
                        <span class="badge bg-slate-100 text-slate-600">
                            {{ __('profile.account_status') }}: {{ __('profile.status.'.$user->status) }}
                        </span>
                    </div>
                </section>

                <section class="card card-pad animate-fade-up delay-1">
                    <p class="eyebrow">{{ __('profile.phone_verification') }}</p>
                    <div class="mt-3 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-ink">{{ $user->phone }}</p>
                            <p class="mt-0.5 text-xs text-stone">
                                {{ $user->isPhoneVerified() ? __('profile.verified') : __('profile.not_verified') }}
                            </p>
                        </div>
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl {{ $user->isPhoneVerified() ? 'bg-forest/10 text-forest' : 'bg-amber-50 text-amber-600' }}">
                            <svg class="h-4.5 w-4.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 1.5H8.25A2.25 2.25 0 0 0 6 3.75v16.5a2.25 2.25 0 0 0 2.25 2.25h7.5A2.25 2.25 0 0 0 18 20.25V3.75a2.25 2.25 0 0 0-2.25-2.25H13.5m-3 0V3h3V1.5m-3 0h3m-3 8.25h3m-3 3.75h3" />
                            </svg>
                        </span>
                    </div>

                    @unless ($user->isPhoneVerified())
                        <p class="mt-3 text-xs leading-relaxed text-stone">{{ __('phone.instructions') }}</p>
                        <a href="{{ route('otp.create') }}" class="btn-primary mt-4 w-full">{{ __('navigation.verify_phone') }}</a>
                    @endunless
                </section>
            </aside>

            <div class="space-y-6">
                <section class="card animate-fade-up delay-1">
                    <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                        <h3 class="font-display text-base font-bold text-ink">{{ __('profile.update') }}</h3>
                        <p class="mt-0.5 text-xs text-stone">{{ __('profile.account_information') }}</p>
                    </div>

                    <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="card-pad space-y-5">
                        @csrf
                        @method('PATCH')

                        <div>
                            <x-input-label for="name" :value="__('profile.name')" />
                            <x-text-input id="name" name="name" type="text" class="input mt-2" :value="old('name', $user->name)" required autocomplete="name" />
                            <x-input-error :messages="$errors->get('name')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="avatar" :value="__('profile.avatar_help')" />
                            <input id="avatar" name="avatar" type="file" accept="image/jpeg,image/png,image/webp" class="input mt-2 text-xs file:me-3 file:rounded-lg file:border-0 file:bg-forest file:px-3 file:py-2 file:text-xs file:font-semibold file:text-white hover:file:bg-forest-deep">
                            <x-input-error :messages="$errors->get('avatar')" class="mt-2" />
                        </div>

                        <div class="border-t border-slate-100 pt-5">
                            <x-primary-button>{{ __('profile.save') }}</x-primary-button>
                        </div>
                    </form>
                </section>

                <section class="card animate-fade-up delay-2">
                    <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                        <h3 class="font-display text-base font-bold text-ink">{{ __('profile.settings') }}</h3>
                        <p class="mt-0.5 text-xs text-stone">{{ __('profile.language_help') }}</p>
                    </div>

                    <div class="card-pad">
                        <x-input-label :value="__('navigation.language')" />
                        <div class="mt-2.5">
                            <x-locale-switcher />
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </div>
</x-app-layout>
