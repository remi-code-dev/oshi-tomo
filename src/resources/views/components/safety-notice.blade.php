{{-- 会う前の注意（Issue #36）。日程が決まってから、その日時が過ぎるまで出す。出す相手（募集した人・承認された人）は、呼び出す側で絞る --}}
@props(['recruitment'])

@if ($recruitment->isDateFixedAndUpcoming())
    <section {{ $attributes->merge(['class' => 'rounded-md border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-900']) }}>
        <h2 class="font-bold">会う前に</h2>
        <ul class="mt-1 list-disc space-y-1 pl-5">
            <li>人の多い、公共の場所で会いましょう</li>
            <li>家族や友達に、行く場所と時間を伝えましょう</li>
            {{-- 「参加をやめる」ボタンがある、承認された人にだけ出す --}}
            @can('leave', $recruitment)
                <li>不安なときは、参加をやめても大丈夫です</li>
            @endcan
            <li>困ったときは、相手のプロフィールから通報・ブロックできます</li>
        </ul>
    </section>
@endif
