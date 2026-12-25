<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="min-w-0">
                <p class="eyebrow">{{ __('chat.eyebrow') }}</p>
                <h1 class="display-title mt-1.5 text-2xl leading-tight sm:text-[1.75rem]">{{ __('chat.heading') }}</h1>
                <p class="mt-1.5 max-w-2xl text-sm leading-relaxed text-stone">{{ __('chat.subheading') }}</p>
            </div>

            @if (($unreadMessageCount ?? 0) > 0)
                <div class="inline-flex items-center gap-2 rounded-full border border-forest/15 bg-forest/5 px-3.5 py-2 text-sm font-semibold text-forest">
                    <span class="relative flex h-2 w-2">
                        <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-forest/40"></span>
                        <span class="relative inline-flex h-2 w-2 rounded-full bg-forest"></span>
                    </span>
                    {{ number_format($unreadMessageCount) }} {{ __('chat.unread') }}
                </div>
            @endif
        </div>
    </x-slot>

    <div class="mx-auto max-w-5xl space-y-5">

        @if (session('error'))
            <div class="flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800" role="alert">
                <svg class="mt-0.5 h-4 w-4 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3h.008v.008H12v-.008ZM21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                </svg>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        @if ($conversations->isEmpty())
            <div class="animate-fade-up rounded-panel border border-dashed border-slate-300 bg-white/80 p-10 text-center shadow-soft sm:p-14">
                <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                    <svg class="h-8 w-8" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.4" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H8.25m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H12m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 0 1-2.555-.337A5.972 5.972 0 0 1 5.41 20.97a5.969 5.969 0 0 1-.474-.065 4.48 4.48 0 0 0 .978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25Z" />
                    </svg>
                </span>
                <h2 class="mt-5 font-display text-xl font-bold tracking-tight text-ink">{{ __('chat.empty_title') }}</h2>
                <p class="mx-auto mt-2 max-w-md text-sm leading-relaxed text-stone">{{ __('chat.empty_body') }}</p>
            </div>
        @else
            <div class="animate-fade-up overflow-hidden rounded-panel border border-slate-200/80 bg-white shadow-soft">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 sm:px-6">
                    <div class="flex items-center gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-slate-100 text-slate-600">
                            <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 13.5h3.86a2.25 2.25 0 0 1 2.012 1.244l.256.512a2.25 2.25 0 0 0 2.013 1.244h3.218a2.25 2.25 0 0 0 2.013-1.244l.256-.512a2.25 2.25 0 0 1 2.013-1.244h3.859m-17.5 0V6.108c0-1.135.845-2.098 1.976-2.192a48.424 48.424 0 0 1 11.048 0c1.131.094 1.976 1.057 1.976 2.192V13.5m-17.5 0v3.75c0 1.243 1.007 2.25 2.25 2.25h13c1.243 0 2.25-1.007 2.25-2.25V13.5" />
                            </svg>
                        </span>
                        <div>
                            <h2 class="font-display text-base font-bold text-ink">{{ __('chat.heading') }}</h2>
                            <p class="mt-0.5 text-xs text-stone">{{ number_format($conversations->total()) }}</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">
                            {{ number_format($conversations->total()) }}
                        </span>
                    </div>
                </div>

                <div class="divide-y divide-slate-100">
                    @foreach ($conversations as $conversation)
                        @php
                            $other = $conversation->otherParticipant(auth()->user());
                            $isBuyer = (int) $conversation->buyer_id === (int) auth()->id();
                            $preview = $conversation->latestMessage?->body;
                            $activity = $conversation->last_message_at ?? $conversation->created_at;
                            $hasUnread = (int) $conversation->unread_count > 0;
                        @endphp

                        <a href="{{ route('conversations.show', $conversation) }}" @class([
                            'group relative flex items-center gap-4 px-5 py-4 transition sm:px-6',
                            'bg-forest/[0.025] hover:bg-forest/[0.045]' => $hasUnread,
                            'hover:bg-slate-50/80' => ! $hasUnread,
                        ])>
                            @if ($hasUnread)
                                <span class="absolute inset-y-3 left-0 w-1 rounded-r-full bg-forest" aria-hidden="true"></span>
                            @endif

                            <x-user-avatar :user="$other" size="lg" tone="soft" ring="" />

                            <div class="min-w-0 flex-1">
                                <p @class(['truncate text-sm text-ink sm:text-[15px]', 'font-bold' => $hasUnread, 'font-semibold' => ! $hasUnread])>
                                    {{ $other?->name ?? __('chat.conversation') }}
                                </p>
                            </div>

                            <div class="flex shrink-0 items-center gap-3">
                                @if ($hasUnread)
                                    <span class="inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-forest px-1.5 text-[10px] font-bold text-white shadow-sm" title="{{ __('chat.unread') }}" aria-label="{{ __('chat.unread') }}: {{ $conversation->unread_count }}">
                                        {{ $conversation->unread_count }}
                                    </span>
                                @endif
                                <svg class="h-4 w-4 text-slate-300 transition group-hover:translate-x-0.5 group-hover:text-slate-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                                </svg>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>

            @if ($conversations->hasPages())
                <div class="pt-1">
                    {{ $conversations->links() }}
                </div>
            @endif
        @endif
    </div>
</x-app-layout>
