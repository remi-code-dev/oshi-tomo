{{-- 全画面共通のヘッダー（Figma：ログインしていないときは「ログイン」、しているときは「マイページ」） --}}
<nav class="bg-white border-b border-gray-100">
    <div class="max-w-md mx-auto px-4 h-14 flex items-center justify-between">
        {{-- ロゴ：/ は募集一覧へリダイレクトする（#4 で作る） --}}
        <a href="{{ url('/') }}" class="text-xl font-bold text-pink-500">oshi-tomo</a>

        <div class="flex items-center gap-4 text-sm">
            @auth
                {{-- メッセージの一覧（#35）。新しいメッセージは 🔔 の通知で知らせる --}}
                <a href="{{ route('messages.index') }}" class="text-lg hover:opacity-70" aria-label="メッセージ">💬</a>

                {{-- 通知（#32）。通知がなくてもいつも出し、まだ見ていない通知があるときだけ数を出す --}}
                @php($unreadCount = auth()->user()->unreadNotifications()->count())
                <a href="{{ route('notifications.index') }}" class="relative text-lg hover:opacity-70"
                   aria-label="通知{{ $unreadCount > 0 ? '（まだ見ていない通知 '.$unreadCount.'件）' : '' }}">
                    🔔
                    @if ($unreadCount > 0)
                        <span class="absolute -right-2 -top-1 min-w-[1.1rem] rounded-full bg-red-500 px-1 text-center text-[0.65rem] font-bold leading-[1.1rem] text-white">{{ $unreadCount > 99 ? '99+' : $unreadCount }}</span>
                    @endif
                </a>

                {{-- 自分のプロフィール（#10）。編集は、プロフィールの「プロフィールを編集」ボタンから --}}
                <a href="{{ route('users.show', auth()->user()) }}" class="font-medium text-gray-700 hover:text-pink-500">マイページ</a>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="text-gray-500 hover:text-gray-700">ログアウト</button>
                </form>
            @endauth

            @guest
                <a href="{{ route('login') }}" class="font-medium text-gray-700 hover:text-pink-500">ログイン</a>
            @endguest
        </div>
    </div>
</nav>
