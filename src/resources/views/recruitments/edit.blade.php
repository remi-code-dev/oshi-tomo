{{-- 募集の編集（Figma 03 と同じレイアウト） --}}
<x-app-layout>
    <div class="bg-white px-4 py-6">
        <div class="flex items-center justify-between">
            <h1 class="text-xl font-bold text-gray-900">募集を編集する</h1>
            <a href="{{ route('recruitments.show', $recruitment) }}" class="text-sm text-gray-600 hover:text-gray-900">キャンセル</a>
        </div>

        <form method="POST" action="{{ route('recruitments.update', $recruitment) }}" enctype="multipart/form-data" class="mt-4 space-y-4">
            @csrf
            {{-- HTML のフォームは GET と POST しか送れないので、PUT として扱うように指定する --}}
            @method('PUT')

            @include('recruitments._form')

            <button type="submit" class="w-full rounded-md bg-gray-800 py-3 font-bold text-white hover:bg-gray-700">
                更新する
            </button>
        </form>
    </div>
</x-app-layout>
