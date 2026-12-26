{{-- 02 募集詳細（Figma）。「行きたい！」ボタンは Week 23（#8）で足す --}}
<x-app-layout>
    <div class="bg-white pb-8">
        <div class="px-4 py-3">
            <a href="{{ route('recruitments.index') }}" class="text-sm text-gray-700 hover:text-gray-900">← 一覧に戻る</a>
        </div>

        {{-- 写真（任意の項目なので、ないときは灰色の枠） --}}
        @if ($recruitment->image_path)
            <img src="{{ Storage::url($recruitment->image_path) }}" alt="" class="aspect-[4/3] w-full object-cover">
        @else
            <div class="flex aspect-[4/3] w-full items-center justify-center bg-gray-200 text-sm text-gray-500">写真なし</div>
        @endif

        <div class="px-4">
            <h1 class="mt-4 text-xl font-bold text-gray-900">
                {{-- 締め切った募集には「締め切り」、日時が過ぎた募集には「終了」を付ける（Issue #34） --}}
                @if ($recruitment->event_at->isPast())
                    <span class="mr-1 rounded bg-gray-500 px-1.5 py-0.5 align-middle text-xs font-normal text-white">終了</span>
                @elseif ($recruitment->closed_at)
                    <span class="mr-1 rounded bg-gray-500 px-1.5 py-0.5 align-middle text-xs font-normal text-white">締め切り</span>
                @endif
                {{-- 公開範囲（Issue #15）。見られない人には 404 なので、見られる人にだけ出る --}}
                @if ($recruitment->friends_only)
                    <span class="mr-1 rounded bg-pink-50 px-1.5 py-0.5 align-middle text-xs font-normal text-pink-700">👥 友達だけ</span>
                @endif
                {{ $recruitment->title }}
            </h1>

            {{-- 募集した人。押すとプロフィール（#10）へ --}}
            <a href="{{ route('users.show', $recruitment->user) }}"
               class="mt-3 flex items-center gap-2 border-b border-gray-200 pb-3 hover:opacity-80">
                <div class="h-8 w-8 rounded-full bg-gray-200"></div>
                <span class="text-sm font-medium text-gray-800 underline decoration-gray-300">{{ $recruitment->user->name }}</span>
                <span class="ml-auto text-xs text-gray-400">プロフィールを見る ›</span>
            </a>

            <dl class="mt-3 grid grid-cols-[6rem_1fr] gap-y-1 text-sm">
                <dt class="text-gray-500">作品</dt>
                <dd class="text-gray-900">{{ $recruitment->work->name }}</dd>

                <dt class="text-gray-500">推しキャラ</dt>
                <dd class="text-gray-900">{{ $recruitment->oshi_character ?? '指定なし' }}</dd>

                <dt class="text-gray-500">同担</dt>
                <dd class="text-gray-900">{{ $recruitment->allow_same_oshi ? 'OK' : '拒否' }}</dd>

                <dt class="text-gray-500">カテゴリ</dt>
                <dd class="text-gray-900">{{ $recruitment->category->name }}</dd>

                {{-- 日程が決まったら、決まった日時だけ。決まる前は候補の日時（1つだけなら「日時」）（Issue #33） --}}
                @if ($recruitment->date_decided_at)
                    <dt class="text-gray-500">日時</dt>
                    <dd class="text-gray-900">
                        {{ $recruitment->event_at->isoFormat('M/D(ddd) HH:mm') }}
                        <span class="ml-1 rounded bg-pink-500 px-1.5 py-0.5 text-xs font-bold text-white">決定</span>
                    </dd>
                @else
                    <dt class="text-gray-500">{{ $recruitment->candidateDates->count() > 1 ? '候補の日時' : '日時' }}</dt>
                    <dd class="text-gray-900">
                        @foreach ($recruitment->candidateDates as $candidateDate)
                            <span class="block">{{ $candidateDate->starts_at->isoFormat('M/D(ddd) HH:mm') }}</span>
                        @endforeach
                    </dd>
                @endif

                <dt class="text-gray-500">エリア</dt>
                <dd class="text-gray-900">{{ $recruitment->prefecture->name }}</dd>

                <dt class="text-gray-500">募集人数</dt>
                <dd class="text-gray-900">{{ $recruitment->capacity }}人</dd>

                {{-- 募集の条件（Issue #37） --}}
                <dt class="text-gray-500">条件</dt>
                <dd class="text-gray-900">{{ implode('・', $recruitment->conditionLabels()) ?: '指定なし' }}</dd>
            </dl>

            {{-- 説明文（任意）。{{ }} でエスケープし、改行はそのまま表示する --}}
            @if ($recruitment->description)
                <p class="mt-4 whitespace-pre-line border-t border-gray-200 pt-4 text-sm text-gray-800">{{ $recruitment->description }}</p>
            @endif

            @if ($hasBlockedMember)
                <x-blocked-member-alert class="mt-6" />
            @endif

            {{-- メッセージの部屋へ（Issue #35）。承認された人と、承認した人がいる募集した本人にだけ出す --}}
            @if ($canOpenMessages)
                <x-safety-notice :recruitment="$recruitment" class="mt-6" />

                <a href="{{ route('recruitments.messages.show', $recruitment) }}"
                   class="mt-6 block w-full rounded-md border border-pink-300 py-3 text-center font-bold text-pink-600 hover:bg-pink-50">
                    💬 メッセージを開く
                </a>
            @endif

            {{-- 「行きたい！」ボタン（Figma 02 の状態の表を参照） --}}
            <div class="mt-6">
                @guest
                    @if ($recruitment->isClosed())
                        {{-- 締め切った募集（Issue #34） --}}
                        <p class="w-full rounded-md bg-gray-100 py-3 text-center font-bold text-gray-500">この募集は締め切りました</p>
                    @else
                        {{-- ログインしていない人 --}}
                        <a href="{{ route('login') }}"
                           class="block w-full rounded-md border border-gray-300 py-3 text-center font-bold text-gray-700 hover:bg-gray-50">
                            ログインして「行きたい！」を押す
                        </a>
                    @endif
                @else
                    @cannot('selectMember', $recruitment)
                        {{-- もう一度募集した、日程が決まっている募集（Issue #46）。〇×はないので、日時を先に伝える --}}
                        @if ($recruitment->date_decided_at && ! $recruitment->isClosed() && ! $myStatus)
                            <p class="mb-3 rounded-md bg-gray-50 px-4 py-3 text-center text-sm text-gray-700">
                                日程は {{ $recruitment->event_at->isoFormat('M/D(ddd) HH:mm') }} に決まっています。<br>この日に行ける方だけ押してください。
                            </p>
                        @endif
                        {{--
                            他の人の募集：Alpine.js で、ページを再読み込みせずに押す・取り消す
                            fetch で POST → WantController が JSON {wanted, count} を返す → 表示を切り替える
                        --}}
                        <div x-data="{
                            wanted: {{ $myStatus ? 'true' : 'false' }},
                            status: @js($myStatus?->value), // 返事（pending・approved・declined。押していなければ null）
                            count: {{ $recruitment->wanted_users_count }},
                            loading: false,
                            async toggle() {
                                if (this.loading) return; // 通信中は押せない（二重送信を防ぐ）
                                if (this.status === 'approved' && !confirm('取り消すと、承認も取り消されます。よろしいですか？')) return;
                                this.loading = true;
                                try {
                                    const res = await fetch('{{ route('recruitments.want', $recruitment) }}', {
                                        method: 'POST',
                                        headers: {
                                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                                            'Accept': 'application/json',
                                        },
                                    });
                                    if (!res.ok) throw new Error(res.status);
                                    const data = await res.json();
                                    this.wanted = data.wanted;
                                    this.status = data.wanted ? 'pending' : null; // 押し直すと返事待ちから始まる
                                    this.count = data.count;
                                } catch (e) {
                                    alert('通信に失敗しました。もう一度お試しください。');
                                } finally {
                                    this.loading = false;
                                }
                            },
                        }">
                            @can('want', $recruitment)
                                <button type="button" @click="toggle()" :disabled="loading"
                                        :class="wanted ? 'bg-pink-500 text-white hover:bg-pink-600' : 'border border-pink-300 text-pink-600 hover:bg-pink-50'"
                                        class="w-full rounded-md py-3 font-bold disabled:opacity-50">
                                    <span x-text="wanted ? '♥ 行きたい！済み' : '♡ 行きたい！'"></span>
                                    （<span x-text="count"></span>）
                                </button>
                            @elseif ($recruitment->isClosed())
                                {{-- 締め切った募集：押すことも取り消すこともできない（Issue #34） --}}
                                <p class="w-full rounded-md bg-gray-100 py-3 text-center font-bold text-gray-500">
                                    この募集は締め切りました（♡ {{ $recruitment->wanted_users_count }}）
                                </p>
                            @else
                                {{-- 条件（性別・年齢）に合わない人（Issue #37） --}}
                                <p class="w-full rounded-md bg-gray-100 py-3 text-center font-bold text-gray-500">
                                    この募集の条件に合いません（♡ {{ $recruitment->wanted_users_count }}）
                                </p>
                            @endcan

                            {{-- 行きたいかも（Issue #38）。ページを再読み込みせずに保存・取り消し。募集した人には知らせない --}}
                            @can('bookmark', $recruitment)
                                <div x-data="{
                                    bookmarked: {{ $bookmarked ? 'true' : 'false' }},
                                    saving: false,
                                    async toggleBookmark() {
                                        if (this.saving) return; // 通信中は押せない（二重送信を防ぐ）
                                        this.saving = true;
                                        try {
                                            const res = await fetch('{{ route('recruitments.bookmark', $recruitment) }}', {
                                                method: 'POST',
                                                headers: {
                                                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                                                    'Accept': 'application/json',
                                                },
                                            });
                                            if (!res.ok) throw new Error(res.status);
                                            this.bookmarked = (await res.json()).bookmarked;
                                        } catch (e) {
                                            alert('通信に失敗しました。もう一度お試しください。');
                                        } finally {
                                            this.saving = false;
                                        }
                                    },
                                }" class="mt-2 text-center">
                                    <button type="button" @click="toggleBookmark()" :disabled="saving" :aria-pressed="bookmarked.toString()"
                                            :class="bookmarked ? 'text-yellow-600' : 'text-gray-500'"
                                            class="text-sm font-bold hover:underline disabled:opacity-50">
                                        <span x-text="bookmarked ? '★ 保存済み（行きたいかも）' : '☆ 行きたいかも'">{{ $bookmarked ? '★ 保存済み（行きたいかも）' : '☆ 行きたいかも' }}</span>
                                    </button>
                                </div>
                            @endcan

                            {{-- 返事の表示（Issue #11）。押した本人にだけ見える。締め切ったあとは「返事待ち」を出さない --}}
                            @unless ($recruitment->isClosed())
                                <p x-show="status === 'pending'" @if ($myStatus !== \App\Enums\WantStatus::Pending) style="display: none" @endif
                                   class="mt-3 text-center text-sm text-gray-500">募集した人の返事を待っています</p>
                            @endunless

                            @if ($myStatus === \App\Enums\WantStatus::Approved)
                                <p x-show="status === 'approved'"
                                   class="mt-3 rounded-md bg-pink-50 px-4 py-3 text-center text-sm font-bold text-pink-700">🎉 一緒に行く人に選ばれました！</p>
                            @elseif ($myStatus === \App\Enums\WantStatus::Declined)
                                <div x-show="status === 'declined'" class="mt-3 rounded-md bg-gray-50 px-4 py-3 text-center text-sm text-gray-600">
                                    <p>今回はご縁がありませんでした。ほかの募集も見てみませんか？</p>
                                    <a href="{{ route('recruitments.index') }}" class="mt-1 inline-block font-bold text-pink-600 underline hover:text-pink-700">募集の一覧を見る</a>
                                </div>
                            @endif

                            {{--
                                候補の日時に 〇× を付ける（Issue #33）。見送りになった人・日程が決まったあとは出さない
                                「行きたい！」を押す前は隠しておき、押したらすぐ出す（x-show）
                            --}}
                            {{-- 押す前の人にも出しておく（押したらすぐ見えるように）ので、answerDates ではなく、ここで条件を書く --}}
                            @if ($myStatus !== \App\Enums\WantStatus::Declined && ! $recruitment->isClosed() && $recruitment->date_decided_at === null)
                                <form method="POST" action="{{ route('recruitments.answers.update', $recruitment) }}"
                                      x-show="wanted" @unless ($myStatus) style="display: none" @endunless
                                      class="mt-4 rounded-md border border-gray-200 p-4">
                                    @csrf
                                    @method('PUT')
                                    <h2 class="text-sm font-bold text-gray-700">行ける日に〇を付けてください</h2>
                                    <x-input-error :messages="$errors->get('answers')" class="mt-2" />

                                    <ul class="mt-2 space-y-2">
                                        @foreach ($recruitment->candidateDates as $candidateDate)
                                            @php($answer = $myAnswers->get($candidateDate->id))
                                            <li class="flex items-center justify-between gap-2">
                                                <span class="text-sm text-gray-800">{{ $candidateDate->starts_at->isoFormat('M/D(ddd) HH:mm') }}</span>
                                                <span class="flex gap-2">
                                                    @foreach ([1 => '〇', 0 => '×'] as $value => $label)
                                                        <label class="cursor-pointer">
                                                            <input type="radio" name="answers[{{ $candidateDate->id }}]" value="{{ $value }}" @checked($answer !== null && (int) $answer === $value) class="peer sr-only">
                                                            {{-- 選んだときの色：〇 はピンク、× は灰色（ひと目で区別できるように） --}}
                                                            <span class="block rounded-md border border-gray-300 px-4 py-1.5 text-sm font-bold text-gray-500 peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-pink-300 {{ $value === 1 ? 'peer-checked:border-pink-500 peer-checked:bg-pink-500' : 'peer-checked:border-gray-500 peer-checked:bg-gray-500' }}">{{ $label }}</span>
                                                        </label>
                                                    @endforeach
                                                </span>
                                            </li>
                                        @endforeach
                                    </ul>

                                    <button type="submit" class="mt-4 w-full rounded-md bg-gray-800 py-2.5 text-sm font-bold text-white hover:bg-gray-700">保存する</button>
                                </form>
                            @endif
                        </div>
                    @else
                        {{-- 自分の募集：件数だけ表示する（押せない）。締め切ったら、そのことも出す --}}
                        <p class="w-full rounded-md bg-gray-100 py-3 text-center font-bold text-gray-600">
                            @if ($recruitment->isClosed())
                                この募集は締め切りました（♡ {{ $recruitment->wanted_users_count }}）
                            @else
                                ♡ 行きたい！（{{ $recruitment->wanted_users_count }}）
                            @endif
                        </p>
                        @include('recruitments._wanted-users')
                        {{-- 日程がまだ決まっていないときだけ（もう一度募集した募集は、日時が決まったまま。Issue #46） --}}
                        @if (! $recruitment->isClosed() && $recruitment->date_decided_at === null)
                            @include('recruitments._decide-date')
                        @endif

                        {{-- 手動で締め切る（Issue #34）。確認してから送る --}}
                        @can('close', $recruitment)
                            <form method="POST" action="{{ route('recruitments.close', $recruitment) }}" class="mt-6"
                                  onsubmit="return confirm('募集を締め切りますか？\n締め切ったあとも、空きがあれば、もう一度募集できます。')">
                                @csrf
                                <button type="submit" class="w-full rounded-md border border-gray-300 py-2.5 text-sm font-bold text-gray-700 hover:bg-gray-50">募集を締め切る</button>
                                <p class="mt-1 text-center text-xs text-gray-500">締め切ると、新しく「行きたい！」を押せなくなります</p>
                            </form>
                        @endcan

                        {{-- もう一度募集する（Issue #46）。締め切ったあと、空きがあるときだけ --}}
                        @can('reopen', $recruitment)
                            <form method="POST" action="{{ route('recruitments.reopen', $recruitment) }}" class="mt-6"
                                  onsubmit="return confirm('もう一度募集しますか？\n{{ $recruitment->date_decided_at ? '日時は変わりません。' : '' }}返事待ちの人に知らせます。')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="w-full rounded-md border border-pink-300 py-2.5 text-sm font-bold text-pink-600 hover:bg-pink-50">
                                    もう一度募集する（あと{{ $recruitment->capacity - $recruitment->approvedUsers()->count() }}人）
                                </button>
                                <p class="mt-1 text-center text-xs text-gray-500">参加する人が抜けて空きがあるときに、また「行きたい！」を受け付けます</p>
                            </form>
                        @endcan
                    @endcannot
                @endguest
            </div>

            {{-- 自分の募集のときだけ表示する（Policy の update）。本当の守りはコントローラーの authorize() --}}
            @can('update', $recruitment)
                <div class="mt-6 flex gap-3">
                    <a href="{{ route('recruitments.edit', $recruitment) }}"
                       class="flex-1 rounded-md bg-gray-800 py-3 text-center font-bold text-white hover:bg-gray-700">編集する</a>

                    {{-- 削除の前に確認ダイアログを出す（キャンセルなら送信しない） --}}
                    <form method="POST" action="{{ route('recruitments.destroy', $recruitment) }}" class="flex-1"
                          onsubmit="return confirm('この募集を削除しますか？元に戻せません。')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="w-full rounded-md border border-red-300 py-3 font-bold text-red-600 hover:bg-red-50">削除する</button>
                    </form>
                </div>

                {{-- 同じような募集を、もう一度入力しなくていいように（Issue #60）。締め切った募集・過ぎた募集でも出す --}}
                <a href="{{ route('recruitments.create', ['copy' => $recruitment->id]) }}"
                   class="mt-3 block text-center text-sm text-gray-600 underline hover:text-gray-800">この募集をコピーして作る</a>
            @endcan
        </div>
    </div>
</x-app-layout>
