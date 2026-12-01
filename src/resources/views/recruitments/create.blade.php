{{-- 03 募集作成（Figma） --}}
@php
    // 選択肢の見た目を、Breeze の入力欄（x-text-input）とそろえる
    $fieldClass = 'mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500';
@endphp

<x-app-layout>
    <div class="bg-white px-4 py-6">
        <h1 class="text-xl font-bold text-gray-900">募集を作る</h1>

        {{-- 画像を送るため enctype="multipart/form-data" を付ける（ないと画像がサーバーに届かない） --}}
        <form method="POST" action="{{ route('recruitments.store') }}" enctype="multipart/form-data" class="mt-4 space-y-4">
            @csrf

            {{-- タイトル --}}
            <div>
                <x-input-label for="title" value="タイトル" />
                <x-text-input id="title" name="title" type="text" class="mt-1 block w-full" :value="old('title')"
                              placeholder="例：コラボカフェ一緒に行こう" maxlength="50" required />
                <x-input-error :messages="$errors->get('title')" class="mt-2" />
            </div>

            {{-- 作品（「その他」はコントローラーで最後に並べている） --}}
            <div>
                <x-input-label for="work_id" value="作品" />
                <select id="work_id" name="work_id" class="{{ $fieldClass }}" required>
                    <option value="">選んでください</option>
                    @foreach ($works as $work)
                        <option value="{{ $work->id }}" @selected(old('work_id') == $work->id)>{{ $work->name }}</option>
                    @endforeach
                </select>
                <p class="mt-1 text-xs text-gray-500">一覧にない作品は「その他」を選び、推しキャラの欄に作品名も書いてください</p>
                <x-input-error :messages="$errors->get('work_id')" class="mt-2" />
            </div>

            {{-- 推しキャラ（任意） --}}
            <div>
                <x-input-label for="oshi_character" value="推しキャラ（任意）" />
                <x-text-input id="oshi_character" name="oshi_character" type="text" class="mt-1 block w-full"
                              :value="old('oshi_character')" placeholder="例：五条悟" maxlength="50" />
                <x-input-error :messages="$errors->get('oshi_character')" class="mt-2" />
            </div>

            {{-- 同担（最初は「同担OK」を選んだ状態） --}}
            <div>
                <x-input-label value="同担" />
                <div class="mt-2 flex gap-6 text-sm text-gray-700">
                    <label class="flex items-center gap-2">
                        <input type="radio" name="allow_same_oshi" value="1" class="text-indigo-600 focus:ring-indigo-500"
                               @checked(old('allow_same_oshi', '1') === '1')>
                        同担OK
                    </label>
                    <label class="flex items-center gap-2">
                        <input type="radio" name="allow_same_oshi" value="0" class="text-indigo-600 focus:ring-indigo-500"
                               @checked(old('allow_same_oshi') === '0')>
                        同担拒否
                    </label>
                </div>
                <x-input-error :messages="$errors->get('allow_same_oshi')" class="mt-2" />
            </div>

            {{-- カテゴリ --}}
            <div>
                <x-input-label for="category_id" value="カテゴリ" />
                <select id="category_id" name="category_id" class="{{ $fieldClass }}" required>
                    <option value="">選んでください</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected(old('category_id') == $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('category_id')" class="mt-2" />
            </div>

            {{-- 日時（過去は選べないように min を付ける。本当のチェックはサーバーのバリデーションで行う） --}}
            <div>
                <x-input-label for="event_at" value="日時" />
                <x-text-input id="event_at" name="event_at" type="datetime-local" class="mt-1 block w-full"
                              :value="old('event_at')" :min="now()->format('Y-m-d\TH:i')" required />
                <x-input-error :messages="$errors->get('event_at')" class="mt-2" />
            </div>

            {{-- エリア --}}
            <div>
                <x-input-label for="prefecture_id" value="エリア" />
                <select id="prefecture_id" name="prefecture_id" class="{{ $fieldClass }}" required>
                    <option value="">選んでください</option>
                    @foreach ($prefectures as $prefecture)
                        <option value="{{ $prefecture->id }}" @selected(old('prefecture_id') == $prefecture->id)>{{ $prefecture->name }}</option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('prefecture_id')" class="mt-2" />
            </div>

            {{-- 募集人数（1〜10人。最初は 2人） --}}
            <div>
                <x-input-label for="capacity" value="募集人数" />
                <select id="capacity" name="capacity" class="{{ $fieldClass }}" required>
                    @for ($i = 1; $i <= 10; $i++)
                        <option value="{{ $i }}" @selected(old('capacity', 2) == $i)>{{ $i }}人</option>
                    @endfor
                </select>
                <x-input-error :messages="$errors->get('capacity')" class="mt-2" />
            </div>

            {{-- 説明（任意） --}}
            <div>
                <x-input-label for="description" value="説明（任意）" />
                <textarea id="description" name="description" rows="4" maxlength="1000" class="{{ $fieldClass }}"
                          placeholder="1000文字以内で入力">{{ old('description') }}</textarea>
                <x-input-error :messages="$errors->get('description')" class="mt-2" />
            </div>

            {{-- 写真（任意） --}}
            <div>
                <x-input-label for="image" value="写真（任意）" />
                <input id="image" name="image" type="file" accept="image/*"
                       class="mt-1 block w-full text-sm text-gray-700 file:mr-3 file:rounded-md file:border-0 file:bg-gray-100 file:px-3 file:py-2 file:text-sm file:text-gray-700 hover:file:bg-gray-200">
                <p class="mt-1 text-xs text-gray-500">5MB までの画像</p>
                <x-input-error :messages="$errors->get('image')" class="mt-2" />
            </div>

            {{-- 待ち合わせ場所のリスク対策（要件定義書 7-2） --}}
            <p class="text-sm font-bold text-gray-800">▲ 誰でも見られるため、待ち合わせ場所の詳細（駅名・店名）は書かないでください</p>

            <button type="submit" class="w-full rounded-md bg-gray-800 py-3 font-bold text-white hover:bg-gray-700">
                募集する
            </button>
        </form>
    </div>
</x-app-layout>
