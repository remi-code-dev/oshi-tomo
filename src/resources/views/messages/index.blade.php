{{-- メッセージの一覧（Issue #35）。自分が入っている部屋を、最後のメッセージが新しい順に出す --}}
<x-app-layout>
    <div class="px-4 py-4">
        <h1 class="text-xl font-bold text-gray-900">メッセージ</h1>

        <ul class="mt-3 divide-y divide-gray-200 overflow-hidden rounded-md border border-gray-200 bg-white">
            @forelse ($recruitments as $recruitment)
                <li>
                    <a href="{{ route('recruitments.messages.show', $recruitment) }}" class="block px-4 py-3 hover:bg-gray-50">
                        <div class="flex items-baseline gap-2">
                            <p class="min-w-0 flex-1 truncate text-sm font-bold text-gray-900">{{ $recruitment->title }}</p>
                            @if ($recruitment->latestMessage)
                                <p class="shrink-0 text-xs text-gray-400">{{ $recruitment->latestMessage->created_at->isoFormat('M/D HH:mm') }}</p>
                            @endif
                        </div>
                        <p class="mt-1 truncate text-sm text-gray-500">
                            @if ($recruitment->latestMessage)
                                {{ $recruitment->latestMessage->user->name }}：{{ $blockedIds->contains($recruitment->latestMessage->user_id) ? \App\Models\Message::HIDDEN_BODY : $recruitment->latestMessage->body }}
                            @else
                                まだメッセージはありません
                            @endif
                        </p>
                    </a>
                </li>
            @empty
                <li class="py-8 text-center text-sm text-gray-500">
                    メッセージを送り合える募集はまだありません。<br>
                    募集した人と、承認された人で送り合えます。
                </li>
            @endforelse
        </ul>

        <div class="pt-4">
            {{ $recruitments->links() }}
        </div>
    </div>
</x-app-layout>
