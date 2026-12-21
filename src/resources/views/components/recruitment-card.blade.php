{{-- 募集一覧のカード（使い方：<x-recruitment-card :recruitment="$recruitment" />） --}}
@props(['recruitment'])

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
        <h2 class="truncate font-bold text-gray-900">
            {{-- 日時が過ぎた募集（プロフィールの募集一覧で出る）には「終了」を付ける --}}
            @if ($recruitment->event_at->isPast())
                <span class="mr-1 rounded bg-gray-500 px-1.5 py-0.5 align-middle text-xs font-normal text-white">終了</span>
            @elseif ($recruitment->closed_at)
                {{-- 締め切った募集（Issue #34）。一覧からは消さずに、印を付ける --}}
                <span class="mr-1 rounded bg-gray-500 px-1.5 py-0.5 align-middle text-xs font-normal text-white">締め切り</span>
            @endif
            {{ $recruitment->title }}
        </h2>
        <p class="mt-1 truncate text-xs text-gray-600">
            {{ $recruitment->work->name }}
            @if ($recruitment->oshi_character)
                ｜{{ $recruitment->oshi_character }}推し
            @endif
        </p>
        <p class="text-xs text-gray-600">
            {{-- 日程が決まったら決まった日時。決まる前は一番早い候補を出し、ほかにも候補があれば数を出す（Issue #33） --}}
            @if ($recruitment->date_decided_at)
                {{ $recruitment->event_at->isoFormat('M/D(ddd) HH:mm') }}（決定）｜{{ $recruitment->prefecture->name }}
            @else
                {{ ($recruitment->candidateDates->first()?->starts_at ?? $recruitment->event_at)->isoFormat('M/D(ddd) HH:mm') }}@if ($recruitment->candidateDates->count() > 1) ほか{{ $recruitment->candidateDates->count() - 1 }}件@endif｜{{ $recruitment->prefecture->name }}
            @endif
        </p>
        <div class="mt-1 flex flex-wrap gap-1 text-xs text-gray-600">
            {{-- 公開範囲（Issue #15）。見られる人にしかカードは出ないので、そのまま出す --}}
            @if ($recruitment->friends_only)
                <span class="rounded bg-pink-50 px-1.5 py-0.5 text-pink-700">👥 友達だけ</span>
            @endif
            @unless ($recruitment->allow_same_oshi)
                <span class="rounded bg-gray-100 px-1.5 py-0.5">同担拒否</span>
            @endunless
            {{-- 募集の条件（Issue #37）。例：女性のみ、20〜29歳 --}}
            @foreach ($recruitment->conditionLabels() as $label)
                <span class="rounded bg-gray-100 px-1.5 py-0.5">{{ $label }}</span>
            @endforeach
            <span class="rounded bg-gray-100 px-1.5 py-0.5">{{ $recruitment->category->name }}</span>
        </div>
        {{-- 「行きたい！」の数（コントローラーの withCount で数えたもの） --}}
        <p class="mt-1 text-right text-xs text-gray-500">♡ 行きたい！{{ $recruitment->wanted_users_count }}</p>
    </div>
</a>
