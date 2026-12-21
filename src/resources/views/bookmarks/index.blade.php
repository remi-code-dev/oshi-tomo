{{-- 行きたいかも（Issue #38）。自分が保存した募集の一覧。自分にだけ見える --}}
<x-app-layout>
    <div class="px-4 py-4 space-y-3">
        <a href="{{ route('users.show', auth()->user()) }}" class="text-sm text-gray-700 hover:text-gray-900">← マイページにもどる</a>
        <h1 class="text-xl font-bold text-gray-900">行きたいかも</h1>
        <p class="text-xs text-gray-500">保存した募集です。保存したことは、募集した人に知らせません。</p>

        @forelse ($recruitments as $recruitment)
            <x-recruitment-card :recruitment="$recruitment" />
        @empty
            <div class="py-12 text-center text-sm text-gray-500">
                <p>まだ保存した募集はありません。<br>募集の詳細で「☆ 行きたいかも」を押すと、ここに保存されます。</p>
                <a href="{{ route('recruitments.index') }}" class="mt-2 inline-block font-bold text-pink-600 underline hover:text-pink-700">募集の一覧を見る</a>
            </div>
        @endforelse

        <div class="pt-2">
            {{ $recruitments->links() }}
        </div>
    </div>
</x-app-layout>
