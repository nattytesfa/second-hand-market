<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="min-w-0">
                <a href="{{ route('conversations.index') }}" class="text-sm font-semibold text-forest transition hover:text-forest-deep">
                    ← {{ __('chat.back_to_inbox') }}
                </a>
                <h1 class="mt-1 truncate font-display text-2xl font-bold leading-tight text-ink">
                    {{ __('chat.conversation_with', ['name' => $conversation->otherParticipant(auth()->user())?->name ?? __('chat.conversation')]) }}
                </h1>
            </div>
        </div>
    </x-slot>

    <div class="py-6 sm:py-8">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
            <x-auth-session-status class="mb-4" :status="session('status')" />

            @if (session('error'))
                <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-3.5 py-2.5 text-sm font-medium text-red-800" role="alert">
                    {{ session('error') }}
                </div>
            @endif

            @if ($errors->any() && ! $errors->has('body'))
                <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-3.5 py-2.5 text-sm font-medium text-red-800" role="alert">
                    <ul class="space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="grid gap-5 lg:grid-cols-[20rem_minmax(0,1fr)]">
                <aside class="space-y-4">
                    <div class="overflow-hidden rounded-panel border border-forest/10 bg-white/90 shadow-soft">
                        <a href="{{ route('items.show', ['item' => $conversation->item, 'slug' => $conversation->item?->publicSlug()]) }}" class="block">
                            <div class="aspect-[4/3] bg-fog">
                                @if ($conversation->item?->primaryImage?->url)
                                    <img src="{{ $conversation->item->primaryImage->url }}" alt="{{ $conversation->item->title }}" class="h-full w-full object-cover">
                                @else
                                    <span class="flex h-full w-full items-center justify-center text-sm text-stone">{{ __('marketplace.card.no_image') }}</span>
                                @endif
                            </div>
                        </a>

                        <div class="p-4">
                            <p class="text-xs font-semibold uppercase tracking-wider text-forest-soft">{{ __('chat.about_item') }}</p>
                            <h2 class="mt-1 break-words font-display text-base font-bold leading-snug text-ink">{{ $conversation->item?->title }}</h2>
                            <p class="mt-2 font-display text-lg font-extrabold text-forest">
                                {{ number_format((float) ($conversation->item?->price ?? 0), 2) }} <span class="text-xs font-bold">ETB</span>
                            </p>
                            <a href="{{ route('items.show', ['item' => $conversation->item, 'slug' => $conversation->item?->publicSlug()]) }}" class="mt-3 inline-flex text-sm font-semibold text-forest transition hover:text-forest-deep">
                                {{ __('chat.view_listing') }} →
                            </a>
                        </div>
                    </div>

                    <div class="rounded-panel border border-forest/10 bg-white/90 p-4 shadow-soft">
                        <h2 class="font-display text-sm font-semibold uppercase tracking-wider text-forest-soft">{{ __('chat.conversation') }}</h2>
                        <div class="mt-3 space-y-3">
                            @foreach ([['user' => $conversation->buyer, 'role' => __('chat.buyer')], ['user' => $conversation->seller, 'role' => __('chat.seller')]] as $participant)
                                <div class="flex items-center gap-3">
                                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-forest text-sm font-bold text-white">
                                        {{ strtoupper(substr($participant['user']?->name ?? '?', 0, 1)) }}
                                    </span>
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

                    <details class="rounded-panel border border-forest/10 bg-white/90 p-4 shadow-soft">
                        <summary class="cursor-pointer text-sm font-semibold text-forest">{{ __('reports.conversation.action') }}</summary>
                        <p class="mt-2 text-xs leading-relaxed text-stone">{{ __('reports.conversation.body') }}</p>

                        <form method="POST" action="{{ route('reports.conversation', $conversation) }}" class="mt-3 space-y-3">
                            @csrf

                            <div>
                                <label for="conversation-report-reason" class="block text-xs font-semibold text-ink">{{ __('reports.fields.reason') }}</label>
                                <select id="conversation-report-reason" name="reason" required class="mt-1 w-full rounded-xl border border-forest/15 bg-white px-3 py-2 text-sm text-ink focus:border-forest focus:outline-none focus:ring-2 focus:ring-forest-soft/30">
                                    <option value="">{{ __('reports.fields.reason_placeholder') }}</option>
                                    @foreach ($conversationReportReasons as $reason)
                                        <option value="{{ $reason }}" @selected(old('reason') === $reason)>{{ __('reports.reasons.'.$reason) }}</option>
                                    @endforeach
                                </select>
                                @error('reason')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                            </div>

                            <div>
                                <label for="conversation-report-description" class="block text-xs font-semibold text-ink">{{ __('reports.fields.description') }}</label>
                                <textarea id="conversation-report-description" name="description" rows="3" maxlength="1000" placeholder="{{ __('reports.fields.description_placeholder') }}" class="mt-1 w-full rounded-xl border border-forest/15 bg-white px-3 py-2 text-sm text-ink focus:border-forest focus:outline-none focus:ring-2 focus:ring-forest-soft/30"></textarea>
                                @error('description')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                            </div>

                            <button type="submit" class="inline-flex w-full items-center justify-center rounded-xl border border-forest/20 bg-white px-4 py-2 text-sm font-semibold text-forest transition hover:border-forest/40 hover:bg-mist">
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
                    class="flex h-[65vh] min-h-[30rem] flex-col overflow-hidden rounded-panel border border-forest/10 bg-white/90 shadow-soft lg:h-[calc(100vh-13rem)]"
                    aria-label="{{ __('chat.history_title') }}"
                >
                    <div class="flex items-center justify-between gap-3 border-b border-forest/10 bg-white/80 px-4 py-3">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-ink">{{ $conversation->item?->title }}</p>
                            <p class="text-xs text-stone">{{ __('chat.history_title') }}</p>
                        </div>
                        <span class="h-2.5 w-2.5 shrink-0 rounded-full bg-forest" aria-hidden="true"></span>
                    </div>

                    <div data-chat-messages class="flex-1 space-y-4 overflow-y-auto bg-fog/40 p-4 sm:p-6">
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

                    <form method="POST" action="{{ route('conversations.messages.store', $conversation) }}" class="border-t border-forest/10 bg-white p-3 sm:p-4">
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
                                    class="block w-full resize-none rounded-xl border border-forest/15 bg-fog/60 px-3.5 py-2.5 text-sm text-ink placeholder:text-stone focus:border-forest focus:bg-white focus:outline-none focus:ring-2 focus:ring-forest-soft/30"
                                >{{ old('body') }}</textarea>
                                @error('body')
                                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <button type="submit" class="inline-flex shrink-0 items-center justify-center rounded-xl bg-forest px-4 py-3 text-sm font-semibold text-white shadow-soft transition hover:bg-forest-deep focus:outline-none focus-visible:ring-2 focus-visible:ring-forest-soft/50">
                                {{ __('chat.send') }}
                            </button>
                        </div>
                    </form>
                </section>
            </div>
        </div>
    </div>
</x-app-layout>
