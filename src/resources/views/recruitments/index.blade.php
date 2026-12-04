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
            {{-- カード全体を詳細へのリンクにする --}}
            <a href="{{ route('recruitments.show', $recruitment) }}"
               class="flex gap-3 rounded-lg border border-gray-200 bg-white p-3 hover:bg-gray-50">
                {{-- 写真（任意の項目なので、ないときは灰色の枠） --}}
                <div class="flex h-24 w-24 shrink-0 items-center justify-center overflow-hidden rounded bg-gray-200 text-xs text-gray-500">
                    @if ($recruitment->image_path)
                        <img src="{{ Storage::url($recruitment->image_path) }}" alt="" class="h-full w-full object-cover">
                    @else
                        写真なし
                    @endif
                </div>

                <div class="min-w-0 flex-1">
                    <h2 class="truncate font-bold text-gray-900">{{ $recruitment->title }}</h2>
                    <p class="mt-1 truncate text-xs text-gray-600">
                        {{ $recruitment->work->name }}
                        @if ($recruitment->oshi_character)
                            ｜{{ $recruitment->oshi_character }}推し
                        @endif
                    </p>
                    <p class="text-xs text-gray-600">
                        {{ $recruitment->event_at->isoFormat('M/D(ddd) HH:mm') }}｜{{ $recruitment->prefecture->name }}
                    </p>
                    <div class="mt-1 flex flex-wrap gap-1 text-xs text-gray-600">
                        @unless ($recruitment->allow_same_oshi)
                            <span class="rounded bg-gray-100 px-1.5 py-0.5">同担拒否</span>
                        @endunless
                        <span class="rounded bg-gray-100 px-1.5 py-0.5">{{ $recruitment->category->name }}</span>
                    </div>
                    {{-- 「行きたい！」の数（コントローラーの withCount で数えたもの） --}}
                    <p class="mt-1 text-right text-xs text-gray-500">♡ 行きたい！{{ $recruitment->wanted_users_count }}</p>
                </div>
            </a>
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
