{{-- ブロックした人も、同じ募集に参加するときの注意（Issue #16）。ブロックした本人にだけ出す --}}
<div {{ $attributes->merge(['class' => 'rounded-md border border-yellow-300 bg-yellow-50 px-4 py-3 text-sm text-yellow-800']) }} role="alert">
    ⚠️ ブロックした人が参加しています。当日会う可能性があります。
</div>
