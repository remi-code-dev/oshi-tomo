# マイグレーション計画

[table-definitions.md](table-definitions.md) のテーブルを、どの順番・どの内容でマイグレーションとして作るかの計画です。
実装は Week 22 から行います。

## 作る順番の考え方

外部キーは「参照先のテーブル」が先にないと作れないため、**参照されるテーブルから順に** 作る。

1. 何も参照しないテーブル（users・マスタ）
2. 1 を参照するテーブル（recruitments・posts など）
3. 2 を参照するテーブル（recruitment_user）

## マイグレーション一覧

| 順番 | マイグレーション | 作るテーブル | 参照するテーブル | 優先度 | 作る時期 |
|------|------------------|-------------|-----------------|--------|---------|
| 0 | Breeze に含まれるもの | users / password_reset_tokens / sessions / cache / jobs | - | Must | Week 22 |
| 1 | add_profile_columns_to_users_table | users にカラム追加 | - | Must | Week 22 |
| 2 | create_categories_table | categories | - | Must | Week 22 |
| 3 | create_works_table | works | - | Must | Week 22 |
| 4 | create_prefectures_table | prefectures | - | Must | Week 22 |
| 5 | create_recruitments_table | recruitments | users, works, categories, prefectures | Must | Week 22 |
| 6 | create_recruitment_user_table | recruitment_user | recruitments, users | Must | Week 22〜23 |
| 7 | create_user_work_table | user_work | users, works | Should | Week 23 |
| 8 | create_posts_table | posts | users, categories | Should | Week 23 |
| 9 | create_follows_table | follows | users | Could | ブラッシュアップ4（12/22）で作った |
| 10 | create_reports_table | reports | users | Could | Week 24（余裕があれば） |
| 11 | create_official_infos_table | official_infos | works | Could | Week 24（余裕があれば） |
| 12 | create_contacts_table | contacts | users | Could | Week 24（余裕があれば） |

※ 0 は Laravel・Breeze が最初から用意するマイグレーション。cache・jobs などのテーブルも一緒に作られる

### ブラッシュアップで追加したマイグレーション

本番にデプロイした後なので、作成済みのマイグレーションは書き換えず、新しいマイグレーションを追加する。

| マイグレーション | 内容 | Issue | 作った時期 |
|------------------|------|-------|-----------|
| add_gender_and_x_username_to_users_table | users に gender・x_username を追加 | #10 | ブラッシュアップ1（12/16） |
| add_status_to_recruitment_user_table | recruitment_user に status を追加 | #11 | ブラッシュアップ1（12/16） |
| create_notifications_table | notifications を作る（`make:notifications-table`） | #32 | ブラッシュアップ1（12/17） |
| create_candidate_dates_table | candidate_dates を作り、今ある募集の event_at を候補1つとしてコピーする | #33 | ブラッシュアップ2（12/19） |
| create_candidate_date_user_table | candidate_date_user（〇×）を作る | #33 | ブラッシュアップ2（12/19） |
| add_date_decided_at_to_recruitments_table | recruitments に date_decided_at を追加 | #33 | ブラッシュアップ2（12/19） |
| add_closed_at_to_recruitments_table | recruitments に closed_at を追加し、日程が決まっている募集は締め切りにする | #34 | ブラッシュアップ2（12/19） |
| create_messages_table | messages（募集ごとのメッセージ）を作る | #35 | ブラッシュアップ3（12/19） |
| create_blocks_table | blocks（ブロック）を作る | #16 | ブラッシュアップ3（12/19） |
| create_reports_table | reports（通報）を作る | #16 | ブラッシュアップ3（12/20） |
| add_conditions_to_recruitments_table | recruitments に target_gender・min_age・max_age を追加 | #37 | ブラッシュアップ4（12/21） |
| create_bookmarks_table | bookmarks（行きたいかも）を作る | #38 | ブラッシュアップ4（12/21） |
| create_follows_table | follows（フォロー）を作る。形は「9. create_follows_table」のまま | #15 | ブラッシュアップ4（12/22） |
| add_friends_only_to_recruitments_table | recruitments に friends_only（公開範囲）を追加 | #15 | ブラッシュアップ4（12/22） |
| create_user_work_table | user_work（推しの作品）を作る。形は「7. create_user_work_table」のまま | #12 | ブラッシュアップ6（12/23） |
| add_notify_to_user_work_table | user_work に notify（新しい募集を知らせるか）を追加 | #57 | ブラッシュアップ6（12/26） |
| add_meeting_note_to_recruitments_table | recruitments に待ち合わせメモ（meeting_at・meeting_place・meeting_note・更新した日時と人）を追加 | #58 | ブラッシュアップ6（12/26） |

```php
Schema::table('users', function (Blueprint $table) {
    // 今いるユーザーは選んでいないので、最初は「答えない」にする
    $table->string('gender', 20)->default('no_answer')->after('bio');
    $table->string('x_username', 15)->nullable()->after('gender');
});

Schema::table('recruitment_user', function (Blueprint $table) {
    // 今ある「行きたい！」はまだ返事をしていないので、最初は「返事待ち」にする
    $table->string('status', 20)->default('pending')->after('user_id');
});

Schema::create('notifications', function (Blueprint $table) {
    $table->uuid('id')->primary();
    $table->string('type');
    $table->morphs('notifiable'); // notifiable_type と notifiable_id
    $table->text('data');
    $table->timestamp('read_at')->nullable();
    $table->timestamps();
});

Schema::create('candidate_dates', function (Blueprint $table) {
    $table->id();
    $table->foreignId('recruitment_id')->constrained()->cascadeOnDelete();
    $table->dateTime('starts_at');
    $table->timestamps();
    $table->unique(['recruitment_id', 'starts_at']);
    $table->index('starts_at');
});
// 今ある募集は、event_at を候補1つとしてコピーする
DB::table('candidate_dates')->insertUsing(
    ['recruitment_id', 'starts_at', 'created_at', 'updated_at'],
    DB::table('recruitments')->select('id', 'event_at', 'created_at', 'updated_at'),
);

Schema::create('candidate_date_user', function (Blueprint $table) {
    $table->id();
    $table->foreignId('candidate_date_id')->constrained()->cascadeOnDelete();
    $table->foreignId('user_id')->constrained()->cascadeOnDelete();
    $table->boolean('is_available');
    $table->timestamps();
    $table->unique(['candidate_date_id', 'user_id']);
});

Schema::table('recruitments', function (Blueprint $table) {
    $table->timestamp('date_decided_at')->nullable()->after('event_at');
});

Schema::table('recruitments', function (Blueprint $table) {
    $table->timestamp('closed_at')->nullable()->after('date_decided_at');
});
// このカラムができる前に日程が決まった募集は、締め切りにする
DB::table('recruitments')->whereNotNull('date_decided_at')->update(['closed_at' => DB::raw('date_decided_at')]);

Schema::table('recruitments', function (Blueprint $table) {
    $table->string('target_gender')->nullable()->after('capacity');
    $table->unsignedTinyInteger('min_age')->nullable()->after('target_gender');
    $table->unsignedTinyInteger('max_age')->nullable()->after('min_age');
});

Schema::table('recruitments', function (Blueprint $table) {
    $table->boolean('friends_only')->default(false)->after('max_age'); // 今ある募集は「全員」のまま
});

Schema::create('bookmarks', function (Blueprint $table) {
    $table->id();
    $table->foreignId('user_id')->constrained()->cascadeOnDelete();
    $table->foreignId('recruitment_id')->constrained()->cascadeOnDelete();
    $table->timestamps();
    $table->unique(['user_id', 'recruitment_id']);
});

Schema::create('messages', function (Blueprint $table) {
    $table->id();
    $table->foreignId('recruitment_id')->constrained()->cascadeOnDelete();
    $table->foreignId('user_id')->constrained()->cascadeOnDelete();
    $table->text('body');
    $table->timestamps();
    $table->index(['recruitment_id', 'created_at']);
});

Schema::create('blocks', function (Blueprint $table) {
    $table->id();
    $table->foreignId('blocker_id')->constrained('users')->cascadeOnDelete();
    $table->foreignId('blocked_id')->constrained('users')->cascadeOnDelete();
    $table->timestamps();
    $table->unique(['blocker_id', 'blocked_id']);
});

// 証拠になるので、退会やメッセージの削除のあとも行を残す（nullOnDelete）
Schema::create('reports', function (Blueprint $table) {
    $table->id();
    $table->foreignId('reporter_id')->nullable()->constrained('users')->nullOnDelete();
    $table->foreignId('reported_id')->nullable()->constrained('users')->nullOnDelete();
    $table->string('reported_email');
    $table->string('category', 20);
    $table->text('reason')->nullable();
    $table->foreignId('message_id')->nullable()->constrained()->nullOnDelete();
    $table->text('message_body')->nullable();
    $table->timestamps();
    $table->index('reported_email');
});

Schema::table('user_work', function (Blueprint $table) {
    $table->boolean('notify')->default(false)->after('work_id'); // 最初は知らせない
});

Schema::table('recruitments', function (Blueprint $table) {
    $table->dateTime('meeting_at')->nullable();
    $table->string('meeting_place', 100)->nullable();
    $table->text('meeting_note')->nullable();
    $table->timestamp('meeting_note_updated_at')->nullable();
    // 直した人が退会しても、メモは残す
    $table->foreignId('meeting_note_updated_by')->nullable()->constrained('users')->nullOnDelete();
});
```

## 各マイグレーションの内容

### 1. add_profile_columns_to_users_table

```php
Schema::table('users', function (Blueprint $table) {
    $table->date('birthday')->after('password');
    $table->string('oshi_character', 50)->nullable()->after('birthday');
    $table->text('bio')->nullable()->after('oshi_character');
});
```

- Breeze の users マイグレーションは直接書き換えず、カラム追加用のマイグレーションを別に作る
- down() では、追加した3カラムを削除する

### 2〜4. マスタ（categories・works・prefectures）

```php
// categories（works は文字数を 100 にする）
Schema::create('categories', function (Blueprint $table) {
    $table->id();
    $table->string('name', 50)->unique();
    $table->timestamps();
});

// prefectures（id は JIS コードを入れるため自動採番にしない）
Schema::create('prefectures', function (Blueprint $table) {
    $table->unsignedBigInteger('id')->primary();
    $table->string('name', 10)->unique();
});
```

### 5. create_recruitments_table

```php
Schema::create('recruitments', function (Blueprint $table) {
    $table->id();
    $table->foreignId('user_id')->constrained()->cascadeOnDelete();
    $table->foreignId('work_id')->constrained()->restrictOnDelete();
    $table->foreignId('category_id')->constrained()->restrictOnDelete();
    $table->foreignId('prefecture_id')->constrained()->restrictOnDelete();
    $table->string('title', 50);
    $table->string('oshi_character', 50)->nullable();
    $table->boolean('allow_same_oshi')->default(true);
    $table->dateTime('event_at')->index();
    $table->unsignedTinyInteger('capacity');
    $table->text('description')->nullable();
    $table->string('image_path')->nullable();
    $table->timestamps();

    $table->index('created_at');
});
```

### 6. create_recruitment_user_table

```php
Schema::create('recruitment_user', function (Blueprint $table) {
    $table->id();
    $table->foreignId('recruitment_id')->constrained()->cascadeOnDelete();
    $table->foreignId('user_id')->constrained()->cascadeOnDelete();
    $table->timestamps();

    $table->unique(['recruitment_id', 'user_id']);
});
```

### 7. create_user_work_table

```php
Schema::create('user_work', function (Blueprint $table) {
    $table->id();
    $table->foreignId('user_id')->constrained()->cascadeOnDelete();
    $table->foreignId('work_id')->constrained()->cascadeOnDelete();
    $table->timestamps();

    $table->unique(['user_id', 'work_id']);
});
```

### 8. create_posts_table

```php
Schema::create('posts', function (Blueprint $table) {
    $table->id();
    $table->foreignId('user_id')->constrained()->cascadeOnDelete();
    $table->foreignId('category_id')->constrained()->restrictOnDelete();
    $table->text('body');
    $table->string('image_path')->nullable();
    $table->timestamps();

    $table->index('created_at');
});
```

### 9. create_follows_table

```php
Schema::create('follows', function (Blueprint $table) {
    $table->id();
    // カラム名が user_id ではないため、参照先のテーブルを明示する
    $table->foreignId('follower_id')->constrained('users')->cascadeOnDelete();
    $table->foreignId('followed_id')->constrained('users')->cascadeOnDelete();
    $table->timestamps();

    $table->unique(['follower_id', 'followed_id']);
});
```

### 10. create_reports_table

```php
Schema::create('reports', function (Blueprint $table) {
    $table->id();
    $table->foreignId('reporter_id')->nullable()->constrained('users')->nullOnDelete();
    $table->foreignId('reported_id')->nullable()->constrained('users')->nullOnDelete();
    $table->string('reported_email')->index();
    $table->text('reason');
    $table->timestamps();
});
```

### 11. create_official_infos_table

```php
Schema::create('official_infos', function (Blueprint $table) {
    $table->id();
    $table->foreignId('work_id')->constrained()->restrictOnDelete();
    $table->string('title', 100);
    $table->string('url');
    $table->date('start_date');
    $table->date('end_date')->index();
    $table->timestamps();
});
```

### 12. create_contacts_table

```php
Schema::create('contacts', function (Blueprint $table) {
    $table->id();
    $table->foreignId('user_id')->constrained()->cascadeOnDelete();
    $table->string('work_name', 100);
    $table->text('body')->nullable();
    $table->string('status', 20)->default('未対応')->index();
    $table->timestamps();
});
```

## Seeder の計画

| Seeder | 内容 | 本番でも実行するか |
|--------|------|-------------------|
| CategorySeeder | カテゴリ5件（コラボカフェ／写真撮影／ライブ・イベント／グッズ／その他） | する |
| PrefectureSeeder | 47都道府県（id は JIS コード） | する |
| WorkSeeder | 作品の初期データ21件（下の「作品の初期データ」） | する |
| OfficialInfoSeeder | 公式情報（F-12）。管理者画面の代わりに、運営者が情報を書き足して実行する | する |
| UserSeeder など | 動作確認用のテストユーザー・募集・投稿（Factory を使う） | しない（開発環境だけ） |

- マスタの Seeder は `updateOrCreate` で書き、何回実行しても重複しないようにする
- 本番では `php artisan db:seed --class=...` でマスタの Seeder だけ実行する

### 作品の初期データ（WorkSeeder、Week 21 で決定）

コラボカフェやイベントが多く、一緒に行く仲間を探す人が多い作品を選んだ。正式な表記は、Seeder を書くときに公式サイトで確認する。

| ジャンル | 作品 |
|---|---|
| アニメ・漫画（10） | 呪術廻戦／鬼滅の刃／ONE PIECE／名探偵コナン／ハイキュー!!／ブルーロック／【推しの子】／SPY×FAMILY／葬送のフリーレン／文豪ストレイドッグス |
| ゲーム（5） | あんさんぶるスターズ!!／ツイステッドワンダーランド／プロジェクトセカイ／刀剣乱舞／ヒプノシスマイク |
| キャラクター（3） | ちいかわ／サンリオキャラクターズ／すみっコぐらし |
| VTuber（2） | にじさんじ／ホロライブ |
| その他（1） | その他 |

- 「その他」は、一覧にない作品が推しの人でも募集を作れるようにするため。選んだ人には、推しキャラの欄に作品名も書いてもらう（作成画面に案内を表示する）
- 作品を後から追加すると「その他」より id が大きくなるため、id 順ではなく、選択肢を表示するときに「その他」だけを最後に並べる
- 「その他」で多かった作品や、お問い合わせ（F-13）で依頼された作品は、WorkSeeder に書き足して追加する

## 注意点

- 外部キーの順番を間違えると `migrate` が失敗するため、ファイル名の日時（マイグレーションの実行順）が上の表の順番になるように作る
- 本番にデプロイした後は、作成済みのマイグレーションを書き換えない。変更は新しいマイグレーションを追加して行う
- Could のテーブル（follows・reports・official_infos・contacts）は、作らないことになった場合はマイグレーションも作らない
