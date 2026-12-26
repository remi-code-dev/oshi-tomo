<?php

namespace App\Http\Controllers;

use App\Enums\Gender;
use App\Enums\WantStatus;
use App\Http\Requests\StoreRecruitmentRequest;
use App\Http\Requests\UpdateRecruitmentRequest;
use App\Models\CandidateDate;
use App\Models\Category;
use App\Models\Prefecture;
use App\Models\Recruitment;
use App\Models\User;
use App\Models\Work;
use App\Notifications\NewWorkRecruitment;
use App\Support\PhotoStorage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class RecruitmentController extends Controller
{
    /**
     * 年の差の絞り込みで選べる数（Issue #20）
     * 1歳差などを選べると、出る・出ないの違いから相手の年齢が分かってしまうので、3歳差からにする
     */
    public const AGE_GAPS = [3, 5, 10];

    /**
     * 募集一覧（ログイン不要）。キーワード検索と絞り込みつき
     */
    public function index(Request $request): View
    {
        // N+1 対策：カードに表示するリレーションをまとめて読み込む
        $query = Recruitment::with(['user', 'work', 'category', 'prefecture', 'candidateDates'])
            ->withCount('wantedUsers') // 「行きたい！」の数（wanted_users_count）。1回の SQL でまとめて数える
            ->where('event_at', '>=', now()); // 日時が過ぎた募集は出さない

        // ブロックした人・された人の募集は出さない（Issue #16）
        if ($user = $request->user()) {
            $query->whereNotIn('user_id', $user->blockRelatedUserIds());
        }

        // 見られない「友達だけ」の募集は出さない（Issue #15）
        $query->visibleTo($request->user());

        // キーワード検索（タイトル・推しキャラ・作品名の部分一致）
        $keyword = $request->string('keyword')->trim()->toString();
        if ($keyword !== '') {
            $like = '%'.$keyword.'%';
            // where(function) で囲んで「過ぎていない AND (タイトル OR 推しキャラ OR 作品名)」にする
            $query->where(function ($q) use ($like) {
                $q->where('title', 'like', $like)
                    ->orWhere('oshi_character', 'like', $like)
                    ->orWhereHas('work', fn ($w) => $w->where('name', 'like', $like));
            });
        }

        // 絞り込み（Issue #20）。使った絞り込みの値を受け取り、画面に戻す
        $filters = $this->applyFilters($query, $request);

        $recruitments = $query->latest() // 新しく投稿された順
            ->paginate(10)
            ->withQueryString(); // 2ページ目以降にもキーワードと絞り込みを引き継ぐ

        return view('recruitments.index', [
            'recruitments' => $recruitments,
            'keyword' => $keyword,
            'filters' => $filters,
            'ageGaps' => self::AGE_GAPS,
            'hasWorks' => (bool) $request->user()?->works()->exists(), // 推しの作品を登録しているか（Issue #12）
            ...$this->formOptions(), // 作品・カテゴリ・エリアの選択肢
        ]);
    }

    /**
     * 絞り込みを、募集を探すクエリに足す（Issue #20）
     * おかしな値（ない ID、日付でない文字など）は、エラーにせず「指定なし」として扱う
     *
     * @param  Builder<Recruitment>  $query
     * @return array<string, mixed> 使った絞り込み（画面の初期値と、使っている数に使う）
     */
    private function applyFilters(Builder $query, Request $request): array
    {
        $user = $request->user();
        $filters = [];

        // 作品・カテゴリ・エリア
        foreach (['work' => 'work_id', 'category' => 'category_id', 'prefecture' => 'prefecture_id'] as $name => $column) {
            if ($request->integer($name) > 0) {
                $filters[$name] = $request->integer($name);
                $query->where($column, $filters[$name]);
            }
        }

        // 日付（期間）。日程が決まった募集は決まった日時で、決まる前は候補の日時が1つでも期間に入っていれば出す
        $from = $this->parseDate($request->string('from')->toString());
        $to = $this->parseDate($request->string('to')->toString());
        if ($from || $to) {
            $filters['from'] = $from?->toDateString();
            $filters['to'] = $to?->toDateString();
            $start = $from?->startOfDay() ?? now();
            $end = $to?->endOfDay();
            $inPeriod = fn ($q, string $column) => $q->where($column, '>=', $start)
                ->when($end, fn ($q) => $q->where($column, '<=', $end));

            $query->where(function ($q) use ($inPeriod) {
                $q->where(fn ($q) => $inPeriod($q->whereNotNull('date_decided_at'), 'event_at'))
                    ->orWhere(fn ($q) => $q->whereNull('date_decided_at')
                        ->whereHas('candidateDates', fn ($c) => $inPeriod($c, 'starts_at')));
            });
        }

        // 募集した人の性別。「その他」「答えない」の人の募集は、性別を選んだときは出さない
        $gender = Gender::tryFrom($request->string('gender')->toString());
        if (in_array($gender, [Gender::Female, Gender::Male], true)) {
            $filters['gender'] = $gender->value;
            $query->whereHas('user', fn ($u) => $u->where('gender', $gender->value));
        }

        // 同担OKの募集だけ
        if ($request->boolean('same_oshi')) {
            $filters['same_oshi'] = true;
            $query->where('allow_same_oshi', true);
        }

        // ここから下は、自分の年齢・性別を使うので、ログインしている人だけ
        if (! $user) {
            return $filters;
        }

        // 年の差。自分の年齢から、選んだ差の中にいる人の募集だけ
        $gap = $request->integer('age_gap');
        if (in_array($gap, self::AGE_GAPS, true)) {
            $filters['age_gap'] = $gap;
            $myAge = $user->birthday->age;
            // 「○歳以上・○歳以下」を、生年月日の範囲に直す（いちばん年上の人の誕生日 〜 いちばん年下の人の誕生日の次の日より前）
            // 生年月日は時刻つき（00:00:00）で保存されることがあるので、終わりは「次の日より前」で比べる
            $oldest = now()->subYears($myAge + $gap + 1)->addDay()->toDateString();
            $youngestNextDay = now()->subYears(max($myAge - $gap, 0))->addDay()->toDateString();
            $query->whereHas('user', fn ($u) => $u->where('birthday', '>=', $oldest)->where('birthday', '<', $youngestNextDay));
        }

        // 自分が条件（Issue #37）に合う募集だけ。Recruitment::matchesConditions() と同じ判定を SQL で書く
        if ($request->boolean('matchable')) {
            $filters['matchable'] = true;
            $this->whereMatchesConditions($query, $user);
        }

        // プロフィールに登録した、推しの作品の募集だけ（Issue #12）。登録していなければ1件も出ない
        if ($request->boolean('my_works')) {
            $filters['my_works'] = true;
            $query->whereIn('work_id', $user->works()->pluck('works.id'));
        }

        return $filters;
    }

    /**
     * その人が条件（性別・年齢）に合う募集だけにする（Issue #37・#20）
     *
     * @param  Builder<Recruitment>  $query
     */
    private function whereMatchesConditions(Builder $query, User $user): void
    {
        $age = $user->birthday->age;

        $query->where(fn ($q) => $q->whereNull('target_gender')->orWhere('target_gender', $user->gender->value))
            ->where(fn ($q) => $q->whereNull('min_age')->orWhere('min_age', '<=', $age))
            ->where(fn ($q) => $q->whereNull('max_age')->orWhere('max_age', '>=', $age));
    }

    /**
     * 「2026-12-21」の形の日付を読む。読めなければ null
     */
    private function parseDate(string $value): ?Carbon
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        // 「2026-13-45」のような、ありえない日付は読まない（そのままだと翌年の2月などに読み替えられるため）
        [$year, $month, $day] = array_map('intval', explode('-', $value));
        if (! checkdate($month, $day, $year)) {
            return null;
        }

        return Carbon::create($year, $month, $day);
    }

    /**
     * 募集の作成フォーム（ログインが必要）
     * ?copy=募集の番号 のときは、その募集をコピーして入力済みにする（Issue #60）。保存するまでは作られない
     */
    public function create(Request $request): View
    {
        return view('recruitments.create', $this->formOptions() + [
            'recruitment' => $this->copySource($request),
        ]);
    }

    /**
     * コピーする募集（Issue #60）。自分の募集だけで、他の人の募集や、ない番号のときは null（空の作成画面にする）
     * 候補の日時は、たいてい過ぎているので空にする
     * 写真は、同じファイルを2つの募集で使うと片方を消したときにもう片方も消えるので、コピーしない
     * 日程・締め切り・待ち合わせメモは、その募集だけのものなのでコピーしない
     */
    private function copySource(Request $request): ?Recruitment
    {
        $source = $request->filled('copy') ? Recruitment::find((int) $request->query('copy')) : null;

        if ($source === null || $request->user()->cannot('update', $source)) {
            return null;
        }

        $copy = $source->replicate([
            'event_at', 'date_decided_at', 'closed_at', 'image_path',
            ...Recruitment::MEETING_NOTE_FIELDS, 'meeting_note_updated_at', 'meeting_note_updated_by',
        ]);
        $copy->setRelation('candidateDates', $source->candidateDates()->getRelated()->newCollection());

        return $copy;
    }

    /**
     * 募集の保存（ログインが必要）
     */
    public function store(StoreRecruitmentRequest $request): RedirectResponse
    {
        // image は保存先のパスに変えて image_path に入れ、候補の日時は別のテーブルに保存するので、いったん外す
        $data = $request->safe()->except(['image', 'candidate_dates']);
        $dates = $this->normalizeDates($request->validated('candidate_dates'));
        $data['event_at'] = $dates->max(); // 決まるまでは、一番遅い候補（一覧から消える日時になる）

        if ($request->hasFile('image')) {
            // storage/app/public/recruitments に保存し、保存先のパスを image_path に入れる
            // 位置情報などが残らないように、描き直してから保存する（Issue #59）
            $data['image_path'] = PhotoStorage::store($request->file('image'), 'recruitments');
        }

        // 募集と候補の日時は、両方そろって保存する（片方だけ保存されないように）
        $recruitment = DB::transaction(function () use ($request, $data, $dates) {
            // ログインしている人の募集として作る（user_id はフォームから受け取らない）
            $recruitment = $request->user()->recruitments()->create($data);
            $this->saveCandidateDates($recruitment, $dates);

            return $recruitment;
        });

        $this->notifyWorkFans($recruitment);

        return redirect()->route('recruitments.show', $recruitment)
            ->with('success', '募集を投稿しました！');
    }

    /**
     * その作品に 🔔 を付けている人に、新しい募集が来たことを知らせる（Issue #57）
     * 知らせない人：募集した本人・ブロックでつながらない人・「友達だけ」の募集を見られない人・条件（性別・年齢）に合わない人
     * その作品のまだ見ていない通知がある人にも送らない（通知が何件もたまらないように）
     */
    private function notifyWorkFans(Recruitment $recruitment): void
    {
        $owner = $recruitment->user;

        $receivers = $recruitment->work->users()
            ->wherePivot('notify', true)
            ->whereKeyNot($owner->id)
            ->whereNotIn('users.id', $owner->blockRelatedUserIds())
            ->when($recruitment->friends_only, fn ($q) => $q->whereIn('users.id', $owner->friendIds()))
            ->whereDoesntHave('unreadNotifications', function ($q) use ($recruitment) {
                $q->where('type', NewWorkRecruitment::class)
                    ->where('data->work_id', $recruitment->work_id);
            })
            ->get()
            ->filter(fn (User $user) => $recruitment->matchesConditions($user));

        Notification::send($receivers, new NewWorkRecruitment($recruitment->work));
    }

    /**
     * 募集の詳細（ログイン不要）
     */
    public function show(Request $request, Recruitment $recruitment): View
    {
        // ブロックした人・された人の募集は見られない。ブロックされたと分からないように、403 ではなく 404 にする（Issue #16）
        abort_if((bool) $request->user()?->hasBlockWith($recruitment->user), 404);
        // 見られない「友達だけ」の募集も、あることが分からないように 404 にする（Issue #15）
        abort_unless($recruitment->isVisibleTo($request->user()), 404);

        $recruitment->load(['user', 'work', 'category', 'prefecture', 'candidateDates'])
            ->loadCount('wantedUsers'); // 「行きたい！」の数（wanted_users_count）

        // 今見ている人の「行きたい！」への返事（押していない・ログインしていないなら null）
        $myWant = $request->user()?->wantedRecruitments()->find($recruitment->id);
        $myStatus = $myWant ? WantStatus::from($myWant->pivot->getAttribute('status')) : null;

        // 「行きたい！」を押した人の一覧は、募集した本人にだけ渡す（Issue #11）。押した順
        $wantedUsers = $request->user()?->can('selectMember', $recruitment)
            ? $recruitment->wantedUsers()->orderByPivot('created_at')->get()
            : collect();

        // 候補の日時への 〇×（Issue #33）。[ユーザーの ID => [候補の ID => true（〇）/ false（×）]]
        // 募集した本人には全員分、「行きたい！」を押した人には自分の分だけ渡す
        $answers = DB::table('candidate_date_user')
            ->whereIn('candidate_date_id', $recruitment->candidateDates->modelKeys())
            ->when(! $request->user()?->can('selectMember', $recruitment), fn ($query) => $query->where('user_id', $request->user()?->id))
            ->get()
            ->groupBy('user_id')
            ->map(fn ($rows) => $rows->mapWithKeys(fn ($row) => [$row->candidate_date_id => (bool) $row->is_available]));
        $myAnswers = $answers->get($request->user()?->id, collect());

        // 「メッセージを開く」ボタンを出すか（Issue #35）
        // 承認された人と、承認した人が1人以上いる募集した本人だけ（誰もいない部屋は開いても意味がないため）
        $canOpenMessages = $myStatus === WantStatus::Approved
            || ($request->user()?->can('selectMember', $recruitment)
                && $recruitment->wantedUsers()->wherePivot('status', WantStatus::Approved->value)->exists());

        // ブロックした人も参加するときの注意を出すか（Issue #16）。承認されたあとだけ
        // 承認される前に出すと、ブロックした相手がどこへ行くか分かってしまうため
        $hasBlockedMember = $myStatus === WantStatus::Approved && $recruitment->hasMemberBlockedBy($request->user());

        // 「行きたいかも」で保存しているか（Issue #38）
        $bookmarked = (bool) $request->user()?->bookmarkedRecruitments()->whereKey($recruitment->id)->exists();

        return view('recruitments.show', compact('recruitment', 'myStatus', 'wantedUsers', 'answers', 'myAnswers', 'canOpenMessages', 'hasBlockedMember', 'bookmarked'));
    }

    /**
     * 募集の編集フォーム（自分の募集だけ）
     */
    public function edit(Recruitment $recruitment): View
    {
        $this->authorize('update', $recruitment); // 他の人の募集なら 403

        return view('recruitments.edit', ['recruitment' => $recruitment] + $this->formOptions());
    }

    /**
     * 募集の更新（自分の募集だけ）
     */
    public function update(UpdateRecruitmentRequest $request, Recruitment $recruitment): RedirectResponse
    {
        $this->authorize('update', $recruitment);

        $data = $request->safe()->except(['image', 'candidate_dates']);

        // 日程が決まったあとは、候補の日時と event_at を変えない（Issue #33）
        $dates = null;
        if ($recruitment->date_decided_at === null) {
            $dates = $this->normalizeDates($request->validated('candidate_dates'));
            $data['event_at'] = $dates->max();
        }

        if ($request->hasFile('image')) {
            // 古い写真を削除してから、新しい写真を保存する
            if ($recruitment->image_path) {
                Storage::disk('public')->delete($recruitment->image_path);
            }
            $data['image_path'] = PhotoStorage::store($request->file('image'), 'recruitments'); // 位置情報などを消して保存（Issue #59）
        }

        DB::transaction(function () use ($recruitment, $data, $dates) {
            $recruitment->update($data);
            if ($dates !== null) {
                $this->saveCandidateDates($recruitment, $dates);
            }
        });

        return redirect()->route('recruitments.show', $recruitment)
            ->with('success', '募集を更新しました！');
    }

    /**
     * 募集の削除（自分の募集だけ）
     */
    public function destroy(Recruitment $recruitment): RedirectResponse
    {
        $this->authorize('delete', $recruitment);

        // だれも使わない画像が残らないように、写真のファイルも消す
        if ($recruitment->image_path) {
            Storage::disk('public')->delete($recruitment->image_path);
        }

        // 通知には外部キーがなく自動で消えないため、この募集の通知も消す（押すと 404 になるのを防ぐ）
        DatabaseNotification::where('data->recruitment_id', $recruitment->id)->delete();

        $recruitment->delete();

        return redirect()->route('recruitments.index')
            ->with('success', '募集を削除しました');
    }

    /**
     * 作成・編集フォームの選択肢（create と edit で共通）
     *
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        return [
            // 作品は「その他」を最後に並べる（「その他」でないもの＝0 が先、「その他」＝1 が後）
            'works' => Work::forSelect(),
            'categories' => Category::orderBy('id')->get(),
            'prefectures' => Prefecture::orderBy('id')->get(),
        ];
    }

    /**
     * フォームの候補の日時（「2026-12-20T10:00」）を、DB と同じ形（「2026-12-20 10:00:00」）にそろえる
     *
     * @param  array<int, string>  $dates
     * @return Collection<int, string>
     */
    private function normalizeDates(array $dates): Collection
    {
        /** @var Collection<int, string> $normalized */
        $normalized = collect($dates)
            ->map(fn (string $date) => Carbon::parse($date)->format('Y-m-d H:i:00'))
            ->unique()
            ->values();

        return $normalized;
    }

    /**
     * 候補の日時を保存する（Issue #33）
     * 残した候補はそのまま（〇×も残る）。消した候補は削除し、その〇×も一緒に消える（cascadeOnDelete）
     *
     * フォームは「分」までなので、くらべるときも「分」までにそろえる
     *
     * @param  Collection<int, string>  $dates
     */
    private function saveCandidateDates(Recruitment $recruitment, Collection $dates): void
    {
        $existing = CandidateDate::where('recruitment_id', $recruitment->id)->get()
            ->keyBy(fn (CandidateDate $date) => $date->starts_at->format('Y-m-d H:i:00'));

        // フォームから消された候補を削除する
        $removedIds = $existing->reject(fn (CandidateDate $date, string $key) => $dates->contains($key))->modelKeys();
        CandidateDate::whereKey($removedIds)->delete();

        // 新しく足された候補を保存する
        foreach ($dates->diff($existing->keys()) as $date) {
            $recruitment->candidateDates()->create(['starts_at' => $date]);
        }
    }
}
