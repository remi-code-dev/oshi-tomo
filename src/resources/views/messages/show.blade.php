{{-- メッセージの部屋（Issue #35）。募集した人と、承認された人だけが見られる。新しいメッセージは開き直すと出る --}}
<x-app-layout>
    <div class="bg-white pb-6">
        <div class="px-4 py-3">
            <a href="{{ route('recruitments.show', $recruitment) }}" class="text-sm text-gray-700 hover:text-gray-900">← 募集にもどる</a>
        </div>

        <div class="border-b border-gray-200 px-4 pb-3">
            <h1 class="text-lg font-bold text-gray-900">{{ $recruitment->title }}</h1>
            <p class="mt-1 text-xs text-gray-500">
                メンバー：{{ $members->pluck('name')->join('、') }}
            </p>
        </div>

        @include('messages._meeting-note')

        @if ($hasBlockedMember)
            <x-blocked-member-alert class="mx-4 mt-4" />
        @endif

        <x-safety-notice :recruitment="$recruitment" class="mx-4 mt-4" />

        {{-- メッセージ。古いものが上、新しいものが下 --}}
        <ul class="space-y-4 px-4 py-4">
            @forelse ($messages as $message)
                @if ($message->user_id === auth()->id())
                    {{-- 自分のメッセージは右側・ピンク --}}
                    <li class="flex flex-col items-end">
                        <p class="text-xs text-gray-400">{{ $message->created_at->isoFormat('M/D HH:mm') }}</p>
                        <p class="mt-1 max-w-[80%] whitespace-pre-line break-words rounded-lg bg-pink-500 px-3 py-2 text-sm text-white">{{ $message->body }}</p>
                    </li>
                @else
                    {{-- 他の人のメッセージは左側。アイコンと名前を付ける --}}
                    <li class="flex gap-2">
                        <div class="h-8 w-8 shrink-0 rounded-full bg-gray-200"></div>
                        <div class="min-w-0">
                            <p class="text-xs text-gray-500">
                                <a href="{{ route('users.show', $message->user) }}" class="font-medium text-gray-700 hover:underline">{{ $message->user->name }}</a>
                                <span class="ml-1 text-gray-400">{{ $message->created_at->isoFormat('M/D HH:mm') }}</span>
                            </p>
                            @if ($blockedIds->contains($message->user_id))
                                {{-- ブロックした人の本文は、「表示する」を押したときだけ見せる（Issue #16） --}}
                                {{-- ずっと隠すと、集合場所の変更などに気づけず危ないため、自分で読めるようにする --}}
                                <div x-data="{ shown: false }" class="mt-1 inline-block max-w-full rounded-lg bg-gray-100 px-3 py-2 text-sm">
                                    <p x-show="!shown" class="italic text-gray-400">{{ \App\Models\Message::HIDDEN_BODY }}</p>
                                    <p x-show="shown" style="display: none" class="whitespace-pre-line break-words text-gray-800">{{ $message->body }}</p>
                                    <button type="button" @click="shown = !shown" x-text="shown ? '隠す' : '表示する'" class="mt-1 text-xs text-gray-500 underline hover:text-gray-700">表示する</button>
                                </div>
                            @else
                                <p class="mt-1 inline-block max-w-full whitespace-pre-line break-words rounded-lg bg-gray-100 px-3 py-2 text-sm text-gray-800">{{ $message->body }}</p>
                            @endif
                            {{-- 通報（Issue #16） --}}
                            <a href="{{ route('users.reports.create', ['user' => $message->user, 'message' => $message->id]) }}"
                               class="mt-1 block text-xs text-gray-400 underline hover:text-gray-600">通報</a>
                        </div>
                    </li>
                @endif
            @empty
                <li class="py-8 text-center text-sm text-gray-500">まだメッセージはありません。<br>待ち合わせの場所や時間を相談しましょう。</li>
            @endforelse
        </ul>

        {{-- 入力欄。開いたとき・送ったあとに、ここまでスクロールする --}}
        <form method="POST" action="{{ route('recruitments.messages.store', $recruitment) }}"
              x-data x-init="$el.scrollIntoView({ block: 'end' })"
              class="border-t border-gray-200 px-4 pt-4">
            @csrf
            <label for="body" class="sr-only">メッセージ</label>
            <textarea id="body" name="body" rows="3" maxlength="1000" required
                      placeholder="メッセージを入力（1000文字まで）"
                      class="w-full rounded-md border-gray-300 text-sm focus:border-pink-500 focus:ring-pink-500">{{ old('body') }}</textarea>
            <x-input-error :messages="$errors->get('body')" class="mt-1" />

            <button type="submit" class="mt-2 w-full rounded-md bg-pink-500 py-3 font-bold text-white hover:bg-pink-600">送信する</button>
        </form>

        {{-- 参加をやめる（Issue #16）。承認された人にだけ出す。締め切ったあとでも押せる --}}
        @can('leave', $recruitment)
            <form method="POST" action="{{ route('recruitments.leave', $recruitment) }}" class="px-4 pt-6 text-center"
                  onsubmit="return confirm('参加をやめますか？\n\n募集した人に、やめたことを知らせます。この部屋は見られなくなります。')">
                @csrf
                <button type="submit" class="text-sm text-gray-500 underline hover:text-gray-700">参加をやめる</button>
            </form>
        @endcan
    </div>
</x-app-layout>
