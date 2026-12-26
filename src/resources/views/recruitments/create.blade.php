{{-- 03 募集作成（Figma） --}}
<x-app-layout>
    <div class="bg-white px-4 py-6">
        <h1 class="text-xl font-bold text-gray-900">募集を作る</h1>

        {{-- コピーして作るとき（Issue #60） --}}
        @if (isset($recruitment))
            <p class="mt-2 rounded-md bg-pink-50 px-3 py-2 text-sm text-pink-700">
                前の募集をコピーしました。候補の日時と写真は、新しく入れてください。
            </p>
        @endif

        {{-- 画像を送るため enctype="multipart/form-data" を付ける（ないと画像がサーバーに届かない） --}}
        <form method="POST" action="{{ route('recruitments.store') }}" enctype="multipart/form-data" class="mt-4 space-y-4">
            @csrf

            @include('recruitments._form')

            <button type="submit" class="w-full rounded-md bg-gray-800 py-3 font-bold text-white hover:bg-gray-700">
                募集する
            </button>
        </form>
    </div>
</x-app-layout>
