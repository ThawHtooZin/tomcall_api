<x-filament-panels::page>
    <style>
        .tc-wrap { display: flex; flex-direction: column; gap: 12px; }
        .tc-row { display: flex; }
        .tc-row.left { justify-content: flex-start; }
        .tc-row.right { justify-content: flex-end; }
        .tc-bubble {
            max-width: 82%;
            padding: 10px 12px;
            border-radius: 18px;
            box-shadow: 0 8px 20px rgba(0,0,0,0.12);
        }
        .tc-bubble.left { background: rgba(255,255,255,0.06); }
        .tc-bubble.right { background: #2AABEE; color: #fff; box-shadow: 0 8px 20px rgba(42,171,238,0.25); }
        .tc-meta { display:flex; justify-content: space-between; gap: 12px; font-size: 12px; opacity: .8; }
        .tc-body { margin-top: 6px; white-space: pre-wrap; line-height: 1.5; }
    </style>

    <div class="space-y-6">
        <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
            <div class="text-sm text-gray-500 dark:text-gray-400">Conversation</div>
            <div class="mt-1 text-lg font-semibold">
                #{{ $conversation['id'] }}
            </div>
            <div class="mt-3">
                <div class="text-sm font-medium">Participants</div>
                <ul class="mt-2 space-y-1 text-sm">
                    @foreach ($conversation['users'] as $u)
                        <li class="flex items-center justify-between gap-3">
                            <div class="truncate">
                                <span class="font-medium">{{ $u['name'] }}</span>
                                @if (!empty($u['username']))
                                    <span class="text-gray-500 dark:text-gray-400">(@{{ $u['username'] }})</span>
                                @endif
                            </div>
                            <div class="text-gray-500 dark:text-gray-400">{{ $u['phone'] }}</div>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>

        <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
            <div class="flex items-center justify-between">
                <div class="text-sm font-medium">Messages (latest 200)</div>
            </div>
            <div class="mt-3 tc-wrap">
                @forelse ($messages as $m)
                    @php
                        $senderId = $m['sender']['id'] ?? null;
                        $isRight = $senderId && ($senderId === ($conversation['right_user_id'] ?? null));
                    @endphp

                    <div class="tc-row {{ $isRight ? 'right' : 'left' }}">
                        <div class="tc-bubble {{ $isRight ? 'right' : 'left' }}">
                            <div class="tc-meta">
                                <div style="overflow:hidden; text-overflow: ellipsis; white-space: nowrap;">
                                    <strong>{{ $m['sender']['name'] ?? 'Unknown' }}</strong>
                                    @if (!empty($m['sender']['username']))
                                        <span>(@{{ $m['sender']['username'] }})</span>
                                    @endif
                                </div>
                                <div style="flex-shrink:0;">{{ $m['created_at'] }}</div>
                            </div>
                            <div class="tc-body">{{ $m['body'] }}</div>
                        </div>
                    </div>
                @empty
                    <div class="text-sm text-gray-500 dark:text-gray-400">No messages yet.</div>
                @endforelse
            </div>
        </div>
    </div>
</x-filament-panels::page>

