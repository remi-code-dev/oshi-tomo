# oshi-tomo

推し活のおでかけ仲間を安心して見つけるためのアプリです。
コラボカフェや写真撮影の募集を投稿し、推しや好きな活動が合う人とつながれます。

## 誰のためのアプリか

- **募集する人**：コラボカフェに行きたいけど、周りに同じ推しの友達がいない人
- **募集を探す人**：同じ推しの人と出かけたいけど、知らない人に DM を送るのが苦手な人

くわしくは [要件定義書のペルソナ](docs/requirements.md) を参照してください。

## 主な機能（MVP：最初の提出 12/9 まで）

| 機能 | 内容 | 教材の必須の機能 |
|------|------|-----------------|
| 会員登録・ログイン | 18歳以上の人だけ登録できる | ログイン・ログアウト（Breeze） |
| 募集の投稿・一覧・詳細・編集・削除 | おでかけ・グッズ交換の募集 | 主要なデータの CRUD |
| 自分の募集だけ編集・削除 | 他の人の募集は 403 | 権限管理（Policy） |
| キーワード検索 | 推しキャラ・タイトルで募集を探す | 検索または絞り込み |
| 写真アップロード | 募集に写真を1枚付ける | 画像アップロード |
| 「行きたい！」ボタン | ページを再読み込みせずに参加希望を伝える | Ajax の操作 |

MVP の後に、プロフィール・絞り込み・本番環境へのデプロイ、そのあと Should・Could の機能（投稿・フォローなど）を作ります。

## 使用技術

| 分類 | 技術 |
|------|------|
| バックエンド | PHP 8.2 / Laravel 12 / Laravel Breeze / MySQL 8.4 |
| フロントエンド | Blade / Tailwind CSS / Alpine.js |
| インフラ | Docker（開発）/ AWS：EC2 + Docker + RDS（本番） |
| 開発ツール | GitHub Actions / PHPUnit / PHPStan / Figma / Claude Code |

選んだ理由は [技術選定資料](docs/06_tech-stack.md) を参照してください。

## スケジュール

| 期間 | 内容 |
|------|------|
| 11/20〜11/27（Week 18〜21） | 要件定義・設計・スプリント計画 |
| 11/28〜12/9（Week 22〜24） | 実装（MVP） |
| 12/9 | 最初の提出 |
| 12/10〜 | 残りの機能・本番環境へのデプロイ |

## ドキュメント

| ドキュメント | 内容 |
|-------------|------|
| [要件定義書](docs/requirements.md) | ペルソナ・MVP・ユーザーストーリー・機能要件・非機能要件 |
| [設計書の概要](docs/00_overview.md) | 設計書の一覧と、設計で決めたこと |
| [画面設計](docs/01_screen-design/figma.md) | Figma のワイヤーフレーム（6画面）・画面遷移図 |
| [DB設計](docs/02_database-design/table-definitions.md) | テーブル定義（12テーブル）・[ER図](docs/02_database-design/er-diagram.md) |
| [ルーティング設計](docs/03_routing-design/routing.md) | 画面と URL・HTTP メソッドの一覧、Policy・Ajax のルート |
| [見積もり](docs/04_estimation/workload.md) | 機能別の工数・[スケジュール](docs/04_estimation/schedule.md) |
| [インフラ構成図](docs/05_infrastructure/infrastructure.md) | 本番（AWS）と開発（Docker）の構成 |
| [技術選定資料](docs/06_tech-stack.md) | 使用技術とデプロイ先の選定理由 |
| [スプリント計画](docs/sprint-plan.md) | 3週間のスプリントと日別の計画 |
| [見積書](docs/estimate.md) | 架空のクライアント向けの見積書 |

## リンク

- 画面設計（Figma）：[oshi-tomo 画面設計](https://www.figma.com/design/Tku4M3QKBPlf8cIJ8SJPN7/oshi-tomo-%E7%94%BB%E9%9D%A2%E8%A8%AD%E8%A8%88?node-id=14-602&t=ytfOgcBFLJ78UEjM-1)
- タスク管理（GitHub Projects）：[oshi-tomo のボード](https://github.com/users/remi-code-dev/projects/1)

## 開発環境の起動手順

Docker Desktop・Git・Node.js が入っている前提です。

### 1. clone して Docker 用の .env を作る

```bash
git clone https://github.com/remi-code-dev/oshi-tomo.git
cd oshi-tomo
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
