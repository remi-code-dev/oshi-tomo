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
