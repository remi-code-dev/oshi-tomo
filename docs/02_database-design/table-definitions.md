# テーブル定義書

oshi-tomo（推し活おでかけ仲間募集アプリ）のテーブル定義書です。
要件定義書（[requirements.md](../requirements.md)）の機能要件をもとに作成しています。

- DB：MySQL 8.4
- 文字コード：utf8mb4
- `created_at` / `updated_at` は Laravel の `$table->timestamps()` で作成するため、NULL を許可する

## テーブル一覧

| No | テーブル名 | 日本語名 | 種類 | 関連する機能 | 優先度 |
|----|-----------|---------|------|-------------|--------|
| 1 | users | ユーザー | メイン（Breeze ＋カラム追加） | F-01, F-02, F-14 | Must |
| 2 | categories | カテゴリ | マスタ（Seeder） | F-03, F-05, F-10 | Must |
| 3 | works | 作品 | マスタ（Seeder） | F-03, F-05, F-09 | Must |
| 4 | prefectures | 都道府県 | マスタ（Seeder） | F-03, F-05 | Must |
| 5 | recruitments | 募集 | メイン | F-03〜F-06 | Must |
| 6 | recruitment_user | 行きたい！ | 中間（users × recruitments） | F-07, F-08 | Must |
| 7 | user_work | プロフィールの推し作品 | 中間（users × works） | F-09 | Should |
| 8 | posts | 投稿 | メイン | F-10 | Should |
| 9 | follows | フォロー | 中間（users × users） | F-15 | Could |
| 10 | reports | 通報 | メイン | F-11 | Must |
| 11 | official_infos | 公式情報 | マスタ（Seeder） | F-12 | Could |
| 12 | contacts | お問い合わせ | メイン | F-13 | Could |
| 13 | notifications | 通知 | メイン（Laravel の通知機能） | F-16 | Must |
| 14 | candidate_dates | 候補の日時 | メイン | F-17 | Must |
| 15 | candidate_date_user | 候補の日時への 〇× | 中間（candidate_dates × users） | F-17 | Must |
| 16 | messages | メッセージ | メイン | F-19 | Must |
| 17 | blocks | ブロック | 中間（users × users） | F-20 | Must |
| 18 | bookmarks | 行きたいかも | 中間（users × recruitments） | F-25 | Should |

※ 管理者画面は作らない（Won't）ため、公式情報は運営者が Seeder で登録し、お問い合わせは運営者が DB を直接確認する（Week 21 で決定）

### ON DELETE の方針

| 設定 | 使う場面 |
|------|---------|
| CASCADE | ユーザーが退会したら、その人のデータも削除する。中間テーブルのつながりも削除する |
| RESTRICT | マスタ（作品・カテゴリ・都道府県）が募集・投稿で使われている間は削除させない |
| SET NULL | 通報は、退会後も記録を残す |

---

## 1. users（ユーザー）

| カラム名 | 型 | NULL | デフォルト | 説明 |
|----------|-----|------|-----------|------|
| id | BIGINT UNSIGNED | NO | AUTO | ユーザーID（PK） |
| name | VARCHAR(255) | NO | - | ユーザー名 |
| email | VARCHAR(255) | NO | - | メールアドレス（他のユーザーには非表示） |
| email_verified_at | TIMESTAMP | YES | NULL | メール確認日時 |
| password | VARCHAR(255) | NO | - | パスワード（ハッシュ） |
| birthday | DATE | NO | - | 生年月日（他のユーザーには非表示） |
| oshi_character | VARCHAR(50) | YES | NULL | 推しキャラ（任意） |
| bio | TEXT | YES | NULL | 自己紹介・好きな活動（任意） |
| gender | VARCHAR(20) | NO | no_answer | 性別（female・male・other・no_answer）。「答えない」（no_answer）はプロフィールに表示しない（ブラッシュアップ1・#10 で追加） |
| x_username | VARCHAR(15) | YES | NULL | X のユーザー名（任意）。一緒に行く人に選ばれた人にだけ表示する（ブラッシュアップ1・#10 で追加） |
| remember_token | VARCHAR(100) | YES | NULL | 「ログインしたままにする」用 |
| created_at | TIMESTAMP | YES | NULL | 作成日時 |
| updated_at | TIMESTAMP | YES | NULL | 更新日時 |

【インデックス】
- PRIMARY KEY (id)
- UNIQUE KEY (email)

【制約】
- email：UNIQUE 制約
- password：8文字以上（バリデーション）
- birthday：登録日時点で18歳以上（バリデーション）
- gender：4つの値（female・male・other・no_answer）のどれか（バリデーション。PHP の Enum `App\Enums\Gender`）
- x_username：半角英数字と `_` で15文字まで（バリデーション）。URL ではなくユーザー名だけを保存し、表示するときに `https://x.com/ユーザー名` を組み立てる（ほかのサイトへのリンクを置かれないように）
- name・email・password・remember_token・email_verified_at は Breeze が作成する。birthday・oshi_character・bio を追加する。gender・x_username はブラッシュアップ1（#10）で追加した

---

## 2. categories（カテゴリ）

| カラム名 | 型 | NULL | デフォルト | 説明 |
|----------|-----|------|-----------|------|
| id | BIGINT UNSIGNED | NO | AUTO | カテゴリID（PK） |
| name | VARCHAR(50) | NO | - | カテゴリ名 |
| created_at | TIMESTAMP | YES | NULL | 作成日時 |
| updated_at | TIMESTAMP | YES | NULL | 更新日時 |

【インデックス】
- PRIMARY KEY (id)
- UNIQUE KEY (name)

【初期データ（Seeder）】
- コラボカフェ／写真撮影／ライブ・イベント／グッズ／その他

---

## 3. works（作品）

| カラム名 | 型 | NULL | デフォルト | 説明 |
|----------|-----|------|-----------|------|
| id | BIGINT UNSIGNED | NO | AUTO | 作品ID（PK） |
| name | VARCHAR(100) | NO | - | 作品名 |
| created_at | TIMESTAMP | YES | NULL | 作成日時 |
| updated_at | TIMESTAMP | YES | NULL | 更新日時 |

【インデックス】
- PRIMARY KEY (id)
- UNIQUE KEY (name)

【備考】
- 推しは作品単位で登録する（表記ゆれを防ぐため、自由入力にしない）
- 初期データは Seeder で登録する。載っていない作品の人は「その他」を選び、お問い合わせで追加を依頼する（US-15）

---

## 4. prefectures（都道府県）

| カラム名 | 型 | NULL | デフォルト | 説明 |
|----------|-----|------|-----------|------|
| id | BIGINT UNSIGNED | NO | - | 都道府県ID（PK）。JIS の都道府県コード（1=北海道 〜 47=沖縄県） |
| name | VARCHAR(10) | NO | - | 都道府県名 |

【インデックス】
- PRIMARY KEY (id)
- UNIQUE KEY (name)

【備考】
- 47都道府県を Seeder で登録する
- 追加・変更がないため、created_at / updated_at は持たない（モデルに `$timestamps = false`）

---

## 5. recruitments（募集）

| カラム名 | 型 | NULL | デフォルト | 説明 |
|----------|-----|------|-----------|------|
| id | BIGINT UNSIGNED | NO | AUTO | 募集ID（PK） |
| user_id | BIGINT UNSIGNED | NO | - | 募集した人（FK） |
| work_id | BIGINT UNSIGNED | NO | - | 作品（FK） |
| category_id | BIGINT UNSIGNED | NO | - | カテゴリ（FK） |
| prefecture_id | BIGINT UNSIGNED | NO | - | エリア（FK） |
| title | VARCHAR(50) | NO | - | タイトル |
| oshi_character | VARCHAR(50) | YES | NULL | 推しキャラ（任意） |
| allow_same_oshi | BOOLEAN | NO | true | 同担 OK＝true／同担拒否＝false |
| event_at | DATETIME | NO | - | おでかけの日時。日程が決まる前は一番遅い候補、決まったあとは決まった日時（Issue #33） |
| date_decided_at | TIMESTAMP | YES | NULL | 日程を決めた日時。NULL はまだ決まっていない（Issue #33 で追加） |
| closed_at | TIMESTAMP | YES | NULL | 募集を締め切った日時。NULL は募集中（Issue #34 で追加） |
| capacity | TINYINT UNSIGNED | NO | - | 募集人数 |
| target_gender | VARCHAR(255) | YES | NULL | 性別の条件（female・male）。NULL は指定なし（Issue #37 で追加） |
| min_age | TINYINT UNSIGNED | YES | NULL | 年齢の下限。NULL は下限なし（Issue #37 で追加） |
| max_age | TINYINT UNSIGNED | YES | NULL | 年齢の上限。NULL は上限なし（Issue #37 で追加） |
| friends_only | BOOLEAN | NO | false | 公開範囲。true は「友達だけ」、false は「全員」（Issue #15 で追加） |
| description | TEXT | YES | NULL | 説明（任意） |
| image_path | VARCHAR(255) | YES | NULL | 写真の保存パス（任意） |
| meeting_at | DATETIME | YES | NULL | 待ち合わせの日時（Issue #58 で追加） |
| meeting_place | VARCHAR(100) | YES | NULL | 待ち合わせの場所（Issue #58 で追加） |
| meeting_note | TEXT | YES | NULL | 待ち合わせのメモ（目印など。Issue #58 で追加） |
| meeting_note_updated_at | TIMESTAMP | YES | NULL | 待ち合わせメモを最後に直した日時（Issue #58 で追加） |
| meeting_note_updated_by | BIGINT UNSIGNED | YES | NULL | 待ち合わせメモを最後に直した人（FK。Issue #58 で追加） |
| created_at | TIMESTAMP | YES | NULL | 作成日時 |
| updated_at | TIMESTAMP | YES | NULL | 更新日時 |

【インデックス】
- PRIMARY KEY (id)
- INDEX (created_at)：一覧を新着順に並べるため
- INDEX (event_at)：終わった募集を一覧から除くため
- user_id・work_id・category_id・prefecture_id は外部キーを付けると自動で作成される

【外部キー】
- user_id REFERENCES users(id) ON DELETE CASCADE
- work_id REFERENCES works(id) ON DELETE RESTRICT
- category_id REFERENCES categories(id) ON DELETE RESTRICT
- prefecture_id REFERENCES prefectures(id) ON DELETE RESTRICT
- meeting_note_updated_by REFERENCES users(id) ON DELETE SET NULL（直した人が退会しても、メモは残す）

【制約（バリデーション）】
- title：50文字以内
- event_at：フォームからは受け取らず、候補の日時（candidate_dates）から決める
- 日程が決まったあとは、event_at・候補の日時を変えられない
- closed_at：日程が決まったら自動で、または募集した人が手動で入れる。空きがあれば、もう一度募集するときに NULL に戻す（Issue #46）
- capacity：1〜10
- target_gender：female か male（other・no_answer は条件にできない）
- min_age・max_age：18〜99。両方あるときは max_age ≧ min_age
- friends_only：送られてこなければ false（全員）
- description：1000文字以内
- image_path：画像ファイル（1枚）
- meeting_at・meeting_place（100文字以内）・meeting_note（500文字以内）：どれも任意。メッセージの部屋のメンバーが書き、募集の作成・編集のフォームからは受け取らない

【備考】
- トップの募集一覧には、日時が過ぎた募集を表示しない（`event_at >= 現在`）
- プロフィールの募集一覧には、過去の募集も表示する
- 締め切った募集（closed_at あり）は一覧から消さず、「締め切り」の印を付ける。日時が過ぎた募集も、締め切りとして扱う

---

## 6. recruitment_user（行きたい！）

| カラム名 | 型 | NULL | デフォルト | 説明 |
|----------|-----|------|-----------|------|
| id | BIGINT UNSIGNED | NO | AUTO | ID（PK） |
| recruitment_id | BIGINT UNSIGNED | NO | - | どの募集に（FK） |
| user_id | BIGINT UNSIGNED | NO | - | 誰が押した（FK） |
| status | VARCHAR(20) | NO | pending | 募集した人の返事（Issue #11 で追加） |
| created_at | TIMESTAMP | YES | NULL | 作成日時 |
| updated_at | TIMESTAMP | YES | NULL | 更新日時 |

【インデックス】
- PRIMARY KEY (id)
- UNIQUE KEY (recruitment_id, user_id)：同じ人が同じ募集に2回押せない

【外部キー】
- recruitment_id REFERENCES recruitments(id) ON DELETE CASCADE
- user_id REFERENCES users(id) ON DELETE CASCADE

【制約（バリデーション）】
- 自分の募集には押せない
- status：`pending`（返事待ち）・`approved`（承認）・`declined`（見送り）の3つだけ（`App\Enums\WantStatus`）
- status を変えられるのは、募集した本人だけ
- 承認できるのは recruitments.capacity 人まで（capacity は、募集した人のほかに何人か）
- 「行きたい！」を取り消すと行ごと消えるため、押し直すと返事待ちに戻る

---

## 7. user_work（プロフィールの推し作品）

| カラム名 | 型 | NULL | デフォルト | 説明 |
|----------|-----|------|-----------|------|
| id | BIGINT UNSIGNED | NO | AUTO | ID（PK） |
| user_id | BIGINT UNSIGNED | NO | - | ユーザー（FK） |
| work_id | BIGINT UNSIGNED | NO | - | 推しの作品（FK） |
| notify | TINYINT(1) | NO | 0 | この作品に新しい募集が来たら知らせるか（🔔） |
| created_at | TIMESTAMP | YES | NULL | 作成日時 |
| updated_at | TIMESTAMP | YES | NULL | 更新日時 |

【インデックス】
- PRIMARY KEY (id)
- UNIQUE KEY (user_id, work_id)：同じ作品を2回登録できない

【外部キー】
- user_id REFERENCES users(id) ON DELETE CASCADE
- work_id REFERENCES works(id) ON DELETE CASCADE

【備考】
- 1人5つまで（バリデーション）。ブラッシュアップ6（#12）で作成した
- notify はブラッシュアップ6（#57）で追加した（add_notify_to_user_work_table）

---

## 8. posts（投稿）

| カラム名 | 型 | NULL | デフォルト | 説明 |
|----------|-----|------|-----------|------|
| id | BIGINT UNSIGNED | NO | AUTO | 投稿ID（PK） |
| user_id | BIGINT UNSIGNED | NO | - | 投稿した人（FK） |
| category_id | BIGINT UNSIGNED | NO | - | カテゴリ（FK） |
| body | TEXT | NO | - | 本文 |
| image_path | VARCHAR(255) | YES | NULL | 写真の保存パス（任意） |
| created_at | TIMESTAMP | YES | NULL | 作成日時 |
| updated_at | TIMESTAMP | YES | NULL | 更新日時 |

【インデックス】
- PRIMARY KEY (id)
- INDEX (created_at)：一覧を新着順に並べるため

【外部キー】
- user_id REFERENCES users(id) ON DELETE CASCADE
- category_id REFERENCES categories(id) ON DELETE RESTRICT

【制約（バリデーション）】
- body：500文字以内
- image_path：画像ファイル（1枚）

---

## 9. follows（フォロー）

| カラム名 | 型 | NULL | デフォルト | 説明 |
|----------|-----|------|-----------|------|
| id | BIGINT UNSIGNED | NO | AUTO | ID（PK） |
| follower_id | BIGINT UNSIGNED | NO | - | フォローする人（FK → users） |
| followed_id | BIGINT UNSIGNED | NO | - | フォローされる人（FK → users） |
| created_at | TIMESTAMP | YES | NULL | 作成日時 |
| updated_at | TIMESTAMP | YES | NULL | 更新日時 |

【インデックス】
- PRIMARY KEY (id)
- UNIQUE KEY (follower_id, followed_id)：同じ人を2回フォローできない

【外部キー】
- follower_id REFERENCES users(id) ON DELETE CASCADE
- followed_id REFERENCES users(id) ON DELETE CASCADE

【制約（バリデーション）】
- 自分自身はフォローできない

【備考】
- 「友達」（相互フォロー）は保存せず、2方向の行があるかどうかで判定する
  - 自分→相手 と 相手→自分 の両方がある：友達
  - 自分→相手 だけある：フォロー中
  - 相手→自分 だけある：フォローされています
- ブラッシュアップ4（Issue #15）で作った。ブロックしたら、お互いの行を消す

---

## 10. reports（通報）

| カラム名 | 型 | NULL | デフォルト | 説明 |
|----------|-----|------|-----------|------|
| id | BIGINT UNSIGNED | NO | AUTO | ID（PK） |
| reporter_id | BIGINT UNSIGNED | YES | NULL | 通報した人（FK → users）。退会したら NULL |
| reported_id | BIGINT UNSIGNED | YES | NULL | 通報された人（FK → users）。退会したら NULL |
| reported_email | VARCHAR(255) | NO | - | 通報時点の、通報された人のメールアドレス |
| category | VARCHAR(20) | NO | - | 選んだ理由（`harassment`／`persistent`／`fake`／`solicitation`／`meeting_trouble`／`other`） |
| reason | TEXT | YES | NULL | くわしい内容 |
| message_id | BIGINT UNSIGNED | YES | NULL | 通報されたメッセージ（FK → messages）。プロフィールからの通報や、メッセージが消えたときは NULL |
| message_body | TEXT | YES | NULL | 通報されたときの、メッセージの本文のコピー |
| created_at | TIMESTAMP | YES | NULL | 作成日時 |
| updated_at | TIMESTAMP | YES | NULL | 更新日時 |

【インデックス】
- PRIMARY KEY (id)
- INDEX (reported_email)：再登録した人の過去の通報を探すため

【外部キー】
- reporter_id REFERENCES users(id) ON DELETE SET NULL
- reported_id REFERENCES users(id) ON DELETE SET NULL
- message_id REFERENCES messages(id) ON DELETE SET NULL

【制約（バリデーション）】
- 自分自身は通報できない
- reason：1000文字以内。category が `other` のときは必須
- message_id：自分が入っている部屋の、通報する相手のメッセージだけ
- 1人1分に1回まで（入力エラーは数えない）

【備考】
- 退会して同じメールアドレスで再登録しても、過去の通報が分かるように、通報の記録は退会後も残す
- 退会後も通報の記録（メールアドレスを含む）を残すことは、利用規約・プライバシーポリシーに書いてある
- 本文をコピーして残すのは、退会や募集の削除でメッセージが消えると、何を書かれたか分からなくなるため
- 管理者画面は作らない（Won't）ため、通報は開発者が DB を直接確認する

---

## 11. official_infos（公式情報）

| カラム名 | 型 | NULL | デフォルト | 説明 |
|----------|-----|------|-----------|------|
| id | BIGINT UNSIGNED | NO | AUTO | ID（PK） |
| work_id | BIGINT UNSIGNED | NO | - | どの作品の情報か（FK → works） |
| title | VARCHAR(100) | NO | - | 情報のタイトル（例：「〇〇 コラボカフェ 渋谷」） |
| url | VARCHAR(255) | NO | - | 公式サイトの URL |
| start_date | DATE | NO | - | 開催の開始日 |
| end_date | DATE | NO | - | 開催の終了日 |
| created_at | TIMESTAMP | YES | NULL | 作成日時 |
| updated_at | TIMESTAMP | YES | NULL | 更新日時 |

【インデックス】
- PRIMARY KEY (id)
- INDEX (end_date)：終わった情報を除いて一覧を出すため

【外部キー】
- work_id REFERENCES works(id) ON DELETE RESTRICT

【備考】
- 管理者画面は作らない（Won't）ため、運営者が OfficialInfoSeeder にデータを書き、`php artisan db:seed --class=OfficialInfoSeeder` で登録する
- 一覧には、終了日が今日以降の情報だけを、開始日が近い順に表示する
- 情報の詳細は公式サイトで見てもらう（アプリには詳細ページを作らない）

---

## 12. contacts（お問い合わせ）

| カラム名 | 型 | NULL | デフォルト | 説明 |
|----------|-----|------|-----------|------|
| id | BIGINT UNSIGNED | NO | AUTO | ID（PK） |
| user_id | BIGINT UNSIGNED | NO | - | 送った人（FK → users） |
| work_name | VARCHAR(100) | NO | - | 載せてほしい作品名 |
| body | TEXT | YES | NULL | 内容（任意、1000文字以内） |
| status | VARCHAR(20) | NO | '未対応' | 対応状況（未対応／対応済み） |
| created_at | TIMESTAMP | YES | NULL | 送った日時 |
| updated_at | TIMESTAMP | YES | NULL | 更新日時 |

【インデックス】
- PRIMARY KEY (id)
- INDEX (status)：未対応のお問い合わせを探すため

【外部キー】
- user_id REFERENCES users(id) ON DELETE CASCADE

【制約（バリデーション）】
- work_name：必須、100文字以内
- body：1000文字以内
- 連続送信を防ぐため、送信のルートに throttle（1分に3回まで）を付ける

【備考】
- 管理者画面は作らない（Won't）ため、運営者は `php artisan tinker` で未対応のお問い合わせを確認する（例：`Contact::where('status', '未対応')->get()`）
- 作品を追加したら、WorkSeeder に書き足して実行し、tinker で status を「対応済み」にする

---

## 13. notifications（通知）

Laravel の通知機能が使うテーブル（`make:notifications-table` で作成）。Issue #32 で追加した。

| カラム名 | 型 | NULL | デフォルト | 説明 |
|----------|-----|------|-----------|------|
| id | CHAR(36) | NO | - | ID（PK、UUID） |
| type | VARCHAR(255) | NO | - | 通知の種類（クラス名） |
| notifiable_type | VARCHAR(255) | NO | - | 届ける相手の種類（`App\Models\User`） |
| notifiable_id | BIGINT UNSIGNED | NO | - | 届ける相手の ID（users.id） |
| data | TEXT | NO | - | 通知の中身（JSON） |
| read_at | TIMESTAMP | YES | NULL | 見た日時（NULL はまだ見ていない） |
| created_at | TIMESTAMP | YES | NULL | 作成日時 |
| updated_at | TIMESTAMP | YES | NULL | 更新日時 |

【インデックス】
- PRIMARY KEY (id)
- INDEX (notifiable_type, notifiable_id)：自分あての通知を探すため

【外部キー】
- なし（Laravel の通知機能の作り）。募集の削除・退会のときは、関係する通知をコントローラーで消す

【data の中身】

| type | 届く相手 | data |
|------|---------|------|
| RecruitmentWanted | 募集した人 | recruitment_id, recruitment_title, user_id, user_name（「行きたい！」を押した人） |
| WantReplied | 「行きたい！」を押した人 | recruitment_id, recruitment_title, status（`approved`／`declined`） |
| DateDecided | 承認された人 | recruitment_id, recruitment_title, starts_at（決まった日時） |
| RecruitmentClosed | 返事待ちの人（手動のときは承認された人も） | recruitment_id, recruitment_title |
| RecruitmentReopened | 返事待ちの人（Issue #46） | recruitment_id, recruitment_title |
| NewMessage | 部屋のメンバー（送った人を除く） | recruitment_id, recruitment_title |
| MemberLeft | 募集した人 | recruitment_id, recruitment_title, user_id, user_name（やめた人）, approved_count（残った承認の人数）, capacity（募集人数） |

---

## 14. candidate_dates（候補の日時）

募集の候補の日時。1つの募集に 1〜5個。Issue #33 で追加した。

| カラム名 | 型 | NULL | デフォルト | 説明 |
|----------|-----|------|-----------|------|
| id | BIGINT UNSIGNED | NO | AUTO | ID（PK） |
| recruitment_id | BIGINT UNSIGNED | NO | - | どの募集の候補か（FK） |
| starts_at | DATETIME | NO | - | 候補の日時 |
| created_at | TIMESTAMP | YES | NULL | 作成日時 |
| updated_at | TIMESTAMP | YES | NULL | 更新日時 |

【インデックス】
- PRIMARY KEY (id)
- UNIQUE KEY (recruitment_id, starts_at)：同じ募集に同じ日時を2回入れない
- INDEX (starts_at)：日にちから募集を探すため（#20）

【外部キー】
- recruitment_id REFERENCES recruitments(id) ON DELETE CASCADE

【制約（バリデーション）】
- 1〜5個。どれも今より後で、同じ日時は入れられない

【備考】
- このテーブルを作ったとき、今ある募集の event_at を候補1つとしてコピーした
- 編集で消した候補は削除し、その 〇×（candidate_date_user）も一緒に消える

---

## 15. candidate_date_user（候補の日時への 〇×）

「行きたい！」を押した人が、候補ごとに付ける 〇×。Issue #33 で追加した。

| カラム名 | 型 | NULL | デフォルト | 説明 |
|----------|-----|------|-----------|------|
| id | BIGINT UNSIGNED | NO | AUTO | ID（PK） |
| candidate_date_id | BIGINT UNSIGNED | NO | - | どの候補に（FK） |
| user_id | BIGINT UNSIGNED | NO | - | 誰が（FK） |
| is_available | BOOLEAN | NO | - | 〇（行ける）＝true／×（行けない）＝false |
| created_at | TIMESTAMP | YES | NULL | 作成日時 |
| updated_at | TIMESTAMP | YES | NULL | 更新日時 |

【インデックス】
- PRIMARY KEY (id)
- UNIQUE KEY (candidate_date_id, user_id)：1つの候補に答えられるのは1回

【外部キー】
- candidate_date_id REFERENCES candidate_dates(id) ON DELETE CASCADE
- user_id REFERENCES users(id) ON DELETE CASCADE

【制約（バリデーション）】
- 付けられるのは、「行きたい！」を押していて、見送りになっていない人だけ。日程が決まったあとは付けられない
- その募集の候補にだけ付けられる
- 答えていない候補は、行がない（「未回答」）

【備考】
- 「行きたい！」を取り消すと、その人の 〇× も消す
- ほかの人の 〇× が見えるのは、募集した本人だけ

---

## 16. messages（メッセージ）

募集ごとの部屋のメッセージ。募集した人と、承認された人だけが送り合える。Issue #35 で追加した。

| カラム名 | 型 | NULL | デフォルト | 説明 |
|----------|-----|------|-----------|------|
| id | BIGINT UNSIGNED | NO | AUTO | ID（PK） |
| recruitment_id | BIGINT UNSIGNED | NO | - | どの募集の部屋か（FK） |
| user_id | BIGINT UNSIGNED | NO | - | 送った人（FK） |
| body | TEXT | NO | - | 本文 |
| created_at | TIMESTAMP | YES | NULL | 作成日時（送った日時） |
| updated_at | TIMESTAMP | YES | NULL | 更新日時 |

【インデックス】
- PRIMARY KEY (id)
- INDEX (recruitment_id, created_at)：部屋のメッセージを、時間の順に出すため

【外部キー】
- recruitment_id REFERENCES recruitments(id) ON DELETE CASCADE
- user_id REFERENCES users(id) ON DELETE CASCADE

【制約（バリデーション）】
- body：必須、1000文字以内（空白だけは送れない）
- recruitment_id・user_id はフォームから受け取らず、URL の募集とログイン中のユーザーから決める

【備考】
- 部屋のテーブルは作らない。1つの募集が1つの部屋になり、メンバーは recruitments.user_id と recruitment_user（status が approved）から分かる
- 編集・削除は作らない
- 参加をやめた人・ブロックで外れた人のメッセージも残す

---

## 17. blocks（ブロック）

だれがだれをブロックしたか。Issue #16 で追加した。

| カラム名 | 型 | NULL | デフォルト | 説明 |
|----------|-----|------|-----------|------|
| id | BIGINT UNSIGNED | NO | AUTO | ID（PK） |
| blocker_id | BIGINT UNSIGNED | NO | - | ブロックした人（FK → users） |
| blocked_id | BIGINT UNSIGNED | NO | - | ブロックされた人（FK → users） |
| created_at | TIMESTAMP | YES | NULL | 作成日時（ブロックした日時） |
| updated_at | TIMESTAMP | YES | NULL | 更新日時 |

【インデックス】
- PRIMARY KEY (id)
- UNIQUE KEY (blocker_id, blocked_id)：同じ人を2回ブロックできない

【外部キー】
- blocker_id REFERENCES users(id) ON DELETE CASCADE
- blocked_id REFERENCES users(id) ON DELETE CASCADE

【制約（バリデーション）】
- 自分自身はブロックできない

【備考】
- お互いにブロックしたときは2行になる。募集を隠すかどうかは、どちらの向きの行があっても同じ
- 解除したら行を消す

---

## 18. bookmarks（行きたいかも）

だれがどの募集を「行きたいかも」で保存したか。Issue #38 で追加した。

| カラム名 | 型 | NULL | デフォルト | 説明 |
|----------|-----|------|-----------|------|
| id | BIGINT UNSIGNED | NO | AUTO | ID（PK） |
| user_id | BIGINT UNSIGNED | NO | - | 保存した人（FK → users） |
| recruitment_id | BIGINT UNSIGNED | NO | - | 保存した募集（FK → recruitments） |
| created_at | TIMESTAMP | YES | NULL | 作成日時（保存した日時。一覧の並び順に使う） |
| updated_at | TIMESTAMP | YES | NULL | 更新日時 |

【インデックス】
- PRIMARY KEY (id)
- UNIQUE KEY (user_id, recruitment_id)：同じ募集は1回だけ保存できる

【外部キー】
- user_id REFERENCES users(id) ON DELETE CASCADE
- recruitment_id REFERENCES recruitments(id) ON DELETE CASCADE

【制約（バリデーション）】
- 自分の募集は保存できない

【備考】
- 取り消したら行を消す
- 募集した人には知らせず、保存した数も出さない
