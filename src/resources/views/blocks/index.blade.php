{{-- ブロックした人の一覧（Issue #16）。自分にだけ見える --}}
<x-app-layout>
    <div class="px-4 py-4">
        <a href="{{ route('users.show', auth()->user()) }}" class="text-sm text-gray-700 hover:text-gray-900">← マイページにもどる</a>
        <h1 class="mt-3 text-xl font-bold text-gray-900">ブロックした人</h1>
        <p class="mt-1 text-xs text-gray-500">お互いの募集が見えなくなります。ブロックしたことは、相手に知らせません。</p>

        <ul class="mt-3 divide-y divide-gray-200 overflow-hidden rounded-md border border-gray-200 bg-white">
            @forelse ($blockedUsers as $blockedUser)
                <li class="flex items-center gap-3 px-4 py-3">
                    <div class="h-8 w-8 shrink-0 rounded-full bg-gray-200"></div>
                    <a href="{{ route('users.show', $blockedUser) }}" class="min-w-0 flex-1 truncate text-sm font-medium text-gray-800 hover:underline">{{ $blockedUser->name }}</a>
                    <form method="POST" action="{{ route('users.unblock', $blockedUser) }}" onsubmit="return confirm('ブロックを解除しますか？\nお互いの募集が、また見えるようになります。')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="shrink-0 rounded-md border border-gray-300 px-3 py-1.5 text-sm text-gray-700 hover:bg-gray-50">解除する</button>
                    </form>
                </li>
            @empty
                <li class="py-8 text-center text-sm text-gray-500">ブロックした人はいません。</li>
            @endforelse
        </ul>

        <div class="pt-4">
            {{ $blockedUsers->links() }}
        </div>
    </div>
</x-app-layout>
