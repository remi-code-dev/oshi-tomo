{{-- 利用規約・プライバシーポリシーの1項目 --}}
@props(['title'])

<section class="mt-5">
    <h2 class="text-sm font-bold text-gray-900">{{ $title }}</h2>
    <div class="mt-1 space-y-2 text-sm leading-relaxed text-gray-700">{{ $slot }}</div>
</section>
