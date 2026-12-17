{{-- 「行きたい！」を押した人の一覧（Issue #11）。募集した本人にだけ表示する --}}
@php($approvedCount = $wantedUsers->where('pivot.status', 'approved')->count())

<section class="mt-4">
    <h2 class="text-sm font-bold text-gray-700">
        「行きたい！」を押した人（承認 {{ $approvedCount }}／{{ $recruitment->capacity }}人）
    </h2>

    {{-- 募集人数に達しているときなどのエラー --}}
    <x-input-error :messages="$errors->get('status')" class="mt-2" />

    <ul class="mt-2 divide-y divide-gray-200 border-y border-gray-200">
        @forelse ($wantedUsers as $wantedUser)
            @php($status = \App\Enums\WantStatus::from($wantedUser->pivot->status))
            <li class="flex items-center gap-2 py-3">
                <a href="{{ route('users.show', $wantedUser) }}" class="flex min-w-0 flex-1 items-center gap-2 hover:opacity-80">
                    <div class="h-8 w-8 shrink-0 rounded-full bg-gray-200"></div>
                    <span class="truncate text-sm font-medium text-gray-800 underline decoration-gray-300">{{ $wantedUser->name }}</span>
                </a>

                @if ($status === \App\Enums\WantStatus::Pending)
                    <form method="POST" action="{{ route('recruitments.wants.update', [$recruitment, $wantedUser]) }}">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="status" value="approved">
                        <button type="submit" class="rounded-md bg-pink-500 px-3 py-1.5 text-sm font-bold text-white hover:bg-pink-600">承認</button>
                    </form>
                    {{-- 押し間違いを防ぐため、見送りの前に確認する --}}
                    <form method="POST" action="{{ route('recruitments.wants.update', [$recruitment, $wantedUser]) }}"
                          onsubmit="return confirm('見送りにしますか？相手の画面にも「ご縁がありませんでした」と表示されます。')">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="status" value="declined">
                        <button type="submit" class="rounded-md border border-gray-300 px-3 py-1.5 text-sm font-bold text-gray-700 hover:bg-gray-50">見送り</button>
                    </form>
                @else
                    <span class="shrink-0 text-xs font-bold {{ $status === \App\Enums\WantStatus::Approved ? 'text-pink-600' : 'text-gray-400' }}">
                        {{ $status === \App\Enums\WantStatus::Approved ? '承認済み' : $status->label() }}
                    </span>
                    {{-- 返事待ちに戻す --}}
                    <form method="POST" action="{{ route('recruitments.wants.update', [$recruitment, $wantedUser]) }}">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="status" value="pending">
                        <button type="submit" class="rounded-md border border-gray-300 px-3 py-1.5 text-sm text-gray-600 hover:bg-gray-50">取り消す</button>
                    </form>
                @endif
            </li>
        @empty
            <li class="py-4 text-center text-sm text-gray-500">まだいません。</li>
        @endforelse
    </ul>
</section>
