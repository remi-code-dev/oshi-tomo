# oshi-tomo

## 📝 プロジェクト概要

推し活のおでかけ仲間を安心して見つけるためのアプリです。
コラボカフェや写真撮影の募集を投稿し、推しや好きな活動が合う人とつながれます。

**公開URL:** https://oshi-tomo.rabblog.com
**設計書:** [docs/](docs/) フォルダ（要件定義書・設計書・ルーティング設計）

### 誰のためのアプリか

- **募集する人**：コラボカフェに行きたいけど、周りに同じ推しの友達がいない人
- **募集を探す人**：同じ推しの人と出かけたいけど、知らない人に DM を送るのが苦手な人

くわしくは [要件定義書のペルソナ](docs/requirements.md) を参照してください。

## ✨ 主な機能

- ✅ 会員登録・ログイン・ログアウト（18歳以上の人だけ登録できる）
- ✅ 募集の投稿（タイトル・作品・推しキャラ・日時・エリア・写真など）・一覧表示・詳細表示
- ✅ 募集の編集・削除（Policy で自分の募集のみ。他の人の募集は 403）・前の募集をコピーして作る
- ✅ キーワード検索（作品名・推しキャラ・タイトル）と絞り込み（作品・カテゴリ・エリア・日付・募集した人の性別・年の差など）
- ✅ 写真のアップロード（1枚、5MB まで。撮った場所などの情報は消して保存する）
- ✅ 「行きたい！」ボタン（Ajax、ページを再読み込みしない）
- ✅ プロフィール（推しキャラ・自己紹介・性別など。X のユーザー名は、一緒に行く人にだけ見せる）
- ✅ 推しの作品の登録（5つまで。相手と同じ推しに印が付き、推しの作品の募集だけに絞り込める。🔔 を付けた作品は、新しい募集を通知で知らせる）
- ✅ 一緒に行く人を選ぶ（「行きたい！」を押した人を、承認・見送りにする）
- ✅ 日程を決める（候補を5つまで出し、〇× を付けてもらって決める）・募集の締め切り・空きができたら、もう一度募集する
- ✅ 募集の条件（性別・年齢の範囲。合わない人は「行きたい！」を押せない）
- ✅ 行きたいかも（気になる募集を保存して、あとで見返す。募集した人には知らせない）
- ✅ フォロー（お互いにフォローすると「友達」）と、友達だけに見せる募集
- ✅ プロフィールに、募集している日のカレンダー（日にちを押すと、その日の募集へ移動できる）
- ✅ メッセージ（募集した人と、承認された人だけのグループ）と、部屋の一番上に固定する待ち合わせメモ（日時・場所・目印。メンバーなら誰でも直せて、誰が直したかが出る）
- ✅ アプリ内の通知（承認・日程の決定・新しいメッセージ・待ち合わせメモの更新・推しの作品の新しい募集など）
- ✅ 安全のための機能（ブロック・通報・参加をやめる・会う前の注意・利用規約とプライバシーポリシー）
- ✅ 一覧・詳細はログインしなくても見られる（どんなアプリか、登録する前に分かるようにするため）

## 🛠 技術スタック

### バックエンド
- PHP 8.2
- Laravel 12.x（Laravel Breeze）
- MySQL 8.4

### フロントエンド
- Blade（Laravel テンプレート）
- Tailwind CSS
- Alpine.js

### インフラ
- Docker（開発環境：nginx・PHP-FPM・MySQL・phpMyAdmin・Mailpit）
- 本番環境：AWS（EC2 + Docker + RDS + GitHub Actions）
- 写真の保存先：EC2 のディスク（storage）

### 開発ツール
- Git / GitHub（Issue・Projects・Pull Request）
- GitHub Actions（PHP CS Fixer・PHPStan・PHPUnit、main へのマージで自動デプロイ）
- PHPUnit / PHPStan（Larastan）/ PHP CS Fixer
- Laravel Debugbar（N+1 の確認）
- Figma（画面設計）
- Claude Code

選んだ理由は [技術選定資料](docs/06_tech-stack.md) を参照してください。

## 📦 セットアップ方法

Docker Desktop・Git・Node.js が入っている前提です。

### 1. clone して Docker 用の .env を作る

```bash
git clone https://github.com/remi-code-dev/oshi-tomo.git
cd oshi-tomo   # Laravel は src/、設計書は docs/ にある
cp .env.example .env
```

### 2. コンテナを起動する

```bash
docker compose up -d --build
```

### 3. Laravel の準備をする

```bash
docker compose exec app composer install
cp src/.env.example src/.env
```

src/.env の次の項目を書き換えます。

```
APP_NAME=oshi-tomo
APP_LOCALE=ja
APP_FAKER_LOCALE=ja_JP
DB_CONNECTION=mysql
DB_HOST=db
DB_PORT=3306
DB_DATABASE=oshi_tomo
DB_USERNAME=root
DB_PASSWORD=secret
```

続けて、次を実行します。

```bash
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate
docker compose exec app php artisan db:seed
docker compose exec app php artisan storage:link
docker compose exec app chown -R www-data:www-data storage bootstrap/cache
```

| コマンド | 必要な理由 |
|---------|-----------|
| `db:seed` | 作品・カテゴリ・エリアのデータを入れる。ないと募集の作成フォームで選べず、募集を作れない。開発用のテストユーザー（test@example.com／password）と、ダミーの募集30件も入る |
| `storage:link` | アップロードした写真を表示するため（public/storage → storage/app/public のリンクを作る） |

### 4. フロント（Vite）を起動する

app コンテナには Node.js が入っていないので、ホストPCで実行します。

```bash
cd src
npm install
npm run dev
```

### 5. ブラウザで開く

| URL | 内容 |
|-----|------|
| http://localhost | アプリ |
| http://localhost:8080 | phpMyAdmin |
| http://localhost:8025 | Mailpit（開発用のメール受信） |

### よく使うコマンド

| やりたいこと | コマンド |
|-------------|---------|
| テスト | `docker compose exec app php artisan test` |
| PHPStan | `docker compose exec app vendor/bin/phpstan analyse --memory-limit=1G` |
| PHP CS Fixer（自動で直す） | `docker compose exec app vendor/bin/php-cs-fixer fix` |
| コンテナを止める | `docker compose down` |

## 📸 スクリーンショット

スマートフォンで使うことを中心に作っています（PC では、スマートフォンの幅のまま中央に表示します）。

| 募集一覧 | キーワード検索 | 募集詳細（「行きたい！」） | 募集の編集 |
|:---:|:---:|:---:|:---:|
| <img src="docs/screenshots/index.png" width="200" alt="募集一覧"> | <img src="docs/screenshots/search.png" width="200" alt="キーワード検索"> | <img src="docs/screenshots/show.png" width="200" alt="募集詳細"> | <img src="docs/screenshots/edit.png" width="200" alt="募集の編集"> |

※ 写真は、いらすとやの ONE PIECE のイラスト（集英社の許可を得て掲載されているもの）を使っています。

## 💡 工夫した点

1. **セキュリティ対策**
   - CSRF 保護（フォームは `@csrf`、Ajax は `X-CSRF-TOKEN` ヘッダー）、XSS 対策（`{{ }}` でエスケープ）、SQL インジェクション対策（Eloquent・クエリビルダー）
   - 写真のバリデーション（画像のみ、5MB まで）。nginx・PHP の上限も合わせて設定した
   - アップロードした写真は GD で描き直してから保存し、撮った場所（GPS）などの EXIF を消す。向きの情報も消えるので、先に回転しておく
   - 編集・削除は、画面のボタンを隠すだけでなく、コントローラーで `authorize()` を使って守る
   - `user_id` はフォームから受け取らず、ログインしているユーザーから作る

2. **安心して使えるための工夫**
   - 18歳以上の人だけ登録できる（生年月日は外に出さない）
   - 募集は誰でも見られるため、「待ち合わせ場所の詳細（駅名・店名）は書かない」という注意書きを、募集の作成・編集画面に出す
   - 日時が過ぎた募集は、一覧に出さない
   - 連絡は X ではなくアプリの中でする（X の ID は一度見せると取り消せないため）
   - 年齢は見せない。年の差の絞り込みは「自分から3歳差まで」のように自分を基準にし、何度も絞り込んで相手の正確な年齢が分からないようにした
   - フォロワーの一覧と数は出さない。数で比べられる負担をなくし、誰とつながっているかも見せないため。「友達だけ」の募集は、見られない人には 404 にして、あることも知らせない
   - ブロックは、お互いに見えなくして、相手には知らせない。募集を直接開かれても「404」にして、ブロックされたと書かない
   - ブロックした人のメッセージは隠すが、押せば読める（集合場所の変更に気づけないと危ないため）
   - 通報されたメッセージは本文をコピーして残す（退会して証拠を消されないように）
   - 承認されたあとでも、締め切ったあとでも、参加をやめられる

3. **パフォーマンス**
   - N+1 問題の解決（`with()`・`withCount()`）。Debugbar で SQL の回数を確認した

4. **UI/UX**
   - Figma で画面設計をしてから作った
   - Tailwind CSS でスタイリング、カードは Blade コンポーネント（`x-recruitment-card`）
   - 「行きたい！」は Alpine.js と fetch で、ページを再読み込みせずに切り替わる（通信中は二重に押せない）
   - スマートフォンの幅に合わせた1列のレイアウト

5. **コード品質**
   - Policy で権限管理、FormRequest でバリデーションを分離
   - PHPUnit のテスト 196件（CRUD・権限・日程・メッセージ・ブロック・通報・認証など）
   - 同時に操作されても人数や通知がずれないように、承認・日程の決定・締め切りでは募集の行をロックする（トランザクションと `lockForUpdate()`）
   - GitHub Actions で、push のたびに PHP CS Fixer・PHPStan（レベル5）・PHPUnit を実行

## 🚀 今後の拡張予定

- [ ] X でログインする（#39）… 今回は見送り。X の API は 2026年2月に無料プランがなくなり、使った分だけ払う形（先にクレジットを買う）になったため。ログインのたびに料金がかかるので、メールアドレスでのログインだけにしている
- [ ] 推し活の記録を投稿する・見る（#13）
- [ ] 相手の年齢が自分と近いか知る（#14）
- [ ] 公式情報を見る（#17）
- [ ] 載せてほしい作品をお問い合わせで送る（#18）

タスクは [GitHub Projects のボード](https://github.com/users/remi-code-dev/projects/1) で管理しています。

## 📚 ドキュメント

| ドキュメント | 内容 |
|-------------|------|
| [要件定義書](docs/requirements.md) | ペルソナ・MVP・ユーザーストーリー・機能要件・非機能要件 |
| [設計書の概要](docs/00_overview.md) | 設計書の一覧と、設計で決めたこと |
| [画面設計](docs/01_screen-design/figma.md) | Figma のワイヤーフレーム（6画面）・画面遷移図 |
| [DB設計](docs/02_database-design/table-definitions.md) | テーブル定義（18テーブル）・[ER図](docs/02_database-design/er-diagram.md) |
| [ルーティング設計](docs/03_routing-design/routing.md) | 画面と URL・HTTP メソッドの一覧、Policy・Ajax のルート |
| [見積もり](docs/04_estimation/workload.md) | 機能別の工数・[スケジュール](docs/04_estimation/schedule.md) |
| [インフラ構成図](docs/05_infrastructure/infrastructure.md) | 本番（AWS）と開発（Docker）の構成 |
| [技術選定資料](docs/06_tech-stack.md) | 使用技術とデプロイ先の選定理由 |
| [スプリント計画](docs/sprint-plan.md) | 3週間のスプリントと日別の計画 |
| [見積書](docs/estimate.md) | 架空のクライアント向けの見積書 |

画面設計（Figma）：[oshi-tomo 画面設計](https://www.figma.com/design/Tku4M3QKBPlf8cIJ8SJPN7/oshi-tomo-%E7%94%BB%E9%9D%A2%E8%A8%AD%E8%A8%88?node-id=14-602&t=ytfOgcBFLJ78UEjM-1)

## 📝 学習記録

このプロジェクトは、techmeets の AI 駆動開発カリキュラム（6ヶ月）の集大成として作成しました。

### 習得した技術
- Laravel（MVC、認証、Eloquent ORM、Policy、FormRequest）
- Docker（コンテナ化、マルチステージビルド）
- Git / GitHub（バージョン管理、Issue・PR を使った開発の流れ）
- AWS（EC2、RDS、S3）
- CI/CD（GitHub Actions）
- テスト（PHPUnit）
- 設計（要件定義、Figma の画面設計、DB 設計、ルーティング設計）

## 👤 作成者

- GitHub: [@remi-code-dev](https://github.com/remi-code-dev)
