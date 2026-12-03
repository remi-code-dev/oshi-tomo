{{-- 03 募集作成（Figma） --}}
<x-app-layout>
    <div class="bg-white px-4 py-6">
        <h1 class="text-xl font-bold text-gray-900">募集を作る</h1>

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
