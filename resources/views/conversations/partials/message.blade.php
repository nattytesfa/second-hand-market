@php
    $mine = (bool) ($isMine ?? false);
    $senderName = $message->sender?->name ?? '?';
    $initial = strtoupper(substr($senderName, 0, 1));
@endphp

<div data-message-id="{{ $message->id }}" class="flex items-end gap-2 {{ $mine ? 'flex-row-reverse' : 'flex-row' }}">
    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-xs font-bold {{ $mine ? 'bg-forest text-white' : 'bg-mist text-forest' }}" aria-hidden="true">
        {{ $initial }}
    </span>

    <div class="flex max-w-[85%] flex-col {{ $mine ? 'items-end' : 'items-start' }}">
        <div @class([
            'rounded-2xl px-3.5 py-2.5 text-sm leading-relaxed shadow-sm',
            'rounded-br-md bg-forest text-white' => $mine,
            'rounded-bl-md border border-forest/10 bg-white text-ink' => ! $mine,
        ])>
            <p class="whitespace-pre-line break-words">{{ $message->body }}</p>
        </div>

        <div class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[11px] text-stone {{ $mine ? 'justify-end' : '' }}">
            <span class="font-medium">{{ $mine ? __('chat.you') : $senderName }}</span>
            <time datetime="{{ $message->created_at?->toIso8601String() }}">{{ $message->created_at?->translatedFormat('M j, H:i') }}</time>
            @if ($mine)
                <span class="font-semibold {{ $message->read_at ? 'text-forest' : 'text-stone' }}">
                    {{ $message->read_at ? __('chat.read') : __('chat.sent') }}
                </span>
            @endif
        </div>
    </div>
</div>
