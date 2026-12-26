# ルーティング設計

oshi-tomo の画面・操作と、URL・HTTP メソッドの一覧です。Week 22 で書く `routes/web.php` とコントローラーの設計図になります。

## 方針

- Blade の Web アプリとして作る（`routes/web.php`）。ログイン・会員登録は Breeze のルートを使う
- **見るだけならログイン不要**。募集・投稿の作成、「行きたい！」、フォローなどの操作はログインが必要
- 募集と投稿は、それぞれ `Route::resource()` の形（RESTful）で作る
- トップのタブは、募集一覧（`/recruitments`）と投稿一覧（`/posts`）へのリンクで切り替える
- `/` にアクセスしたら、募集一覧（`/recruitments`）へリダイレクトする
- ログイン後の移動先は、Breeze の `/dashboard` ではなく募集一覧にする（`/dashboard` は使わない）

## ルート一覧

### トップ

| 画面・操作 | メソッド | URL | ルート名 | コントローラー@アクション | ログイン | 権限（Policy） | 優先度 |
|-----------|---------|-----|---------|--------------------------|---------|---------------|--------|
| トップ | GET | / | - | （`/recruitments` へリダイレクト） | 不要 | - | Must |

### 募集（F-03〜F-08）

| 画面・操作 | メソッド | URL | ルート名 | コントローラー@アクション | ログイン | 権限（Policy） | 優先度 |
|-----------|---------|-----|---------|--------------------------|---------|---------------|--------|
| 募集一覧（検索・絞り込み） | GET | /recruitments?keyword=...&work=...&category=...&prefecture=...&from=...&to=...&gender=...&age_gap=...&same_oshi=1&matchable=1&my_works=1 | recruitments.index | RecruitmentController@index | 不要 | - | Must |
| 募集の作成フォーム。?copy=募集の番号 で、自分の募集をコピーして入力済みにする（F-29） | GET | /recruitments/create?copy=... | recruitments.create | RecruitmentController@create | 必要 | （コピーできるのは自分の募集だけ。他の人の募集は空のフォームになる） | Must |
| 募集の保存 | POST | /recruitments | recruitments.store | RecruitmentController@store | 必要 | - | Must |
| 募集の詳細 | GET | /recruitments/{recruitment} | recruitments.show | RecruitmentController@show | 不要 | ブロック関係の人・見られない「友達だけ」の募集は 404 | Must |
| 募集の編集フォーム | GET | /recruitments/{recruitment}/edit | recruitments.edit | RecruitmentController@edit | 必要 | 自分の募集だけ | Must |
| 募集の更新 | PUT | /recruitments/{recruitment} | recruitments.update | RecruitmentController@update | 必要 | 自分の募集だけ | Must |
| 募集の削除 | DELETE | /recruitments/{recruitment} | recruitments.destroy | RecruitmentController@destroy | 必要 | 自分の募集だけ | Must |
| 「行きたい！」を押す・取り消す（Ajax） | POST | /recruitments/{recruitment}/want | recruitments.want | WantController@toggle | 必要 | 自分の募集以外で、締め切っていない。募集の条件に合う（すでに押した人は取り消せる） | Must |
| 一緒に行く人を選ぶ（承認・見送り・返事待ちに戻す） | PATCH | /recruitments/{recruitment}/wants/{user} | recruitments.wants.update | WantController@update | 必要 | 自分の募集で、締め切っていない | Must |
| 候補の日時に 〇× を付ける | PUT | /recruitments/{recruitment}/answers | recruitments.answers.update | CandidateDateAnswerController@update | 必要 | 「行きたい！」を押していて、見送りではない人 | Must |
| 日程を決める | POST | /recruitments/{recruitment}/date | recruitments.date.decide | DateDecisionController@store | 必要 | 自分の募集だけ | Must |
| 募集を締め切る | POST | /recruitments/{recruitment}/close | recruitments.close | RecruitmentCloseController@store | 必要 | 自分の募集で、まだ締め切っていない | Must |
| もう一度募集する（F-26） | DELETE | /recruitments/{recruitment}/close | recruitments.reopen | RecruitmentCloseController@destroy | 必要 | 自分の募集で、締め切っていて、日時が過ぎていなくて、空きがある | Should |
| 参加をやめる（F-21） | POST | /recruitments/{recruitment}/leave | recruitments.leave | RecruitmentLeaveController@store | 必要 | 承認された人 | Must |

### メッセージ（F-19）

| 画面・操作 | メソッド | URL | ルート名 | コントローラー@アクション | ログイン | 権限（Policy） | 優先度 |
|-----------|---------|-----|---------|--------------------------|---------|---------------|--------|
| メッセージの一覧 | GET | /messages | messages.index | MessageController@index | 必要 | （自分が入っている部屋だけ表示される） | Must |
| メッセージの部屋 | GET | /recruitments/{recruitment}/messages | recruitments.messages.show | MessageController@show | 必要 | 募集した本人と、承認された人 | Must |
| メッセージの送信 | POST | /recruitments/{recruitment}/messages | recruitments.messages.store | MessageController@store | 必要 | 募集した本人と、承認された人 | Must |
| 待ち合わせメモを書く・直す（F-28） | PUT | /recruitments/{recruitment}/meeting-note | recruitments.meeting-note.update | MeetingNoteController@update | 必要 | 募集した本人と、承認された人 | Should |

### 行きたいかも（F-25）

| 画面・操作 | メソッド | URL | ルート名 | コントローラー@アクション | ログイン | 権限（Policy） | 優先度 |
|-----------|---------|-----|---------|--------------------------|---------|---------------|--------|
| 保存した募集の一覧 | GET | /bookmarks | bookmarks.index | BookmarkController@index | 必要 | （自分が保存した募集だけ表示される） | Should |
| 保存する・取り消す（Ajax） | POST | /recruitments/{recruitment}/bookmark | recruitments.bookmark | BookmarkController@toggle | 必要 | 自分の募集以外（締め切ったあとでもできる） | Should |

### ブロック（F-20）

| 画面・操作 | メソッド | URL | ルート名 | コントローラー@アクション | ログイン | 権限（Policy） | 優先度 |
|-----------|---------|-----|---------|--------------------------|---------|---------------|--------|
| ブロックした人の一覧 | GET | /blocks | blocks.index | BlockController@index | 必要 | （自分がブロックした人だけ表示される） | Must |
| ブロックする | POST | /users/{user}/block | users.block | BlockController@store | 必要 | 自分以外 | Must |
| ブロックを解除する | DELETE | /users/{user}/block | users.unblock | BlockController@destroy | 必要 | （自分のブロックだけ解除される） | Must |

### 投稿（F-10）

| 画面・操作 | メソッド | URL | ルート名 | コントローラー@アクション | ログイン | 権限（Policy） | 優先度 |
|-----------|---------|-----|---------|--------------------------|---------|---------------|--------|
| 投稿一覧（カテゴリで絞り込み） | GET | /posts?category_id=... | posts.index | PostController@index | 不要 | - | Should |
| 投稿の作成フォーム | GET | /posts/create | posts.create | PostController@create | 必要 | - | Should |
| 投稿の保存 | POST | /posts | posts.store | PostController@store | 必要 | - | Should |
| 投稿の詳細 | GET | /posts/{post} | posts.show | PostController@show | 不要 | - | Should |
| 投稿の編集フォーム | GET | /posts/{post}/edit | posts.edit | PostController@edit | 必要 | 自分の投稿だけ | Should |
| 投稿の更新 | PUT | /posts/{post} | posts.update | PostController@update | 必要 | 自分の投稿だけ | Should |
| 投稿の削除 | DELETE | /posts/{post} | posts.destroy | PostController@destroy | 必要 | 自分の投稿だけ | Should |

### プロフィール（F-02, F-09, F-14, F-15, F-27）

| 画面・操作 | メソッド | URL | ルート名 | コントローラー@アクション | ログイン | 権限（Policy） | 優先度 |
|-----------|---------|-----|---------|--------------------------|---------|---------------|--------|
| プロフィール（自分・他の人）。募集している日のカレンダー（F-27）も出す | GET | /users/{user} | users.show | UserController@show | 不要 | - | Must |
| プロフィールの編集フォーム（推しの登録を含む） | GET | /profile | profile.edit | ProfileController@edit | 必要 | （自分のプロフィールだけ表示される） | Must |
| プロフィールの更新 | PATCH | /profile | profile.update | ProfileController@update | 必要 | （自分のプロフィールだけ更新される） | Must |
| パスワードの変更 | PUT | /password | password.update | PasswordController@update | 必要 | （自分だけ） | Must |
| 退会 | DELETE | /profile | profile.destroy | ProfileController@destroy | 必要 | （自分だけ） | Must |
| フォローする・解除する（Ajax） | POST | /users/{user}/follow | users.follow | FollowController@toggle | 必要 | 自分以外で、ブロック関係のない人 | Could |

### 通知（F-16）

| 画面・操作 | メソッド | URL | ルート名 | コントローラー@アクション | ログイン | 権限（Policy） | 優先度 |
|-----------|---------|-----|---------|--------------------------|---------|---------------|--------|
| 通知の一覧（開くと全部「見た」になる） | GET | /notifications | notifications.index | NotificationController@index | 必要 | （自分あての通知だけ表示される） | Must |

### 通報（F-11）

| 画面・操作 | メソッド | URL | ルート名 | コントローラー@アクション | ログイン | 権限（Policy） | 優先度 |
|-----------|---------|-----|---------|--------------------------|---------|---------------|--------|
| 通報フォーム | GET | /users/{user}/reports/create | users.reports.create | ReportController@create | 必要 | 自分以外 | Must |
| 通報の送信 | POST | /users/{user}/reports | users.reports.store | ReportController@store | 必要 | 自分以外 | Must |

- メッセージから通報するときは、フォームの URL に `?message={id}` を付ける

### 利用規約・プライバシーポリシー（F-22）

文章を出すだけなので、コントローラーは作らず `Route::view` で書く。

| 画面・操作 | メソッド | URL | ルート名 | ログイン | 優先度 |
|-----------|---------|-----|---------|---------|--------|
| 利用規約 | GET | /terms | terms | 不要 | Must |
| プライバシーポリシー | GET | /privacy | privacy | 不要 | Must |

### 会員登録・ログイン（F-01、Breeze）

| 画面・操作 | メソッド | URL | ルート名 | ログイン | 優先度 |
|-----------|---------|-----|---------|---------|--------|
| 会員登録フォーム（生年月日を追加） | GET | /register | register | 未ログインのみ | Must |
| 会員登録（18歳未満はエラー） | POST | /register | - | 未ログインのみ | Must |
| ログインフォーム | GET | /login | login | 未ログインのみ | Must |
| ログイン | POST | /login | - | 未ログインのみ | Must |
| ログアウト | POST | /logout | logout | 必要 | Must |
| パスワード再設定（メール送信・再設定フォーム） | GET / POST | /forgot-password、/reset-password/{token} など | password.request など | 未ログインのみ | Must |

### 公式情報（F-12）・お問い合わせ（F-13）

管理者画面は作らない（Won't）ため、公式情報の登録は Seeder、お問い合わせの確認は tinker で行う。アプリには、見る画面・送る画面だけを作る。

| 画面・操作 | メソッド | URL | ルート名 | コントローラー@アクション | ログイン | 権限（Policy） | 優先度 |
|-----------|---------|-----|---------|--------------------------|---------|---------------|--------|
| 公式情報の一覧 | GET | /official-infos | official-infos.index | OfficialInfoController@index | 不要 | - | Could |
| お問い合わせフォーム | GET | /contacts/create | contacts.create | ContactController@create | 必要 | - | Could |
| お問い合わせの送信 | POST | /contacts | contacts.store | ContactController@store | 必要（`throttle:3,1`：1分に3回まで） | - | Could |

- 公式情報は一覧だけ作る。各情報から公式サイトへリンクする（詳細ページは作らない）
- お問い合わせを送ったら、フォームへリダイレクトして「送信しました」と表示する

## 補足

### ログイン・権限の守り方

- ログインが必要なルートは `auth` ミドルウェアのグループに入れる。ログインしていない人がアクセスすると、ログイン画面へ移動する
- 「自分の募集だけ」などの権限は Policy で守る

| Policy | メソッド | ルール |
|--------|---------|--------|
| RecruitmentPolicy | update / delete | 募集の user_id がログイン中のユーザーと同じとき |
| RecruitmentPolicy | want | 募集の user_id がログイン中のユーザーと **違う** とき（自分の募集には「行きたい！」を押せない）。締め切った募集では押すことも取り消すこともできない。ブロックした・された相手の募集にも押せない |
| RecruitmentPolicy | selectMember | 募集の user_id がログイン中のユーザーと同じとき（一緒に行く人を選ぶ・押した人の一覧を見る・日程を決める） |
| RecruitmentPolicy | changeMember | 募集した本人で、締め切っていないとき（承認・見送りを変える） |
| RecruitmentPolicy | close | 募集した本人で、まだ締め切っていないとき（手動で締め切る） |
| RecruitmentPolicy | answerDates | 「行きたい！」を押していて、見送りになっていないとき。日程が決まったあとは false（候補の日時に 〇× を付ける） |
| RecruitmentPolicy | message | 募集した本人か、承認された人のとき（メッセージの部屋を見る・送る）。締め切り・日時は関係しない |
| RecruitmentPolicy | leave | 承認された人のとき（参加をやめる）。締め切り・日時は関係しない |
| PostPolicy | update / delete | 投稿の user_id がログイン中のユーザーと同じとき |
| UserPolicy | viewX | 本人か、どちらかの募集で承認した・承認された相手のとき（X を見る） |
| UserPolicy | block | 相手がログイン中のユーザー自身ではないとき |
| UserPolicy | follow / report | 相手がログイン中のユーザー自身ではないとき |

- プロフィールの編集（`/profile`）は URL に ID がなく、ログイン中のユーザー自身のデータだけを扱うため、他人のプロフィールは編集できない（Breeze の仕組み）

### 一緒に行く人を選ぶルール（PATCH /recruitments/{recruitment}/wants/{user}）

- 送る値は `status`（`approved`／`declined`／`pending`）だけ。それ以外はエラーにする
- 「行きたい！」を押していない人を選ぼうとしたときは 404 を返す
- 承認できるのは募集人数まで。募集人数は「自分のほかに何人か」とする（2人なら、2人まで承認できる）
- 同時に承認しても人数を超えないように、募集の行をロックしてから人数を数える

### 日程を決めるルール（F-17）

- 〇× を付けられるのは、「行きたい！」を押していて、見送りになっていない人。その募集の候補にだけ付けられる
- 募集した本人は、押した人の 〇× を見て、日にちで絞り込める（その日が 〇 の人だけ表示）
- 日程を決められるのは、**承認した人が1人以上いて、その全員が 〇 の候補**だけ。過ぎた候補には決められない
- 決めたら、event_at を決まった日時にし、date_decided_at に今の時刻を入れる。2回押されても1回分になるように、募集の行をロックする
- 決めたあとは、候補の日時・〇× を変えられない（取り消しは作らない）
- 日程を決めたら、自動で締め切る（F-18）

### 締め切りのルール（F-18）

- 締め切りになるのは、日程を決めたとき（自動）と、募集した人が「募集を締め切る」を押したとき（確認ダイアログを出す）。日時が過ぎた募集も、締め切りとして扱う
- 締め切ったあと、空きがあれば、募集した人はもう一度募集できる（F-26）。日程が決まっている募集は、日時はそのままで、承認が募集人数までそろったら自動でまた締め切る
- 締め切った募集では、「行きたい！」を押す・取り消す、〇× を付ける、承認・見送りを変える、日程を決める、のどれもできない（日程を決めたあとに人が変わると、「承認した人全員が 〇」が崩れるため）

### メッセージのルール（F-19）

- 1つの募集に1つの部屋。メンバーは、募集した人と承認された人
- 送れるのは文字だけ、1000文字まで
- 締め切ったあと・日時が過ぎたあとも送れる。承認を取り消されたら、見ることも送ることもできない（403）
- 送ったら、自分以外のメンバーに通知する。同じ部屋の、まだ読んでいないメッセージの通知がある人には送らない
- 部屋を開くと、その部屋のメッセージ・待ち合わせメモの通知だけが既読になる
- 待ち合わせメモ（F-28）は部屋の一番上に出す。メンバーなら誰でも書けて、直した人以外のメンバーに通知する

### ブロックのルール（F-20）

- どちらがブロックしても、お互いに次のようになる
  - 募集の一覧・プロフィールに、相手の募集が出ない。詳細を開くと 404（ブロックされたと分からないように、403 にしない）
  - 相手の募集に「行きたい！」を押せない（403）
- ブロックしたとき、お互いの募集での「行きたい！」・承認・〇×・通知を、トランザクションでまとめて消す。締め切った募集も対象。別の人の募集では何も消さない
- 相手には通知しない。「この人をブロックしています」は、ブロックした本人の画面にだけ出す
- 別の人の募集で2人とも承認されているときは、ブロックした人にだけ注意を出す（募集の詳細・部屋・ブロックするときの確認）
- 部屋では、ブロックした人のメッセージを「表示する」を押すまで隠す。メッセージの一覧では隠したまま。通知は届く
- 解除すると募集がまた見える。消えた「行きたい！」や承認は戻らない

### 参加をやめるルール（F-21）

- 承認された人は、締め切ったあと・日時が過ぎたあとでもやめられる。2回押されても1回分になるように、募集の行をロックする
- 「行きたい！」・〇×・その募集の通知を消す。送ったメッセージは残す
- 締め切ったあとに空きができても、自動では再募集しない。募集した人が「もう一度募集する」（F-26）を選べる

### 通報のルール（F-11）

- メッセージは、自分が入っている部屋の、通報する相手のものだけ。それ以外は 404（ほかの部屋の本文を見られないように）
- 1人1分に1回まで。ミドルウェアの `throttle` は入力エラーも数えてしまうので、コントローラーの RateLimiter で、入力が正しい通報だけを数える。待ってもらうときは、書いた内容を残したままフォームに案内を出す
- 通報された人のメールアドレスと、メッセージの本文をコピーして保存する
- 「この人をブロックする」にチェックがあれば、通報とブロックをトランザクションでまとめて行う
- 相手には知らせない。ブロックしたあとでも通報できる

### 通知が届く・消えるルール（F-16）

| 操作 | 届く相手 | 通知が消えるとき |
|------|---------|-----------------|
| 「行きたい！」を押す | 募集した人 | 「行きたい！」を取り消したとき |
| 承認・見送りにする | 「行きたい！」を押した人 | 返事待ちに戻したとき、別の返事に変えたとき（新しい通知だけ残す）、「行きたい！」を取り消したとき |
| 日程を決める | 承認された人 | （消えない） |
| 日程を決める（自動の締め切り） | 返事待ちの人に「締め切られました」 | （消えない） |
| 手動で締め切る | 返事待ちの人と承認された人に「締め切られました」 | （消えない） |
| メッセージを送る | 送った人以外のメンバー | 承認が外れたとき（見送り・返事待ちに戻す・「行きたい！」の取り消し）。部屋に入れなくなるため |
| 参加をやめる、承認された人が「行きたい！」を取り消す | 募集した人 | （消えない） |

- 同じ返事をもう一度送っても、通知は増えない
- 募集を削除したとき・退会したときは、関係する通知も消す（リンク切れを防ぎ、退会した人の名前を残さないため）
- ブロックしたときは、お互いの募集での通知を消す。参加をやめたときは、やめた人に届いたその募集の通知と、募集した人に届いた「行きたい！」の通知を消す
- メールは送らない

### Ajax で呼ぶルート（JSON を返す）

画面を返さず、JSON を返す。ページを再読み込みせずにボタンの表示と件数を切り替える。

**「行きたい！」 POST /recruitments/{recruitment}/want**

```json
// レスポンス例（押した状態になったとき）
{
  "wanted": true,
  "count": 3
}
```

- 押していない状態なら押した状態に、押した状態なら取り消す（トグル）
- 自分の募集のときは 403（権限なし）を返す
- ログインしていないときは 401 を返す。画面側ではボタンの代わりに「ログインして『行きたい！』を押す」リンクを表示する

**フォロー POST /users/{user}/follow**（Could）

```json
// レスポンス例（フォローした結果、相互フォローになったとき）
{
  "following": true,
  "relation": "friend"
}
```

- relation は `friend`（友達）／`following`（フォロー中）／`followed`（フォローされています）／`none`（関係なし）

### 画面に表示する内容のルール

| 画面 | ルール |
|------|--------|
| 募集一覧 | 日時が過ぎた募集は表示しない。新着順。締め切った募集は消さずに「締め切り」の印を付ける |
| 募集の詳細 | 「行きたい！」を押した人の一覧（F-08）は、募集した本人にだけ表示する |
| 募集の詳細 | 返事（返事待ち・選ばれた・ご縁がなかった）は、「行きたい！」を押した本人にだけ表示する |
| ヘッダー | 🔔 は、ログインしている人にいつも表示する。まだ見ていない通知があるときだけ数を出す |
| ヘッダー | 💬 は、ログインしている人にいつも表示する（メッセージの一覧へ） |
| 募集の詳細 | 「メッセージを開く」は、承認された人と、承認した人が1人以上いる募集した本人にだけ表示する |
| メッセージの一覧 | 最後のメッセージが新しい順に20件ずつ。まだメッセージがない部屋は下に出す |
| メッセージの部屋 | 古いメッセージが上。自分のメッセージは右、ほかの人のメッセージは左に名前つきで出す |
| 募集の詳細・メッセージの部屋 | 日程が決まってから、その日時が過ぎるまで、会う前の注意（F-23）を出す。募集した人と承認された人だけ。「参加をやめても大丈夫」は承認された人だけ |
| 募集の一覧 | 絞り込み（F-05）の欄はふだん閉じておき、「⚙ 絞り込み（数）」で使っている数を出す。検索・絞り込みをしているときは件数を出す。年の差と「条件に合う募集だけ」は、ログインしている人にだけ出す |
| プロフィール | フォローのボタンと、相手との関係（🤝 友達・フォローされています）は、ログインしていて、自分以外・ブロック関係のない人にだけ出す。フォロワーの一覧と数は出さない |
| 募集の一覧・詳細・プロフィール・行きたいかも | 「友達だけ」の募集は、募集した本人・友達・すでに「行きたい！」を押した人にだけ出し、「👥 友達だけ」のラベルを付ける |
| 募集の一覧・詳細 | 募集の条件（F-24）を、一覧ではラベル、詳細では「条件」の行で出す。条件に合わない人には、「行きたい！」の代わりに「この募集の条件に合いません」を出す |
| 募集の詳細 | 〇× の欄は、「行きたい！」を押した本人にだけ表示する。ほかの人の 〇× と「日程を決める」は、募集した本人にだけ表示する |
| 募集の詳細・カード | 日程が決まったら、決まった日時だけを「決定」の印つきで出す。決まる前は、カードには一番早い候補と「ほか○件」を出す |
| 通知の一覧 | 新しい順に20件ずつ。まだ見ていなかった通知は背景をピンクにする。見たあとも残す |
| プロフィール | X は、本人と、一緒に行く人（承認した人・承認された人）にだけ表示する。承認を取り消すと見えなくなる |
| プロフィール | その人の募集（過去の募集も含む）と投稿を表示する |
| プロフィール | 「あなたの年齢 ±○歳」（F-14）と相手との関係（F-15）は、ログインしているときだけ表示する |
| 募集の作成・編集 | 「待ち合わせ場所の詳細（駅名・店名）は書かないでください」と注意書きを表示する（誰でも見られるため） |

## routes/web.php のイメージ

```php
Route::redirect('/', '/recruitments');

// ログインが必要なルート
Route::middleware('auth')->group(function () {
    Route::resource('recruitments', RecruitmentController::class)->except(['index', 'show']);
    Route::post('/recruitments/{recruitment}/want', [WantController::class, 'toggle'])->name('recruitments.want');

    Route::get('/bookmarks', [BookmarkController::class, 'index'])->name('bookmarks.index');
    Route::post('/recruitments/{recruitment}/bookmark', [BookmarkController::class, 'toggle'])->name('recruitments.bookmark');
    Route::patch('/recruitments/{recruitment}/wants/{user}', [WantController::class, 'update'])->name('recruitments.wants.update');

    Route::put('/recruitments/{recruitment}/answers', [CandidateDateAnswerController::class, 'update'])->name('recruitments.answers.update');
    Route::post('/recruitments/{recruitment}/date', [DateDecisionController::class, 'store'])->name('recruitments.date.decide');
    Route::post('/recruitments/{recruitment}/close', [RecruitmentCloseController::class, 'store'])->name('recruitments.close');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');

    Route::get('/messages', [MessageController::class, 'index'])->name('messages.index');
    Route::get('/recruitments/{recruitment}/messages', [MessageController::class, 'show'])->name('recruitments.messages.show');
    Route::post('/recruitments/{recruitment}/messages', [MessageController::class, 'store'])->name('recruitments.messages.store');

    Route::post('/recruitments/{recruitment}/leave', [RecruitmentLeaveController::class, 'store'])->name('recruitments.leave');

    Route::get('/blocks', [BlockController::class, 'index'])->name('blocks.index');
    Route::post('/users/{user}/block', [BlockController::class, 'store'])->name('users.block');
    Route::delete('/users/{user}/block', [BlockController::class, 'destroy'])->name('users.unblock');

    Route::resource('posts', PostController::class)->except(['index', 'show']);

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::post('/users/{user}/follow', [FollowController::class, 'toggle'])->name('users.follow');
    Route::resource('users.reports', ReportController::class)->only(['create', 'store']);
});

// ログイン不要のルート（create より後に書く。先に書くと /recruitments/create が show に吸い込まれるため）
Route::resource('recruitments', RecruitmentController::class)->only(['index', 'show']);
Route::resource('posts', PostController::class)->only(['index', 'show']);
Route::get('/users/{user}', [UserController::class, 'show'])->name('users.show');
Route::view('/terms', 'legal.terms')->name('terms');
Route::view('/privacy', 'legal.privacy')->name('privacy');

require __DIR__.'/auth.php';
```

## 確認したこと（教材のチェック項目）

### 1. 機能要件・ユーザーストーリーが、どれかのルートで実現できるか

| 機能 | ユーザーストーリー | ルート |
|------|-------------------|--------|
| F-01 会員登録・ログイン | US-01, US-22 | register, login, logout（Breeze） |
| F-02 プロフィール | US-02, US-03 | users.show, profile.edit, profile.update |
| F-03 募集の CRUD | US-04, US-06, US-07, US-18 | recruitments.*（7つ） |
| F-04 自分の募集だけ編集・削除 | US-06 | recruitments.edit / update / destroy（RecruitmentPolicy） |
| F-05 募集の検索・絞り込み | US-08, US-09 | recruitments.index（パラメータ） |
| F-06 写真アップロード | US-05 | recruitments.store / update |
| F-07 「行きたい！」 | US-10 | recruitments.want（Ajax） |
| F-08 「行きたい！」を押した人の一覧・一緒に行く人を選ぶ | US-11 | recruitments.show（募集した本人にだけ表示）, recruitments.wants.update |
| F-09 推しの登録 | US-13 | profile.edit, profile.update（🔔 の作品も）, users.show, recruitments.index（推しの作品の募集だけ）, recruitments.store（🔔 の人に通知を送る） |
| F-10 投稿 | US-16, US-17 | posts.*（7つ） |
| F-11 通報 | US-12 | users.reports.create / store |
| F-12 公式情報 | US-14 | official-infos.index |
| F-13 お問い合わせ | US-15 | contacts.create / store |
| F-14 年齢の範囲表示 | US-19 | users.show（ログイン時だけ表示） |
| F-15 フォロー・公開範囲 | US-20, US-21 | users.follow（Ajax）, users.show, recruitments.create, recruitments.edit, recruitments.index, recruitments.show |
| F-16 通知 | US-23 | notifications.index |
| F-17 日程（候補の日時・〇×・決める） | US-24 | recruitments.store / update（候補の日時）, recruitments.answers.update, recruitments.date.decide |
| F-18 締め切り | US-25 | recruitments.close, recruitments.date.decide（自動） |
| F-19 メッセージ | US-26 | messages.index, recruitments.messages.show / store |
| F-20 ブロック | US-27 | blocks.index, users.block, users.unblock |
| F-21 参加をやめる | US-28 | recruitments.leave |
| F-22 利用規約・プライバシーポリシー | US-29 | terms, privacy |
| F-23 会う前の注意 | US-30 | recruitments.show, recruitments.messages.show |
| F-24 募集の条件 | US-31 | recruitments.create, recruitments.edit, recruitments.index, recruitments.show, recruitments.want |
| F-25 行きたいかも | US-32 | bookmarks.index, recruitments.bookmark |
| F-26 もう一度募集する | US-33 | recruitments.reopen, recruitments.wants.update（自動でまた締め切る） |
| F-27 募集している日のカレンダー | US-34 | users.show |
| F-28 待ち合わせメモ | US-35 | recruitments.messages.show, recruitments.meeting-note.update |
| F-29 募集のコピー | US-36 | recruitments.show（ボタン）, recruitments.create（?copy=） |

### 2. 画面設計（Figma）の画面と、GET のルートが1対1で対応しているか

| 画面（Figma で作る） | GET のルート |
|---------------------|-------------|
| トップ：募集一覧タブ | recruitments.index |
| トップ：投稿一覧タブ | posts.index |
| 募集の詳細 | recruitments.show |
| 募集の作成・編集 | recruitments.create / recruitments.edit（同じレイアウト） |
| 投稿の詳細 | posts.show |
| 投稿の作成・編集 | posts.create / posts.edit（同じレイアウト） |
| プロフィール | users.show |
| プロフィールの編集 | profile.edit |
| 会員登録 | register |
| ログイン | login |
| 通報フォーム（ブラッシュアップ3で追加。Figma にはない） | users.reports.create |
| 通知の一覧（ブラッシュアップ1で追加。Figma にはない） | notifications.index |
| メッセージの一覧（ブラッシュアップ3で追加。Figma にはない） | messages.index |
| メッセージの部屋（ブラッシュアップ3で追加。Figma にはない） | recruitments.messages.show |
| ブロックした人の一覧（ブラッシュアップ3で追加。Figma にはない） | blocks.index |
| 行きたいかも（ブラッシュアップ4で追加。Figma にはない） | bookmarks.index |
| 利用規約・プライバシーポリシー（ブラッシュアップ3で追加。Figma にはない） | terms / privacy |

### 3. 他人のデータを編集・削除できてしまうルートがないか

- 募集・投稿の edit / update / destroy は Policy で守る（「権限（Policy）」の列に印あり）
- プロフィールの編集・退会は、ログイン中のユーザー自身のデータだけを扱う

### 4. Ajax で呼ぶルートが少なくとも1つあるか

- recruitments.want（「行きたい！」・Must）
- users.follow（フォロー・Could）
