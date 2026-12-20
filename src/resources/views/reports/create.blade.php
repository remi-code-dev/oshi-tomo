{{-- 通報フォーム（Issue #16）。プロフィールと、メッセージの部屋から開く --}}
<x-app-layout>
    <div class="bg-white px-4 py-4">
        <a href="{{ $message ? route('recruitments.messages.show', $message->recruitment_id) : route('users.show', $user) }}"
           class="text-sm text-gray-700 hover:text-gray-900">← もどる</a>
        <h1 class="mt-3 text-xl font-bold text-gray-900">{{ $user->name }}さんを通報する</h1>
        <p class="mt-1 text-xs text-gray-500">運営者が内容を確認します。通報したことは、相手に知らせません。うその通報はしないでください。</p>

        {{-- 続けて送ったとき（1分に1回まで） --}}
        @if ($errors->has('report'))
            <p class="mt-3 rounded-md border border-red-200 bg-red-50 px-4 py-2 text-sm text-red-700" role="alert">{{ $errors->first('report') }}</p>
        @endif

        @if ($message)
            <div class="mt-4 rounded-md border border-gray-200 bg-gray-50 px-4 py-3">
                <p class="text-xs text-gray-500">通報するメッセージ（{{ $message->created_at->isoFormat('M/D HH:mm') }}）</p>
                <p class="mt-1 whitespace-pre-line break-words text-sm text-gray-800">{{ $message->body }}</p>
            </div>
        @endif

        <form method="POST" action="{{ route('users.reports.store', $user) }}" class="mt-4">
            @csrf
            @if ($message)
                <input type="hidden" name="message_id" value="{{ $message->id }}">
            @endif

            <fieldset>
                <legend class="text-sm font-bold text-gray-700">理由<span class="ml-1 text-xs font-normal text-red-500">必須</span></legend>
                <div class="mt-2 space-y-2">
                    @foreach (\App\Enums\ReportCategory::cases() as $category)
                        <label class="flex cursor-pointer items-center gap-2 rounded-md border border-gray-300 px-3 py-2.5 text-sm text-gray-800 hover:bg-gray-50">
                            <input type="radio" name="category" value="{{ $category->value }}" required @checked(old('category') === $category->value)
                                   class="border-gray-300 text-pink-500 focus:ring-pink-500">
                            {{ $category->label() }}
                        </label>
                    @endforeach
                </div>
                <x-input-error :messages="$errors->get('category')" class="mt-1" />
            </fieldset>

            <div class="mt-4">
                <label for="reason" class="text-sm font-bold text-gray-700">くわしい内容<span class="ml-1 text-xs font-normal text-gray-500">「その他」のときは必須</span></label>
                <textarea id="reason" name="reason" rows="4" maxlength="1000" placeholder="いつ、何があったか（1000文字まで）"
                          class="mt-1 w-full rounded-md border-gray-300 text-sm focus:border-pink-500 focus:ring-pink-500">{{ old('reason') }}</textarea>
                <x-input-error :messages="$errors->get('reason')" class="mt-1" />
            </div>

            @unless ($isBlocking)
                <label class="mt-4 flex cursor-pointer items-start gap-2 text-sm text-gray-800">
                    <input type="checkbox" name="block" value="1" @checked(old('block'))
                           class="mt-0.5 rounded border-gray-300 text-pink-500 focus:ring-pink-500">
                    <span>
                        この人をブロックする
                        <span class="block text-xs text-gray-500">お互いの募集が見えなくなり、承認や「行きたい！」も取り消されます。</span>
                    </span>
                </label>
            @endunless

            <button type="submit" class="mt-6 w-full rounded-md bg-gray-800 py-3 font-bold text-white hover:bg-gray-700">通報する</button>
        </form>
    </div>
</x-app-layout>
