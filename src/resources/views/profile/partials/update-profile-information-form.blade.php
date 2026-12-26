<section>
    <header>
        <h2 class="text-lg font-medium text-gray-900">
            {{ __('Profile Information') }}
        </h2>

        <p class="mt-1 text-sm text-gray-600">
            {{ __("Update your account's profile information and email address.") }}
        </p>
    </header>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" class="mt-6 space-y-6">
        @csrf
        @method('patch')

        <div>
            <x-input-label for="name" :value="__('Name')" />
            <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name', $user->name)" required autofocus autocomplete="name" />
            <x-input-error class="mt-2" :messages="$errors->get('name')" />
        </div>

        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email', $user->email)" required autocomplete="username" />
            <x-input-error class="mt-2" :messages="$errors->get('email')" />

            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <div>
                    <p class="text-sm mt-2 text-gray-800">
                        {{ __('Your email address is unverified.') }}

                        <button form="send-verification" class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                            {{ __('Click here to re-send the verification email.') }}
                        </button>
                    </p>

                    @if (session('status') === 'verification-link-sent')
                        <p class="mt-2 font-medium text-sm text-green-600">
                            {{ __('A new verification link has been sent to your email address.') }}
                        </p>
                    @endif
                </div>
            @endif
        </div>

        {{-- ここからプロフィール（Issue #10） --}}

        {{--
            推しの作品（Issue #12）。押して選ぶボタンを並べる。5つまで
            5つ選んだら、ほかのボタンは押せなくする（サーバーでも5つまでに制限している）
            選んだ作品の下に、新しい募集を知らせるか（🔔）を作品ごとに出す（Issue #57）
        --}}
        @php($selectedWorks = array_map('intval', old('works', $user->works->modelKeys())))
        @php($notifyWorks = array_map('intval', old('notify_works', $user->works->filter(fn ($work) => $work->pivot->notify)->modelKeys())))
        <div x-data="{ selected: @js($selectedWorks), max: {{ \App\Http\Requests\ProfileUpdateRequest::MAX_WORKS }} }">
            <x-input-label value="推しの作品（任意・5つまで）" />
            <div class="mt-2 flex flex-wrap gap-2">
                @foreach ($works as $work)
                    <label class="cursor-pointer">
                        <input type="checkbox" name="works[]" value="{{ $work->id }}" class="peer sr-only"
                               @checked(in_array($work->id, $selectedWorks, true))
                               x-model.number="selected"
                               :disabled="! $el.checked && selected.length >= max">
                        <span class="inline-block rounded-full border border-gray-300 px-3 py-1 text-sm text-gray-700
                                     peer-checked:border-pink-500 peer-checked:bg-pink-500 peer-checked:text-white
                                     peer-disabled:cursor-not-allowed peer-disabled:opacity-40
                                     peer-focus-visible:ring-2 peer-focus-visible:ring-indigo-500">{{ $work->name }}</span>
                    </label>
                @endforeach
            </div>
            <p class="mt-1 text-xs text-gray-500"><span x-text="selected.length">{{ count($selectedWorks) }}</span>／5 選択中。載っていない作品は「その他」を選んでください。</p>
            <x-input-error class="mt-2" :messages="$errors->get('works')" />

            {{-- 選んでいない作品の 🔔 は、隠して送らない（disabled の入力は送られない）。Alpine が動く前も隠れるように、最初から display: none にしておく --}}
            <div class="mt-3" x-show="selected.length > 0" @style(['display: none' => $selectedWorks === []])>
                <p class="text-sm text-gray-700">🔔 新しい募集を知らせる作品</p>
                <div class="mt-1 space-y-1">
                    @foreach ($works as $work)
                        <label class="flex items-center gap-2 text-sm text-gray-700"
                               x-show="selected.includes({{ $work->id }})"
                               @style(['display: none' => ! in_array($work->id, $selectedWorks, true)])>
                            <input type="checkbox" name="notify_works[]" value="{{ $work->id }}"
                                   class="rounded border-gray-300 text-pink-500 focus:ring-pink-500"
                                   @checked(in_array($work->id, $notifyWorks, true))
                                   :disabled="! selected.includes({{ $work->id }})">
                            {{ $work->name }}
                        </label>
                    @endforeach
                </div>
                <p class="mt-1 text-xs text-gray-500">チェックした作品に新しい募集が来たら、通知でお知らせします。</p>
            </div>
        </div>

        <div>
            <x-input-label for="oshi_character" value="推しキャラ（任意）" />
            <x-text-input id="oshi_character" name="oshi_character" type="text" class="mt-1 block w-full"
                          :value="old('oshi_character', $user->oshi_character)" maxlength="50" />
            <x-input-error class="mt-2" :messages="$errors->get('oshi_character')" />
        </div>

        <div>
            <x-input-label for="bio" value="自己紹介（任意）" />
            <textarea id="bio" name="bio" rows="5" maxlength="1000"
                      placeholder="好きな作品や、よく行く推し活（コラボカフェ・ライブなど）を書いてみましょう"
                      class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('bio', $user->bio) }}</textarea>
            <x-input-error class="mt-2" :messages="$errors->get('bio')" />
        </div>

        <div>
            <x-input-label value="性別" />
            @php($currentGender = old('gender', $user->gender->value))
            <div class="mt-2 flex flex-wrap gap-x-5 gap-y-2">
                @foreach (\App\Enums\Gender::cases() as $gender)
                    <label class="inline-flex items-center gap-1.5 text-sm text-gray-700">
                        <input type="radio" name="gender" value="{{ $gender->value }}"
                               class="text-indigo-600 focus:ring-indigo-500" @checked($currentGender === $gender->value)>
                        {{ $gender->label() }}
                    </label>
                @endforeach
            </div>
            <p class="mt-1 text-xs text-gray-500">「答えない」を選ぶと、プロフィールに表示されません。</p>
            <x-input-error class="mt-2" :messages="$errors->get('gender')" />
        </div>

        <div>
            <x-input-label for="x_username" value="X のユーザー名（任意）" />
            <div class="mt-1 flex items-center rounded-md border border-gray-300 shadow-sm focus-within:border-indigo-500 focus-within:ring-1 focus-within:ring-indigo-500">
                <span class="pl-3 text-gray-500">@</span>
                <input id="x_username" name="x_username" type="text" maxlength="16"
                       value="{{ old('x_username', $user->x_username) }}"
                       class="block w-full border-0 bg-transparent focus:ring-0">
            </div>
            <p class="mt-1 text-xs text-gray-500">一緒に行く人に選んだ人にだけ表示されます。</p>
            <x-input-error class="mt-2" :messages="$errors->get('x_username')" />
        </div>

        <div class="flex items-center gap-4">
            <x-primary-button>{{ __('Save') }}</x-primary-button>

            @if (session('status') === 'profile-updated')
                <p
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    x-init="setTimeout(() => show = false, 2000)"
                    class="text-sm text-gray-600"
                >{{ __('Saved.') }}</p>
            @endif
        </div>
    </form>
</section>
