{{-- 全画面の一番下に出す、利用規約とプライバシーポリシーへのリンク --}}
<footer {{ $attributes->merge(['class' => 'flex justify-center gap-4 py-6 text-xs text-gray-500']) }}>
    <a href="{{ route('terms') }}" class="hover:underline">利用規約</a>
    <a href="{{ route('privacy') }}" class="hover:underline">プライバシーポリシー</a>
</footer>
