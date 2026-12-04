{{-- 01 募集一覧（Figma）。タブ・カテゴリ／エリアの絞り込みは提出後に足す --}}
<x-app-layout>
    <div class="px-4 py-4 space-y-3">
        {{-- キーワード検索（GET で送るので、検索結果の URL をそのまま共有できる） --}}
        <form method="GET" action="{{ route('recruitments.index') }}" role="search" class="flex gap-2">
            <label for="keyword" class="sr-only">キーワード</label>
            <input id="keyword" name="keyword" type="search" value="{{ $keyword }}"
                   placeholder="🔍 作品名・推しキャラ・タイトルで検索"
                   class="min-w-0 flex-1 rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            <button type="submit" class="shrink-0 rounded-md bg-gray-800 px-4 text-sm font-bold text-white hover:bg-gray-700">検索</button>
        </form>

        @forelse ($recruitments as $recruitment)
            {{-- カードは components/recruitment-card.blade.php --}}
            <x-recruitment-card :recruitment="$recruitment" />
        @empty
            @if ($keyword !== '')
                {{-- 検索結果が0件のとき --}}
                <div class="py-12 text-center text-sm text-gray-500">
                    <p>「{{ $keyword }}」に一致する募集はありません。</p>
                    <a href="{{ route('recruitments.index') }}" class="mt-2 inline-block text-indigo-600 underline hover:text-indigo-800">検索をクリア</a>
                </div>
            @else
                <p class="py-12 text-center text-sm text-gray-500">まだ募集がありません。</p>
            @endif
        @endforelse

        <div class="pt-2">
            {{ $recruitments->links() }}
        </div>
    </div>

    {{-- 募集を作る＋ボタン（スクロールしても押せるように、画面の右下に固定する） --}}
    <div class="pointer-events-none fixed inset-x-0 bottom-6">
        <div class="mx-auto flex max-w-md justify-end px-4">
            <a href="{{ route('recruitments.create') }}" aria-label="募集する"
               class="pointer-events-auto flex h-14 w-14 items-center justify-center rounded-full bg-gray-800 text-3xl text-white shadow-lg hover:bg-gray-700">
                ＋
            </a>
        </div>
    </div>
</x-app-layout>
