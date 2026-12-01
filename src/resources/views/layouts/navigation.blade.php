{{-- 全画面共通のヘッダー（Figma：ログインしていないときは「ログイン」、しているときは「マイページ」） --}}
<nav class="bg-white border-b border-gray-100">
    <div class="max-w-md mx-auto px-4 h-14 flex items-center justify-between">
        {{-- ロゴ：/ は募集一覧へリダイレクトする（#4 で作る） --}}
        <a href="{{ url('/') }}" class="text-xl font-bold text-pink-500">oshi-tomo</a>

        <div class="flex items-center gap-4 text-sm">
            @auth
                {{-- プロフィール画面（#10）ができるまでは、Breeze のプロフィール編集へ --}}
                <a href="{{ route('profile.edit') }}" class="font-medium text-gray-700 hover:text-pink-500">マイページ</a>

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
