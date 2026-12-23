<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div class="min-w-0">
                <a href="{{ route('conversations.index') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-forest transition hover:text-forest-deep">
                    <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                    </svg>
                    {{ __('chat.back_to_inbox') }}
                </a>
                <h1 class="display-title mt-1.5 truncate text-2xl leading-tight sm:text-[1.75rem]">
                    {{ __('chat.conversation_with', ['name' => $conversation->otherParticipant(auth()->user())?->name ?? __('chat.conversation')]) }}
                </h1>
            </div>
            <span class="badge bg-forest/10 text-forest">
                <span class="h-1.5 w-1.5 rounded-full bg-forest"></span>
                {{ __('chat.heading') }}
            </span>
        </div>
    </x-slot>

    <div class="mx-auto max-w-6xl space-y-4">
        <x-auth-session-status :status="session('status')" />

        @if (session('error'))
            <div class="rounded-xl border border-red-200 bg-red-50 px-3.5 py-2.5 text-sm font-medium text-red-800" role="alert">
                {{ session('error') }}
            </div>
        @endif

        @if ($errors->any() && ! $errors->has('body'))
            <div class="rounded-xl border border-red-200 bg-red-50 px-3.5 py-2.5 text-sm font-medium text-red-800" role="alert">
                <ul class="space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="grid items-start gap-5 lg:grid-cols-[19rem_minmax(0,1fr)]">
            <aside class="space-y-4">
                <div class="overflow-hidden rounded-panel border border-slate-200/80 bg-white shadow-soft">
                    <a href="{{ route('items.show', ['item' => $conversation->item, 'slug' => $conversation->item?->publicSlug()]) }}" class="group block">
                        <div class="aspect-[4/3] bg-fog">
                            @if ($conversation->item?->primaryImage?->url)
                                <img src="{{ $conversation->item->primaryImage->url }}" alt="{{ $conversation->item->title }}" class="h-full w-full object-cover transition duration-300 group-hover:scale-[1.02]">
                            @else
                                <span class="flex h-full w-full items-center justify-center text-sm text-stone">{{ __('marketplace.card.no_image') }}</span>
                            @endif
                        </div>
                    </a>

                    <div class="p-4">
                        <p class="eyebrow">{{ __('chat.about_item') }}</p>
                        <h2 class="mt-1.5 break-words font-display text-base font-bold leading-snug text-ink">{{ $conversation->item?->title }}</h2>
                        <p class="mt-2 font-display text-lg font-extrabold text-forest">
                            {{ number_format((float) ($conversation->item?->price ?? 0), 2) }} <span class="text-xs font-bold">ETB</span>
                        </p>
                        <a href="{{ route('items.show', ['item' => $conversation->item, 'slug' => $conversation->item?->publicSlug()]) }}" class="mt-3 inline-flex items-center gap-1 text-sm font-semibold text-forest transition hover:text-forest-deep">
                            {{ __('chat.view_listing') }}
                            <svg class="h-3.5 w-3.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                            </svg>
                        </a>
                    </div>
                </div>

                <div class="rounded-panel border border-slate-200/80 bg-white p-4 shadow-soft">
                    <h2 class="eyebrow">{{ __('chat.conversation') }}</h2>
                    <div class="mt-3 space-y-3">
                        @foreach ([['user' => $conversation->buyer, 'role' => __('chat.buyer')], ['user' => $conversation->seller, 'role' => __('chat.seller')]] as $participant)
                            <div class="flex items-center gap-3">
                                <x-user-avatar :user="$participant['user']" size="md" tone="soft" ring="" />
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-ink">
                                        {{ $participant['user']?->name }}
                                        @if ($participant['user']?->is(auth()->user()))
                                            <span class="font-normal text-stone">({{ __('chat.you') }})</span>
                                        @endif
                                    </p>
                                    <p class="text-xs text-stone">{{ $participant['role'] }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <details class="group rounded-panel border border-slate-200/80 bg-white p-4 shadow-soft">
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-3 text-sm font-semibold text-forest">
                        {{ __('reports.conversation.action') }}
                        <svg class="h-4 w-4 transition group-open:rotate-180" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                        </svg>
                    </summary>
                    <p class="mt-2 text-xs leading-relaxed text-stone">{{ __('reports.conversation.body') }}</p>

                    <form method="POST" action="{{ route('reports.conversation', $conversation) }}" class="mt-3 space-y-3">
                        @csrf

                        <div>
                            <label for="conversation-report-reason" class="field-label text-xs">{{ __('reports.fields.reason') }}</label>
                            <select id="conversation-report-reason" name="reason" required class="input-sm mt-1">
                                <option value="">{{ __('reports.fields.reason_placeholder') }}</option>
                                @foreach ($conversationReportReasons as $reason)
                                    <option value="{{ $reason }}" @selected(old('reason') === $reason)>{{ __('reports.reasons.'.$reason) }}</option>
                                @endforeach
                            </select>
                            @error('reason')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label for="conversation-report-description" class="field-label text-xs">{{ __('reports.fields.description') }}</label>
                            <textarea id="conversation-report-description" name="description" rows="3" maxlength="1000" placeholder="{{ __('reports.fields.description_placeholder') }}" class="input-sm mt-1"></textarea>
                            @error('description')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                        </div>

                        <button type="submit" class="btn-secondary w-full py-2 text-xs">
                            {{ __('reports.submit') }}
                        </button>
                    </form>
                </details>
            </aside>

            <section
                data-chat
                data-poll-url="{{ route('conversations.messages.poll', $conversation) }}"
                data-after="{{ $lastMessageId }}"
                data-poll-interval="{{ (int) config('chat.poll_interval_ms', 4000) }}"
                class="flex h-[65vh] min-h-[30rem] flex-col overflow-hidden rounded-panel border border-slate-200/80 bg-white shadow-panel lg:h-[calc(100vh-13rem)]"
                aria-label="{{ __('chat.history_title') }}"
            >
                <div class="sticky top-0 z-10 flex items-center justify-between gap-3 border-b border-slate-100 bg-white/95 px-4 py-3 backdrop-blur sm:px-5">
                    <div class="min-w-0">
                        <p class="truncate text-sm font-semibold text-ink">{{ $conversation->item?->title }}</p>
                        <p class="text-xs text-stone">{{ __('chat.history_title') }}</p>
                    </div>
                    <span class="flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-[11px] font-semibold text-emerald-700">
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500" aria-hidden="true"></span>
                        {{ __('chat.heading') }}
                    </span>
                </div>

                <div data-chat-messages class="flex-1 space-y-4 overflow-y-auto bg-slate-50/60 p-4 sm:p-6">
                    @forelse ($messages as $message)
                        @include('conversations.partials.message', [
                            'message' => $message,
                            'isMine' => (int) $message->sender_id === (int) auth()->id(),
                        ])
                    @empty
                        <div data-chat-empty class="flex h-full items-center justify-center p-6 text-center text-sm text-stone">
                            {{ __('chat.no_messages') }}
                        </div>
                    @endforelse
                </div>

                <div data-chat-status class="hidden border-t border-amber-200 bg-amber-50 px-4 py-2 text-xs font-medium text-amber-800" role="status">
                    {{ __('chat.errors.network') }}
                </div>

                <form method="POST" action="{{ route('conversations.messages.store', $conversation) }}" class="border-t border-slate-100 bg-white p-3 sm:p-4">
                    @csrf

                    <div class="flex items-end gap-2">
                        <div class="min-w-0 flex-1">
                            <label for="message-body" class="sr-only">{{ __('chat.message') }}</label>
                            <textarea
                                id="message-body"
                                name="body"
                                rows="2"
                                required
                                maxlength="{{ (int) config('chat.message_max', 2000) }}"
                                placeholder="{{ __('chat.type_message') }}"
                                class="input resize-none bg-slate-50/70"
                            >{{ old('body') }}</textarea>
                            @error('body')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <button type="submit" class="btn-primary shrink-0 px-4 py-3">
                            <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 12 3.269 3.126A59.768 59.768 0 0 1 21.485 12 59.77 59.77 0 0 1 3.27 20.876L5.999 12Zm0 0h7.5" />
                            </svg>
                            {{ __('chat.send') }}
                        </button>
                    </div>
                </form>
            </section>
        </div>
    </div>
</x-app-layout>
