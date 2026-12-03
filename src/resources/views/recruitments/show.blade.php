{{-- 02 募集詳細（Figma）。「行きたい！」ボタンは Week 23（#8）で足す --}}
<x-app-layout>
    <div class="bg-white pb-8">
        <div class="px-4 py-3">
            <a href="{{ route('recruitments.index') }}" class="text-sm text-gray-700 hover:text-gray-900">← 一覧に戻る</a>
        </div>

        {{-- 写真（任意の項目なので、ないときは灰色の枠） --}}
        @if ($recruitment->image_path)
            <img src="{{ Storage::url($recruitment->image_path) }}" alt="" class="aspect-[4/3] w-full object-cover">
        @else
            <div class="flex aspect-[4/3] w-full items-center justify-center bg-gray-200 text-sm text-gray-500">写真なし</div>
        @endif

        <div class="px-4">
            <h1 class="mt-4 text-xl font-bold text-gray-900">{{ $recruitment->title }}</h1>

            {{-- 募集した人（プロフィール画面（#10）ができたらリンクにする） --}}
            <div class="mt-3 flex items-center gap-2 border-b border-gray-200 pb-3">
                <div class="h-8 w-8 rounded-full bg-gray-200"></div>
                <span class="text-sm font-medium text-gray-800">{{ $recruitment->user->name }}</span>
            </div>

            <dl class="mt-3 grid grid-cols-[6rem_1fr] gap-y-1 text-sm">
                <dt class="text-gray-500">作品</dt>
                <dd class="text-gray-900">{{ $recruitment->work->name }}</dd>

                <dt class="text-gray-500">推しキャラ</dt>
                <dd class="text-gray-900">{{ $recruitment->oshi_character ?? '指定なし' }}</dd>

                <dt class="text-gray-500">同担</dt>
                <dd class="text-gray-900">{{ $recruitment->allow_same_oshi ? 'OK' : '拒否' }}</dd>

                <dt class="text-gray-500">カテゴリ</dt>
                <dd class="text-gray-900">{{ $recruitment->category->name }}</dd>

                <dt class="text-gray-500">日時</dt>
                <dd class="text-gray-900">{{ $recruitment->event_at->isoFormat('M/D(ddd) HH:mm') }}</dd>

                <dt class="text-gray-500">エリア</dt>
                <dd class="text-gray-900">{{ $recruitment->prefecture->name }}</dd>

                <dt class="text-gray-500">募集人数</dt>
                <dd class="text-gray-900">{{ $recruitment->capacity }}人</dd>
            </dl>

            {{-- 説明文（任意）。{{ }} でエスケープし、改行はそのまま表示する --}}
            @if ($recruitment->description)
                <p class="mt-4 whitespace-pre-line border-t border-gray-200 pt-4 text-sm text-gray-800">{{ $recruitment->description }}</p>
            @endif

            {{-- 自分の募集のときだけ表示する（Policy の update）。本当の守りはコントローラーの authorize() --}}
            @can('update', $recruitment)
                <div class="mt-6 flex gap-3">
                    <a href="{{ route('recruitments.edit', $recruitment) }}"
                       class="flex-1 rounded-md bg-gray-800 py-3 text-center font-bold text-white hover:bg-gray-700">編集する</a>

                    {{-- 削除の前に確認ダイアログを出す（キャンセルなら送信しない） --}}
                    <form method="POST" action="{{ route('recruitments.destroy', $recruitment) }}" class="flex-1"
                          onsubmit="return confirm('この募集を削除しますか？元に戻せません。')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="w-full rounded-md border border-red-300 py-3 font-bold text-red-600 hover:bg-red-50">削除する</button>
                    </form>
                </div>
            @endcan
        </div>
    </div>
</x-app-layout>
