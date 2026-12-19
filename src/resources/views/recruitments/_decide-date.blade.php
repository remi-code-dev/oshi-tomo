{{--
    日程を決める（Issue #33）。募集した本人にだけ、まだ決まっていないときに表示する
    決められるのは、承認した人が1人以上いて、その全員が 〇 を付けた候補だけ（本当のチェックはサーバーで行う）
--}}
@php($approvedIds = $wantedUsers->where('pivot.status', 'approved')->pluck('id'))

<section class="mt-6">
    <h2 class="text-sm font-bold text-gray-700">日程を決める（承認した人：{{ $approvedIds->count() }}人）</h2>
    <x-input-error :messages="$errors->get('candidate_date_id')" class="mt-2" />

    @if ($approvedIds->isEmpty())
        <p class="mt-2 text-sm text-gray-500">一緒に行く人を承認すると、日程を決められます。</p>
    @else
        <ul class="mt-2 divide-y divide-gray-200 border-y border-gray-200">
            @foreach ($recruitment->candidateDates as $candidateDate)
                @php($okCount = $approvedIds->filter(fn ($id) => ($answers[$id][$candidateDate->id] ?? null) === true)->count())
                @php($canDecide = $okCount === $approvedIds->count() && $candidateDate->starts_at->isFuture())
                <li class="flex items-center gap-2 py-3">
                    <div class="min-w-0 flex-1">
                        <p class="text-sm text-gray-800">{{ $candidateDate->starts_at->isoFormat('M/D(ddd) HH:mm') }}</p>
                        <p class="text-xs text-gray-500">承認した人の〇 {{ $okCount }}/{{ $approvedIds->count() }}人</p>
                    </div>
                    @if ($canDecide)
                        <form method="POST" action="{{ route('recruitments.date.decide', $recruitment) }}"
                              onsubmit="return confirm('{{ $candidateDate->starts_at->isoFormat('M/D(ddd) HH:mm') }} に決めますか？あとから変えられません。')">
                            @csrf
                            <input type="hidden" name="candidate_date_id" value="{{ $candidateDate->id }}">
                            <button type="submit" class="rounded-md bg-pink-500 px-3 py-1.5 text-sm font-bold text-white hover:bg-pink-600">この日に決める</button>
                        </form>
                    @endif
                </li>
            @endforeach
        </ul>
        <p class="mt-1 text-xs text-gray-500">承認した人全員が〇の日だけ決められます</p>
    @endif
</section>
