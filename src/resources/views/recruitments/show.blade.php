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
            <h1 class="mt-4 text-xl font-bold text-gray-900">{{ $recruitment->title }}</h1>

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

                {{-- 候補の日時（Issue #33）。1つだけなら「日時」として出す --}}
                <dt class="text-gray-500">{{ $recruitment->candidateDates->count() > 1 ? '候補の日時' : '日時' }}</dt>
                <dd class="text-gray-900">
                    @foreach ($recruitment->candidateDates as $candidateDate)
                        <span class="block">{{ $candidateDate->starts_at->isoFormat('M/D(ddd) HH:mm') }}</span>
                    @endforeach
                </dd>

                <dt class="text-gray-500">エリア</dt>
                <dd class="text-gray-900">{{ $recruitment->prefecture->name }}</dd>

                <dt class="text-gray-500">募集人数</dt>
                <dd class="text-gray-900">{{ $recruitment->capacity }}人</dd>
            </dl>

            {{-- 説明文（任意）。{{ }} でエスケープし、改行はそのまま表示する --}}
            @if ($recruitment->description)
                <p class="mt-4 whitespace-pre-line border-t border-gray-200 pt-4 text-sm text-gray-800">{{ $recruitment->description }}</p>
            @endif

            {{-- 「行きたい！」ボタン（Figma 02 の状態の表を参照） --}}
            <div class="mt-6">
                @guest
                    {{-- ログインしていない人 --}}
                    <a href="{{ route('login') }}"
                       class="block w-full rounded-md border border-gray-300 py-3 text-center font-bold text-gray-700 hover:bg-gray-50">
                        ログインして「行きたい！」を押す
                    </a>
                @else
                    @can('want', $recruitment)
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
                            <button type="button" @click="toggle()" :disabled="loading"
                                    :class="wanted ? 'bg-pink-500 text-white hover:bg-pink-600' : 'border border-pink-300 text-pink-600 hover:bg-pink-50'"
                                    class="w-full rounded-md py-3 font-bold disabled:opacity-50">
                                <span x-text="wanted ? '♥ 行きたい！済み' : '♡ 行きたい！'"></span>
                                （<span x-text="count"></span>）
                            </button>

                            {{-- 返事の表示（Issue #11）。押した本人にだけ見える --}}
                            <p x-show="status === 'pending'" @if ($myStatus !== \App\Enums\WantStatus::Pending) style="display: none" @endif
                               class="mt-3 text-center text-sm text-gray-500">募集した人の返事を待っています</p>

                            @if ($myStatus === \App\Enums\WantStatus::Approved)
                                <p x-show="status === 'approved'"
                                   class="mt-3 rounded-md bg-pink-50 px-4 py-3 text-center text-sm font-bold text-pink-700">🎉 一緒に行く人に選ばれました！</p>
                            @elseif ($myStatus === \App\Enums\WantStatus::Declined)
                                <div x-show="status === 'declined'" class="mt-3 rounded-md bg-gray-50 px-4 py-3 text-center text-sm text-gray-600">
                                    <p>今回はご縁がありませんでした。ほかの募集も見てみませんか？</p>
                                    <a href="{{ route('recruitments.index') }}" class="mt-1 inline-block font-bold text-pink-600 underline hover:text-pink-700">募集の一覧を見る</a>
                                </div>
                            @endif
                        </div>
                    @else
                        {{-- 自分の募集：件数だけ表示する（押せない） --}}
                        <p class="w-full rounded-md bg-gray-100 py-3 text-center font-bold text-gray-600">
                            ♡ 行きたい！（{{ $recruitment->wanted_users_count }}）
                        </p>
                        @include('recruitments._wanted-users')
                    @endcan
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
            @endcan
        </div>
    </div>
</x-app-layout>
