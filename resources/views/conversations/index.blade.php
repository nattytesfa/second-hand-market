<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-sm font-medium uppercase tracking-wider text-forest-soft">{{ __('chat.eyebrow') }}</p>
                <h1 class="mt-1 font-display text-2xl font-bold leading-tight text-ink">{{ __('chat.heading') }}</h1>
                <p class="mt-2 max-w-2xl text-sm leading-relaxed text-stone">{{ __('chat.subheading') }}</p>
            </div>
            <a href="{{ route('marketplace.index') }}" class="inline-flex items-center justify-center rounded-xl bg-forest px-4 py-2.5 text-sm font-semibold text-white shadow-soft transition hover:bg-forest-deep">
                {{ __('chat.browse') }}
            </a>
        </div>
    </x-slot>

    <div class="py-10 sm:py-12">
        <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
            <x-auth-session-status class="mb-4" :status="session('status')" />

            @if (session('error'))
                <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-3.5 py-2.5 text-sm font-medium text-red-800" role="alert">
                    {{ session('error') }}
                </div>
            @endif

            @if ($conversations->isEmpty())
                <div class="rounded-panel border border-dashed border-forest/20 bg-white/80 p-8 text-center shadow-soft sm:p-14">
                    <svg class="mx-auto h-12 w-12 text-forest-soft/60" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.3" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H8.25m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H12m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 0 1-2.555-.337A5.972 5.972 0 0 1 5.41 20.97a5.969 5.969 0 0 1-.474-.065 4.48 4.48 0 0 0 .978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25Z" />
                    </svg>
                    <h2 class="mt-4 font-display text-xl font-bold text-ink">{{ __('chat.empty_title') }}</h2>
                    <p class="mx-auto mt-2 max-w-xl text-sm leading-relaxed text-stone">{{ __('chat.empty_body') }}</p>
                    <a href="{{ route('marketplace.index') }}" class="mt-5 inline-flex rounded-xl bg-forest px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-forest-deep">
                        {{ __('chat.empty_cta') }}
                    </a>
                </div>
            @else
                <div class="overflow-hidden rounded-panel border border-forest/10 bg-white/90 shadow-soft">
                    @foreach ($conversations as $conversation)
                        @php
                            $other = $conversation->otherParticipant(auth()->user());
                            $isBuyer = (int) $conversation->buyer_id === (int) auth()->id();
                            $preview = $conversation->latestMessage?->body;
                            $activity = $conversation->last_message_at ?? $conversation->created_at;
                        @endphp

                        <a href="{{ route('conversations.show', $conversation) }}" class="group flex gap-3 border-b border-forest/10 p-4 transition last:border-b-0 hover:bg-mist/60 sm:gap-4 sm:p-5">
                            <div class="h-16 w-16 shrink-0 overflow-hidden rounded-xl bg-fog sm:h-20 sm:w-20">
                                @if ($conversation->item?->primaryImage?->url)
                                    <img src="{{ $conversation->item->primaryImage->url }}" alt="" class="h-full w-full object-cover" loading="lazy">
                                @else
                                    <span class="flex h-full w-full items-center justify-center text-xs text-stone">{{ __('marketplace.card.no_image') }}</span>
                                @endif
                            </div>

                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1">
                                    <p class="truncate font-semibold text-ink">{{ $other?->name ?? __('chat.conversation') }}</p>
                                    <time class="shrink-0 text-xs text-stone" datetime="{{ $activity?->toIso8601String() }}">
                                        {{ $activity?->translatedFormat('M j, H:i') }}
                                    </time>
                                </div>

                                <p class="mt-0.5 truncate text-xs font-semibold uppercase tracking-wider text-forest-soft">
                                    {{ $isBuyer ? __('chat.buyer') : __('chat.seller') }} · {{ $other?->name }}
                                </p>

                                <p class="mt-1 truncate text-sm font-medium text-ink group-hover:text-forest">
                                    {{ $conversation->item?->title }}
                                </p>

                                <div class="mt-1 flex items-center justify-between gap-3">
                                    <p class="truncate text-sm text-stone">
                                        {{ $preview ? \Illuminate\Support\Str::limit($preview, (int) config('chat.preview_limit', 90)) : __('chat.no_messages') }}
                                    </p>
                                    @if ((int) $conversation->unread_count > 0)
                                        <span class="shrink-0 rounded-full bg-forest px-2 py-0.5 text-[11px] font-bold leading-none text-white" title="{{ __('chat.unread') }}" aria-label="{{ __('chat.unread') }}: {{ $conversation->unread_count }}">
                                            {{ $conversation->unread_count }}<span class="sr-only"> {{ __('chat.unread') }}</span>
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </a>
                    @endforeach
                </div>

                <div class="mt-8">
                    {{ $conversations->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
