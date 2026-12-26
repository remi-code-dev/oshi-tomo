{{-- 01 募集一覧（Figma）。絞り込みは Issue #20 で足した --}}
@php
    $fieldClass = 'mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500';
    // 「⚙ 絞り込み（2）」の数。期間は「から」と「まで」で1つと数える
    $filterCount = collect($filters)->except(['from', 'to'])->count() + (($filters['from'] ?? $filters['to'] ?? null) ? 1 : 0);
@endphp
<x-app-layout>
    <div class="px-4 py-4 space-y-3">
        {{--
            キーワード検索と絞り込み（GET で送るので、検索結果の URL をそのまま共有できる）
            1つのフォームにまとめて、どちらのボタンで送っても、両方の条件が残るようにする
        --}}
        <form method="GET" action="{{ route('recruitments.index') }}" role="search" x-data="{ open: false }">
            <div class="flex gap-2">
                <label for="keyword" class="sr-only">キーワード</label>
                <input id="keyword" name="keyword" type="search" value="{{ $keyword }}"
                       placeholder="🔍 作品名・推しキャラ・タイトルで検索"
                       class="min-w-0 flex-1 rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                <button type="submit" class="shrink-0 rounded-md bg-gray-800 px-4 text-sm font-bold text-white hover:bg-gray-700">検索</button>
            </div>

            {{-- ふだんは閉じておき、押したら開く。使っている数を出して、閉じていても気づけるようにする --}}
            <div class="mt-2 flex items-center justify-between">
                <button type="button" @click="open = !open" :aria-expanded="open.toString()" aria-controls="filters"
                        class="rounded-md border px-3 py-1.5 text-sm {{ $filterCount > 0 ? 'border-pink-300 bg-pink-50 font-bold text-pink-700' : 'border-gray-300 text-gray-700' }}">
                    ⚙ 絞り込み@if ($filterCount > 0)（{{ $filterCount }}）@endif
                    <span x-text="open ? '▲' : '▼'">▼</span>
                </button>
                @if ($filterCount > 0)
                    {{-- 絞り込みだけを外す（キーワードは残す） --}}
                    <a href="{{ route('recruitments.index', array_filter(['keyword' => $keyword])) }}" class="text-sm text-gray-500 underline hover:text-gray-700">条件をクリア</a>
                @endif
            </div>

            <div id="filters" x-show="open" style="display: none" class="mt-2 space-y-3 rounded-md border border-gray-200 bg-white p-4">
                @foreach ([['work', '作品', $works], ['category', 'カテゴリ', $categories], ['prefecture', 'エリア', $prefectures]] as [$name, $label, $options])
                    <div>
                        <x-input-label :for="'filter_'.$name" :value="$label" />
                        <select id="filter_{{ $name }}" name="{{ $name }}" class="{{ $fieldClass }}">
                            <option value="">指定なし</option>
                            @foreach ($options as $option)
                                <option value="{{ $option->id }}" @selected(($filters[$name] ?? null) === $option->id)>{{ $option->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endforeach

                <div>
                    <x-input-label for="filter_from" value="日付" />
                    <div class="flex items-center gap-2">
                        <input id="filter_from" name="from" type="date" value="{{ $filters['from'] ?? '' }}" aria-label="この日から"
                               class="mt-1 block min-w-0 flex-1 rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <span class="mt-1 text-gray-500">〜</span>
                        <input id="filter_to" name="to" type="date" value="{{ $filters['to'] ?? '' }}" aria-label="この日まで"
                               class="mt-1 block min-w-0 flex-1 rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>
                    <p class="mt-1 text-xs text-gray-500">候補の日時が1つでも入っている募集を出します</p>
                </div>

                <div>
                    <x-input-label for="filter_gender" value="募集した人の性別" />
                    <select id="filter_gender" name="gender" class="{{ $fieldClass }}">
                        <option value="">指定なし</option>
                        @foreach ([\App\Enums\Gender::Female, \App\Enums\Gender::Male] as $gender)
                            <option value="{{ $gender->value }}" @selected(($filters['gender'] ?? null) === $gender->value)>{{ $gender->label() }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- 自分の年齢・性別を使う絞り込みは、ログインしている人だけ --}}
                @auth
                    <div>
                        <x-input-label for="filter_age_gap" value="年の差" />
                        <select id="filter_age_gap" name="age_gap" class="{{ $fieldClass }}">
                            <option value="">指定なし</option>
                            @foreach ($ageGaps as $gap)
                                <option value="{{ $gap }}" @selected(($filters['age_gap'] ?? null) === $gap)>{{ $gap }}歳差まで</option>
                            @endforeach
                        </select>
                        <p class="mt-1 text-xs text-gray-500">自分の年齢に近い人の募集を出します（相手の年齢は表示しません）</p>
                    </div>
                @endauth

                <label class="flex items-center gap-2 text-sm text-gray-800">
                    <input type="checkbox" name="same_oshi" value="1" @checked($filters['same_oshi'] ?? false)
                           class="rounded border-gray-300 text-pink-500 focus:ring-pink-500">
                    同担OKの募集だけ
                </label>
                @auth
                    <label class="flex items-center gap-2 text-sm text-gray-800">
                        <input type="checkbox" name="matchable" value="1" @checked($filters['matchable'] ?? false)
                               class="rounded border-gray-300 text-pink-500 focus:ring-pink-500">
                        条件に合う募集だけ（「行きたい！」を押せる募集）
                    </label>

                    {{-- 推しの作品の募集だけ（Issue #12）。作品を登録していない人には、登録する場所を案内する --}}
                    <div>
                        <label class="flex items-center gap-2 text-sm {{ $hasWorks ? 'text-gray-800' : 'text-gray-400' }}">
                            <input type="checkbox" name="my_works" value="1" @checked($filters['my_works'] ?? false) @disabled(! $hasWorks)
                                   class="rounded border-gray-300 text-pink-500 focus:ring-pink-500 disabled:opacity-40">
                            推しの作品の募集だけ
                        </label>
                        @unless ($hasWorks)
                            <p class="ml-6 mt-1 text-xs text-gray-500">
                                <a href="{{ route('profile.edit') }}" class="text-indigo-600 underline hover:text-indigo-800">プロフィール</a>で推しの作品を登録すると使えます
                            </p>
                        @endunless
                    </div>
                @endauth

                <button type="submit" class="w-full rounded-md bg-gray-800 py-2.5 text-sm font-bold text-white hover:bg-gray-700">この条件で探す</button>
            </div>
        </form>

        {{-- 検索・絞り込みをしているときは、件数を出す --}}
        @if ($keyword !== '' || $filterCount > 0)
            <p class="text-sm text-gray-600">{{ $recruitments->total() }}件の募集</p>
        @endif

        @forelse ($recruitments as $recruitment)
            {{-- カードは components/recruitment-card.blade.php --}}
            <x-recruitment-card :recruitment="$recruitment" />
        @empty
            @if ($filterCount > 0)
                {{-- 絞り込みの結果が0件のとき --}}
                <div class="py-12 text-center text-sm text-gray-500">
                    <p>条件に合う募集はありません。<br>条件を減らしてみてください。</p>
                    <a href="{{ route('recruitments.index', array_filter(['keyword' => $keyword])) }}" class="mt-2 inline-block text-indigo-600 underline hover:text-indigo-800">条件をクリア</a>
                </div>
            @elseif ($keyword !== '')
                {{-- 検索結果が0件のとき --}}
                <div class="py-12 text-center text-sm text-gray-500">
                    <p>「{{ $keyword }}」に一致する募集はありません。</p>
                    <a href="{{ route('recruitments.index') }}" class="mt-2 inline-block text-indigo-600 underline hover:text-indigo-800">検索をクリア</a>
                </div>
            @else
                <p class="py-12 text-center text-sm text-gray-500">まだ募集がありません。</p>
            @endif
        @endforelse

        <div class="pt-2">
            {{ $recruitments->links() }}
        </div>
    </div>

    {{-- 募集を作る＋ボタン（スクロールしても押せるように、画面の右下に固定する） --}}
    <div class="pointer-events-none fixed inset-x-0 bottom-6">
        <div class="mx-auto flex max-w-md justify-end px-4">
            <a href="{{ route('recruitments.create') }}" aria-label="募集する"
               class="pointer-events-auto flex h-14 w-14 items-center justify-center rounded-full bg-gray-800 text-3xl text-white shadow-lg hover:bg-gray-700">
                ＋
            </a>
        </div>
    </div>
</x-app-layout>
