{{--
    待ち合わせメモ（Issue #58）。メッセージの部屋の一番上に固定で出す
    部屋のメンバーなら誰でも書ける。勝手に変えられても分かるように、最後に直した人と日時を出す
    「直す」を押すと、その場で入力欄に切り替わる（エラーで戻ってきたときは、入力欄を開いたままにする）
--}}
@php($hasError = $errors->hasAny(\App\Models\Recruitment::MEETING_NOTE_FIELDS))
@php($decidedAt = $recruitment->date_decided_at ? $recruitment->event_at : null)
<section x-data="{ editing: @js($hasError) }" class="mx-4 mt-4 rounded-md border border-amber-200 bg-amber-50 px-4 py-3">
    <div class="flex items-center justify-between">
        <h2 class="text-sm font-bold text-gray-900">📌 待ち合わせメモ</h2>
        <button type="button" x-show="! editing" @click="editing = true" class="text-xs text-gray-600 underline hover:text-gray-800">
            {{ $recruitment->hasMeetingNote() ? '直す' : '書く' }}
        </button>
    </div>
    <p class="mt-1 text-xs text-gray-500">
        決まった日程：{{ $decidedAt?->isoFormat('M/D(ddd) HH:mm') ?? 'まだ決まっていません' }}
    </p>

    {{-- 見るとき --}}
    <div x-show="! editing" @style(['display: none' => $hasError])>
        @if ($recruitment->hasMeetingNote())
            <dl class="mt-2 space-y-1 text-sm text-gray-800">
                <div class="flex gap-2">
                    <dt class="w-16 shrink-0 text-gray-500">🕐 日時</dt>
                    <dd>{{ $recruitment->meeting_at?->isoFormat('M/D(ddd) HH:mm') ?? '未定' }}</dd>
                </div>
                <div class="flex gap-2">
                    <dt class="w-16 shrink-0 text-gray-500">📍 場所</dt>
                    <dd class="min-w-0 break-words">{{ $recruitment->meeting_place ?? '未定' }}</dd>
                </div>
                @if (filled($recruitment->meeting_note))
                    <div class="flex gap-2">
                        <dt class="w-16 shrink-0 text-gray-500">📝 メモ</dt>
                        <dd class="min-w-0 whitespace-pre-line break-words">{{ $recruitment->meeting_note }}</dd>
                    </div>
                @endif
            </dl>
            <p class="mt-2 text-xs text-gray-400">
                {{ $recruitment->meetingNoteEditor?->name ?? '退会したユーザー' }}さんが {{ $recruitment->meeting_note_updated_at?->isoFormat('M/D HH:mm') }} に更新
            </p>
        @else
            <p class="mt-2 text-sm text-gray-600">まだ書かれていません。集まる時間・場所・目印を書いておくと、当日に探さずに済みます。</p>
        @endif
    </div>

    {{-- 書く・直すとき --}}
    <form method="POST" action="{{ route('recruitments.meeting-note.update', $recruitment) }}"
          x-show="editing" @style(['display: none' => ! $hasError]) class="mt-2 space-y-3">
        @csrf
        @method('PUT')

        <div>
            <label for="meeting_at" class="text-xs font-medium text-gray-700">🕐 待ち合わせの日時</label>
            {{-- まだ書いていないときは、決まった日程を入れておく（そのままでも、早めてもいい） --}}
            <input id="meeting_at" name="meeting_at" type="datetime-local"
                   value="{{ old('meeting_at', ($recruitment->meeting_at ?? $decidedAt)?->format('Y-m-d\TH:i')) }}"
                   class="mt-1 block w-full rounded-md border-gray-300 text-sm focus:border-pink-500 focus:ring-pink-500">
            <x-input-error :messages="$errors->get('meeting_at')" class="mt-1" />
        </div>

        <div>
            <label for="meeting_place" class="text-xs font-medium text-gray-700">📍 待ち合わせの場所（100文字まで）</label>
            <input id="meeting_place" name="meeting_place" type="text" maxlength="100"
                   value="{{ old('meeting_place', $recruitment->meeting_place) }}"
                   placeholder="例：〇〇駅 東口の改札を出たところ"
                   class="mt-1 block w-full rounded-md border-gray-300 text-sm focus:border-pink-500 focus:ring-pink-500">
            <x-input-error :messages="$errors->get('meeting_place')" class="mt-1" />
        </div>

        <div>
            <label for="meeting_note" class="text-xs font-medium text-gray-700">📝 メモ（500文字まで）</label>
            <textarea id="meeting_note" name="meeting_note" rows="3" maxlength="500"
                      placeholder="例：推しの缶バッジを付けたトートバッグが目印です"
                      class="mt-1 block w-full rounded-md border-gray-300 text-sm focus:border-pink-500 focus:ring-pink-500">{{ old('meeting_note', $recruitment->meeting_note) }}</textarea>
            <x-input-error :messages="$errors->get('meeting_note')" class="mt-1" />
        </div>

        <p class="text-xs text-gray-500">この部屋のメンバーだけが見られます。メンバーなら誰でも直せます。全部空にして保存すると、メモを消します。</p>

        <div class="flex gap-2">
            <button type="submit" class="flex-1 rounded-md bg-pink-500 py-2 text-sm font-bold text-white hover:bg-pink-600">保存する</button>
            <button type="button" @click="editing = false" class="flex-1 rounded-md border border-gray-300 bg-white py-2 text-sm text-gray-700 hover:bg-gray-50">やめる</button>
        </div>
    </form>
</section>
