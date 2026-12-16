{{--
    募集の作成・編集で共通の入力欄（create.blade.php と edit.blade.php から @include する）
    編集のときは $recruitment があるので、今の値を old() の第2引数に入れて初期値にする
--}}
@php
    $recruitment = $recruitment ?? null;

    // 選択肢の見た目を、Breeze の入力欄（x-text-input）とそろえる
    $fieldClass = 'mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500';

    // 同担：作成のときは「同担OK」、編集のときは今の値を最初に選んだ状態にする
    $allowSameOshi = old('allow_same_oshi', $recruitment ? ($recruitment->allow_same_oshi ? '1' : '0') : '1');
@endphp

{{-- タイトル --}}
<div>
    <x-input-label for="title" value="タイトル" />
    <x-text-input id="title" name="title" type="text" class="mt-1 block w-full" :value="old('title', $recruitment?->title)"
                  placeholder="例：コラボカフェ一緒に行こう" maxlength="50" required />
    <x-input-error :messages="$errors->get('title')" class="mt-2" />
</div>

{{-- 作品（「その他」はコントローラーで最後に並べている） --}}
<div>
    <x-input-label for="work_id" value="作品" />
    <select id="work_id" name="work_id" class="{{ $fieldClass }}" required>
        <option value="">選んでください</option>
        @foreach ($works as $work)
            <option value="{{ $work->id }}" @selected(old('work_id', $recruitment?->work_id) == $work->id)>{{ $work->name }}</option>
        @endforeach
    </select>
    <p class="mt-1 text-xs text-gray-500">一覧にない作品は「その他」を選び、推しキャラの欄に作品名も書いてください</p>
    <x-input-error :messages="$errors->get('work_id')" class="mt-2" />
</div>

{{-- 推しキャラ（任意） --}}
<div>
    <x-input-label for="oshi_character" value="推しキャラ（任意）" />
    <x-text-input id="oshi_character" name="oshi_character" type="text" class="mt-1 block w-full"
                  :value="old('oshi_character', $recruitment?->oshi_character)" placeholder="例：五条悟" maxlength="50" />
    <x-input-error :messages="$errors->get('oshi_character')" class="mt-2" />
</div>

{{-- 同担 --}}
<div>
    <x-input-label value="同担" />
    <div class="mt-2 flex gap-6 text-sm text-gray-700">
        <label class="flex items-center gap-2">
            <input type="radio" name="allow_same_oshi" value="1" class="text-indigo-600 focus:ring-indigo-500"
                   @checked($allowSameOshi === '1')>
            同担OK
        </label>
        <label class="flex items-center gap-2">
            <input type="radio" name="allow_same_oshi" value="0" class="text-indigo-600 focus:ring-indigo-500"
                   @checked($allowSameOshi === '0')>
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
            <option value="{{ $category->id }}" @selected(old('category_id', $recruitment?->category_id) == $category->id)>{{ $category->name }}</option>
        @endforeach
    </select>
    <x-input-error :messages="$errors->get('category_id')" class="mt-2" />
</div>

{{-- 日時（過去は選べないように min を付ける。本当のチェックはサーバーのバリデーションで行う） --}}
{{-- datetime-local の欄には「2026-12-09T10:15」の形で値を入れる --}}
<div>
    <x-input-label for="event_at" value="日時" />
    <x-text-input id="event_at" name="event_at" type="datetime-local" class="mt-1 block w-full"
                  :value="old('event_at', $recruitment?->event_at?->format('Y-m-d\TH:i'))"
                  :min="now()->format('Y-m-d\TH:i')" required />
    <x-input-error :messages="$errors->get('event_at')" class="mt-2" />
</div>

{{-- エリア --}}
<div>
    <x-input-label for="prefecture_id" value="エリア" />
    <select id="prefecture_id" name="prefecture_id" class="{{ $fieldClass }}" required>
        <option value="">選んでください</option>
        @foreach ($prefectures as $prefecture)
            <option value="{{ $prefecture->id }}" @selected(old('prefecture_id', $recruitment?->prefecture_id) == $prefecture->id)>{{ $prefecture->name }}</option>
        @endforeach
    </select>
    <x-input-error :messages="$errors->get('prefecture_id')" class="mt-2" />
</div>

{{-- 募集人数（1〜10人。作成のときは 2人） --}}
<div>
    <x-input-label for="capacity" value="募集人数" />
    <select id="capacity" name="capacity" class="{{ $fieldClass }}" required>
        @for ($i = 1; $i <= 10; $i++)
            <option value="{{ $i }}" @selected(old('capacity', $recruitment?->capacity ?? 2) == $i)>{{ $i }}人</option>
        @endfor
    </select>
    <p class="mt-1 text-xs text-gray-500">自分のほかに、一緒に行きたい人の数です</p>
    <x-input-error :messages="$errors->get('capacity')" class="mt-2" />
</div>

{{-- 説明（任意） --}}
<div>
    <x-input-label for="description" value="説明（任意）" />
    <textarea id="description" name="description" rows="4" maxlength="1000" class="{{ $fieldClass }}"
              placeholder="1000文字以内で入力">{{ old('description', $recruitment?->description) }}</textarea>
    <x-input-error :messages="$errors->get('description')" class="mt-2" />
</div>

{{-- 写真（任意） --}}
<div>
    <x-input-label for="image" value="写真（任意）" />
    @if ($recruitment?->image_path)
        {{-- 編集のときは今の写真を表示する --}}
        <img src="{{ Storage::url($recruitment->image_path) }}" alt="" class="mt-1 h-24 w-24 rounded object-cover">
        <p class="mt-1 text-xs text-gray-500">新しい写真を選ぶと差し替わります</p>
    @endif
    <input id="image" name="image" type="file" accept="image/*"
           class="mt-1 block w-full text-sm text-gray-700 file:mr-3 file:rounded-md file:border-0 file:bg-gray-100 file:px-3 file:py-2 file:text-sm file:text-gray-700 hover:file:bg-gray-200">
    <p class="mt-1 text-xs text-gray-500">5MB までの画像</p>
    <x-input-error :messages="$errors->get('image')" class="mt-2" />
</div>

{{-- 待ち合わせ場所のリスク対策（要件定義書 7-2） --}}
<p class="text-sm font-bold text-gray-800">▲ 誰でも見られるため、待ち合わせ場所の詳細（駅名・店名）は書かないでください</p>
