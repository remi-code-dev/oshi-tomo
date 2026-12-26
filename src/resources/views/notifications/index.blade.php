{{-- 通知の一覧（Issue #32）。開くと全部「見た」になる --}}
<x-app-layout>
    <div class="px-4 py-4">
        <h1 class="text-xl font-bold text-gray-900">通知</h1>

        <ul class="mt-3 divide-y divide-gray-200 overflow-hidden rounded-md border border-gray-200 bg-white">
            @forelse ($notifications as $notification)
                {{-- まだ見ていなかった通知は、背景をうすいピンクにする --}}
                <li class="{{ $notification->read_at ? '' : 'bg-pink-50' }}">
                    {{-- メッセージ・待ち合わせメモの通知はメッセージの部屋へ、フォローの通知はその人のプロフィールへ、推しの作品の通知はその作品の募集一覧へ、それ以外は募集の詳細へ --}}
                    @php($isMessage = $notification->type === \App\Notifications\NewMessage::class)
                    @php($isMeetingNote = $notification->type === \App\Notifications\MeetingNoteUpdated::class)
                    @php($isFollow = $notification->type === \App\Notifications\UserFollowed::class)
                    @php($isWork = $notification->type === \App\Notifications\NewWorkRecruitment::class)
                    <a href="{{ match (true) {
                        $isFollow => route('users.show', $notification->data['user_id']),
                        $isWork => route('recruitments.index', ['work' => $notification->data['work_id']]),
                        $isMessage, $isMeetingNote => route('recruitments.messages.show', $notification->data['recruitment_id']),
                        default => route('recruitments.show', $notification->data['recruitment_id']),
                    } }}"
                       class="block px-4 py-3 hover:bg-gray-50">
                        <p class="text-sm text-gray-800">
                            @if ($isFollow)
                                👤 {{ $notification->data['user_name'] }}さんにフォローされました
                            @elseif ($isWork)
                                🔔「{{ $notification->data['work_name'] }}」に新しい募集があります
                            @elseif ($isMeetingNote)
                                📌 {{ $notification->data['user_name'] }}さんが「{{ $notification->data['recruitment_title'] }}」の待ち合わせメモを更新しました
                            @elseif ($isMessage)
                                💬「{{ $notification->data['recruitment_title'] }}」に新しいメッセージがあります
                            @elseif ($notification->type === \App\Notifications\RecruitmentWanted::class)
                                {{ $notification->data['user_name'] }}さんが「{{ $notification->data['recruitment_title'] }}」に「行きたい！」を押しました
                            @elseif ($notification->type === \App\Notifications\MemberLeft::class)
                                {{ $notification->data['user_name'] }}さんが「{{ $notification->data['recruitment_title'] }}」への参加をやめました（参加する人：{{ $notification->data['approved_count'] }}／{{ $notification->data['capacity'] }}人）
                            @elseif ($notification->type === \App\Notifications\RecruitmentReopened::class)
                                「{{ $notification->data['recruitment_title'] }}」の募集がもう一度始まりました
                            @elseif ($notification->type === \App\Notifications\RecruitmentClosed::class)
                                「{{ $notification->data['recruitment_title'] }}」の募集は締め切られました
                            @elseif ($notification->type === \App\Notifications\DateDecided::class)
                                📅「{{ $notification->data['recruitment_title'] }}」の日程が {{ \Illuminate\Support\Carbon::parse($notification->data['starts_at'])->isoFormat('M/D(ddd) HH:mm') }} に決まりました
                            @elseif ($notification->data['status'] === \App\Enums\WantStatus::Approved->value)
                                🎉「{{ $notification->data['recruitment_title'] }}」で、一緒に行く人に選ばれました！
                            @else
                                「{{ $notification->data['recruitment_title'] }}」は、今回はご縁がありませんでした
                            @endif
                        </p>
                        <p class="mt-1 text-xs text-gray-400">{{ $notification->created_at->isoFormat('M/D(ddd) HH:mm') }}</p>
                    </a>
                </li>
            @empty
                <li class="py-8 text-center text-sm text-gray-500">まだ通知はありません。</li>
            @endforelse
        </ul>

        <div class="pt-4">
            {{ $notifications->links() }}
        </div>
    </div>
</x-app-layout>
