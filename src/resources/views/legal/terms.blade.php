{{-- 利用規約（Issue #16）。ログインしていなくても見られる --}}
<x-app-layout>
    <div class="bg-white px-4 pb-8 pt-5">
        <h1 class="text-xl font-bold text-gray-900">利用規約</h1>

        <x-legal-section title="1. このアプリについて">
            <p>oshi-tomo は、推し活に一緒に行く人を探すためのアプリです。個人が学習のために作り、運営しています。</p>
        </x-legal-section>

        <x-legal-section title="2. 使える人">
            <p>18歳以上の方だけが登録できます。生年月日は正しく入力してください。</p>
        </x-legal-section>

        <x-legal-section title="3. してはいけないこと">
            <ul class="list-disc space-y-1 pl-5">
                <li>うその情報での登録、なりすまし</li>
                <li>嫌がらせ、暴言、しつこい連絡</li>
                <li>勧誘、宣伝、出会いだけを目的とした利用</li>
                <li>自分に権利のない画像（公式のイラストなど）の投稿</li>
                <li>うその通報</li>
            </ul>
        </x-legal-section>

        <x-legal-section title="4. 会うとき">
            <p>人の多い場所で会い、家族や友達に予定を伝えてください。危ないと感じたら、参加をやめる・ブロックする・通報することができます。</p>
        </x-legal-section>

        <x-legal-section title="5. 利用者どうしのトラブル">
            <p>運営者は利用者の本人確認をしていません。会うかどうかは、ご自身で判断してください。</p>
        </x-legal-section>

        <x-legal-section title="6. 利用の停止">
            <p>規約に反したときは、投稿の削除や、アカウントの停止をすることがあります。</p>
            <p>通報の記録は、くり返しの迷惑行為を防ぐため、退会したあとも残します。くわしくは<a href="{{ route('privacy') }}" class="underline">プライバシーポリシー</a>をご覧ください。</p>
        </x-legal-section>

        <x-legal-section title="7. 変更と終了">
            <p>内容を変えたり、アプリを終了したりすることがあります。</p>
        </x-legal-section>

        <p class="mt-6 text-xs text-gray-500">2026年12月20日 作成</p>
    </div>
</x-app-layout>
