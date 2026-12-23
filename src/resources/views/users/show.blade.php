{{-- プロフィール（Issue #10）。ログインしていなくても見られる --}}
<x-app-layout>
    @php($isMe = auth()->id() === $user->id)

    <div class="bg-white px-4 pb-6 pt-5">
        <div class="flex items-center gap-3">
            <div class="h-16 w-16 shrink-0 rounded-full bg-gray-200"></div>
            <div class="min-w-0">
                <h1 class="truncate text-xl font-bold text-gray-900">{{ $user->name }}</h1>
                {{-- 性別は「答えない」なら表示しない --}}
                @if ($user->gender !== \App\Enums\Gender::NoAnswer)
                    <p class="text-sm text-gray-500">{{ $user->gender->label() }}</p>
                @endif
            </div>
        </div>

        {{--
            フォロー（Issue #15）。ログインしていて、自分以外・ブロック関係のない人にだけ出す
            ページを再読み込みせずに、フォローする・外す。相手との関係（友達など）も一緒に切り替える
        --}}
        @if ($relation !== null && auth()->user()->can('follow', $user))
            <div x-data="{
                relation: @js($relation),
                loading: false,
                get following() { return this.relation === 'friend' || this.relation === 'following'; },
                get label() {
                    return { friend: '🤝 友達', following: 'フォロー中', followed: 'フォローされています', none: '' }[this.relation];
                },
                async toggle() {
                    if (this.loading) return; // 通信中は押せない（二重送信を防ぐ）
                    this.loading = true;
                    try {
                        const res = await fetch('{{ route('users.follow', $user) }}', {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                                'Accept': 'application/json',
                            },
                        });
                        if (!res.ok) throw new Error(res.status);
                        this.relation = (await res.json()).relation;
                    } catch (e) {
                        alert('通信に失敗しました。もう一度お試しください。');
                    } finally {
                        this.loading = false;
                    }
                },
            }" class="mt-4 flex items-center gap-3">
                <button type="button" @click="toggle()" :disabled="loading" :aria-pressed="following.toString()"
                        :class="following ? 'border border-gray-300 bg-white text-gray-700 hover:bg-gray-50' : 'bg-pink-500 text-white hover:bg-pink-600'"
                        class="rounded-full px-5 py-1.5 text-sm font-bold disabled:opacity-50">
                    <span x-text="following ? 'フォロー中' : 'フォローする'">{{ in_array($relation, ['friend', 'following'], true) ? 'フォロー中' : 'フォローする' }}</span>
                </button>
                {{-- 相手との関係。「フォロー中」はボタンと同じなので、友達・フォローされていますだけ出す --}}
                <span x-show="relation === 'friend' || relation === 'followed'" x-text="label"
                      @if (! in_array($relation, ['friend', 'followed'], true)) style="display: none" @endif
                      class="rounded-full bg-pink-50 px-3 py-1 text-xs font-bold text-pink-700">{{ ['friend' => '🤝 友達', 'followed' => 'フォローされています'][$relation] ?? '' }}</span>
            </div>
        @endif

        <dl class="mt-4 grid grid-cols-[6rem_1fr] gap-y-1 text-sm">
            {{-- 推しの作品（Issue #12）。相手のプロフィールでは、自分と同じ作品をピンクにする --}}
            <dt class="text-gray-500">推しの作品</dt>
            <dd>
                @forelse ($user->works as $work)
                    @if (in_array($work->id, $myWorkIds, true))
                        <span class="mb-1 mr-1 inline-block rounded-full bg-pink-500 px-2.5 py-0.5 text-xs font-bold text-white">♡ {{ $work->name }}</span>
                    @else
                        <span class="mb-1 mr-1 inline-block rounded-full bg-gray-100 px-2.5 py-0.5 text-xs text-gray-700">{{ $work->name }}</span>
                    @endif
                @empty
                    <span class="text-gray-900">未登録</span>
                @endforelse
                @if (count(array_intersect($user->works->modelKeys(), $myWorkIds)) > 0)
                    <p class="text-xs text-pink-700">♡ はあなたと同じ推しの作品です</p>
                @endif
            </dd>

            <dt class="text-gray-500">推しキャラ</dt>
            <dd class="text-gray-900">{{ $user->oshi_character ?? '未登録' }}</dd>

            {{-- X は、本人と、一緒に行く人（承認した人・承認された人）にだけ見せる（UserPolicy の viewX。Issue #11） --}}
            @if ($user->xUrl() && auth()->user()?->can('viewX', $user))
                <dt class="text-gray-500">X</dt>
                <dd>
                    <a href="{{ $user->xUrl() }}" target="_blank" rel="noopener noreferrer"
                       class="text-indigo-600 underline hover:text-indigo-800">{{ '@'.$user->x_username }}</a>
                    <span class="ml-1 text-xs text-gray-400">（{{ $isMe ? '自分と、一緒に行く人にだけ表示' : '一緒に行く人にだけ表示' }}）</span>
                </dd>
            @endif
        </dl>

        {{-- 自己紹介（任意）。{{ }} でエスケープし、改行はそのまま表示する --}}
        @if ($user->bio)
            <p class="mt-4 whitespace-pre-line border-t border-gray-200 pt-4 text-sm text-gray-800">{{ $user->bio }}</p>
        @endif

        @if ($isMe)
            <a href="{{ route('profile.edit') }}"
               class="mt-5 block w-full rounded-md border border-gray-300 py-2.5 text-center text-sm font-bold text-gray-700 hover:bg-gray-50">
                プロフィールを編集
            </a>
            <a href="{{ route('bookmarks.index') }}"
               class="mt-3 block w-full rounded-md border border-gray-300 py-2.5 text-center text-sm font-bold text-gray-700 hover:bg-gray-50">
                ☆ 行きたいかも
            </a>
            <a href="{{ route('blocks.index') }}" class="mt-3 block text-center text-xs text-gray-500 underline hover:text-gray-700">ブロックした人</a>
        @endif

        {{-- ブロック中（Issue #16）。ブロックした本人にだけ出す --}}
        @if ($isBlocking)
            <div class="mt-5 flex items-center justify-between rounded-md bg-gray-100 px-4 py-3">
                <p class="text-sm text-gray-700">この人をブロックしています</p>
                <form method="POST" action="{{ route('users.unblock', $user) }}" onsubmit="return confirm('ブロックを解除しますか？\nお互いの募集が、また見えるようになります。')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="rounded-md border border-gray-300 bg-white px-3 py-1.5 text-sm text-gray-700 hover:bg-gray-50">解除する</button>
                </form>
            </div>
        @endif
    </div>

    {{--
        募集している日のカレンダー（Issue #43）
        出すのは募集中の日だけ（行くことに決まった予定や、空いている日は出さない）
        月の切り替えと日にちのタップは Alpine.js で動かす（ページを読み直さない）
    --}}
    <div class="mt-2 bg-white px-4 py-4">
        <h2 class="text-sm font-bold text-gray-700">募集している日</h2>

        @if (empty($calendarDates))
            <p class="py-4 text-center text-sm text-gray-500">募集している日はありません</p>
        @else
            <div x-data="{
                dates: @js($calendarDates),
                today: @js(now()->toDateString()),
                year: {{ now()->year }},
                month: {{ now()->month }}, // 1〜12
                selected: null,
                key(day) { return this.year + '-' + String(this.month).padStart(2, '0') + '-' + String(day).padStart(2, '0'); },
                get blanks() { return new Date(this.year, this.month - 1, 1).getDay(); }, // 1日の前の空き（日曜はじまり）
                get days() { return new Date(this.year, this.month, 0).getDate(); },      // その月の日数
                get isThisMonth() { return this.key(1).slice(0, 7) === this.today.slice(0, 7); },
                move(n) {
                    const d = new Date(this.year, this.month - 1 + n, 1);
                    this.year = d.getFullYear();
                    this.month = d.getMonth() + 1;
                    this.selected = null;
                },
                label(date) { return Number(date.slice(5, 7)) + '/' + Number(date.slice(8)); },
            }" class="mt-2">
                {{-- 月の切り替え。過ぎた月には戻れない --}}
                <div class="flex items-center justify-between">
                    <button type="button" @click="move(-1)" :disabled="isThisMonth" aria-label="前の月"
                            class="rounded px-3 py-1 text-gray-600 hover:bg-gray-100 disabled:invisible">‹</button>
                    <p class="text-sm font-bold text-gray-900" x-text="year + '年' + month + '月'">{{ now()->year }}年{{ now()->month }}月</p>
                    <button type="button" @click="move(1)" aria-label="次の月"
                            class="rounded px-3 py-1 text-gray-600 hover:bg-gray-100">›</button>
                </div>

                <div class="mt-1 grid grid-cols-7 text-center text-xs">
                    @foreach (['日', '月', '火', '水', '木', '金', '土'] as $weekday)
                        <div class="py-1 text-gray-500">{{ $weekday }}</div>
                    @endforeach
                    <template x-for="i in blanks" :key="'blank' + i"><div></div></template>
                    {{-- 募集がある日はピンクの丸。押すと、その日の募集を下に出す --}}
                    <template x-for="day in days" :key="key(day)">
                        <button type="button" :disabled="! dates[key(day)]"
                                @click="selected = selected === key(day) ? null : key(day)"
                                :class="{
                                    'bg-pink-500 font-bold text-white': selected === key(day),
                                    'bg-pink-100 font-bold text-pink-700 hover:bg-pink-200': dates[key(day)] && selected !== key(day),
                                    'text-gray-400': ! dates[key(day)],
                                    'ring-1 ring-gray-400': key(day) === today,
                                }"
                                class="mx-auto my-0.5 flex h-9 w-9 items-center justify-center rounded-full"
                                x-text="day"></button>
                    </template>
                </div>

                <p x-show="! selected" class="mt-2 text-center text-xs text-gray-500">ピンクの日を押すと、その日の募集が出ます</p>

                {{-- 押した日の募集。押すと詳細へ --}}
                <template x-if="selected">
                    <div class="mt-3 border-t border-gray-200 pt-3">
                        <p class="text-xs font-bold text-gray-700" x-text="label(selected) + ' の募集'"></p>
                        <ul class="mt-1 space-y-1">
                            <template x-for="item in dates[selected]" :key="item.url + item.time">
                                <li>
                                    <a :href="item.url" class="flex gap-3 rounded-md px-2 py-2 text-sm hover:bg-gray-50">
                                        <span class="shrink-0 text-gray-500" x-text="item.time"></span>
                                        <span class="truncate text-indigo-600 underline" x-text="item.title"></span>
                                    </a>
                                </li>
                            </template>
                        </ul>
                    </div>
                </template>
            </div>
        @endif
    </div>

    {{-- その人の募集（過去の募集も含む） --}}
    <div class="space-y-3 px-4 py-4">
        <h2 class="text-sm font-bold text-gray-700">{{ $isMe ? '自分の募集' : $user->name.'さんの募集' }}</h2>

        @forelse ($recruitments as $recruitment)
            <x-recruitment-card :recruitment="$recruitment" />
        @empty
            <p class="py-8 text-center text-sm text-gray-500">{{ $isBlocking ? 'ブロックしているため、募集は表示されません。' : 'まだ募集がありません。' }}</p>
        @endforelse

        <div class="pt-2">
            {{ $recruitments->links() }}
        </div>

        {{-- ブロックする（Issue #16）。間違えて押さないように、一番下に小さく出す --}}
        @auth
            @if (! $isMe && ! $isBlocking)
                <form method="POST" action="{{ route('users.block', $user) }}" class="pt-4 text-center"
                      onsubmit="return confirm('この人をブロックしますか？\n\nお互いの募集が見えなくなり、承認や「行きたい！」も取り消されます。相手には知らせません。{{ $sharesRecruitment ? '\n\n⚠️ この人と同じ募集に参加しています。当日会う可能性があります。' : '' }}')">
                    @csrf
                    <button type="submit" class="text-xs text-gray-500 underline hover:text-gray-700">この人をブロックする</button>
                </form>
            @endif

            {{-- 通報（Issue #16）。ブロックしたあとでもできる --}}
            @unless ($isMe)
                <p class="pt-1 text-center">
                    <a href="{{ route('users.reports.create', $user) }}" class="text-xs text-gray-500 underline hover:text-gray-700">この人を通報する</a>
                </p>
            @endunless
        @endauth
    </div>
</x-app-layout>
