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
                    {{ __('chat.heading') }}
                </h1>
            </div>
            <span class="badge bg-forest/10 text-forest">
                <span class="h-1.5 w-1.5 rounded-full bg-forest"></span>
                {{ __('chat.heading') }}
            </span>
        </div>
    </x-slot>

    <div class="mx-auto max-w-6xl space-y-4">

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

        <div class="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_18rem]">
            <div class="min-w-0 lg:order-1">

            <section
                data-chat
                data-poll-url="{{ route('conversations.messages.poll', $conversation) }}"
                data-after="{{ $lastMessageId }}"
                data-poll-interval="{{ (int) config('chat.poll_interval_ms', 4000) }}"
                class="flex h-[65vh] min-h-[30rem] flex-col overflow-hidden rounded-panel border border-slate-200/80 bg-white shadow-panel lg:h-[calc(100vh-13rem)]"
                aria-label="{{ __('chat.history_title') }}"
            >
                <div class="sticky top-0 z-10 flex items-center justify-between gap-3 border-b border-slate-100 bg-white/95 px-4 py-3 backdrop-blur sm:px-5">
                    <div class="flex min-w-0 items-center gap-3">
                        <x-user-avatar :user="$conversation->otherParticipant(auth()->user())" size="md" tone="soft" ring="" />
                        <p class="truncate text-sm font-semibold text-ink">{{ __('chat.heading') }}</p>
                    </div>
                    <span class="hidden items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-[11px] font-semibold text-emerald-700 sm:inline-flex">
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500" aria-hidden="true"></span>
                        {{ __('chat.history_title') }}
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

            <aside class="space-y-4 lg:order-2">
                <details class="group overflow-hidden rounded-panel border border-slate-200/80 bg-white shadow-soft">
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-4 py-3.5 text-sm font-semibold text-ink hover:bg-slate-50">
                        <span class="flex min-w-0 items-center gap-3">
                            @if ($conversation->item?->primaryImage?->url)
                                <img src="{{ $conversation->item->primaryImage->url }}" alt="" class="h-10 w-10 shrink-0 rounded-lg object-cover bg-slate-100" loading="lazy">
                            @else
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-400">
                                    <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909M3.75 21h16.5A2.25 2.25 0 0 0 22.5 18.75V5.25A2.25 2.25 0 0 0 20.25 3H3.75A2.25 2.25 0 0 0 1.5 5.25v13.5A2.25 2.25 0 0 0 3.75 21Z" /></svg>
                                </span>
                            @endif
                            <span class="min-w-0">
                                <span class="block text-[11px] font-bold uppercase tracking-[0.14em] text-stone">{{ __('chat.about_item') }}</span>
                                <span class="mt-0.5 block truncate text-sm font-semibold text-ink">{{ $conversation->item?->title }}</span>
                            </span>
                        </span>
                        <svg class="h-4 w-4 shrink-0 text-stone transition group-open:rotate-180" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                        </svg>
                    </summary>
                    <div class="border-t border-slate-100 px-4 py-4">
                        <p class="font-display text-lg font-extrabold text-forest">
                            {{ number_format((float) ($conversation->item?->price ?? 0), 2) }} <span class="text-xs font-bold text-stone">ETB</span>
                        </p>
                        <a href="{{ route('items.show', ['item' => $conversation->item, 'slug' => $conversation->item?->publicSlug()]) }}" class="mt-3 inline-flex items-center gap-1.5 text-sm font-semibold text-forest transition hover:text-forest-deep">
                            {{ __('chat.view_listing') }}
                            <svg class="h-3.5 w-3.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                            </svg>
                        </a>
                    </div>
                </details>

                <details class="group overflow-hidden rounded-panel border border-red-200/80 bg-white shadow-soft">
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-4 py-3.5 text-sm font-semibold text-red-700 transition hover:bg-red-50/60">
                        <span class="flex items-center gap-2.5">
                            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-red-50 text-red-600 ring-1 ring-red-100">
                                <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 3v1.5M3 21v-6m0 0 2.77-.693a9 9 0 0 1 6.208.682l.108.054a9 9 0 0 0 6.086.71l3.114-.732a48.524 48.524 0 0 1-.005-10.499l-3.11.732a9 9 0 0 1-6.085-.711l-.108-.054a9 9 0 0 0-6.208-.682L3 4.5M3 15V4.5" />
                                </svg>
                            </span>
                            {{ __('reports.conversation.action') }}
                        </span>
                        <svg class="h-4 w-4 text-red-400 transition group-open:rotate-180" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                        </svg>
                    </summary>

                    <div class="border-t border-red-100 bg-red-50/30 px-4 py-4">
                        <p class="text-xs leading-relaxed text-stone">{{ __('reports.conversation.body') }}</p>

                        <form method="POST" action="{{ route('reports.conversation', $conversation) }}" class="mt-4 space-y-3">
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

                            <button type="submit" class="btn-danger w-full py-2.5 text-xs">
                                {{ __('reports.submit') }}
                            </button>
                        </form>
                    </div>
                </details>
            </aside>
        </div>
    </div>
</x-app-layout>
