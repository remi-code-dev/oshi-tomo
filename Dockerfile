# 本番用の Dockerfile（開発用は docker/php/Dockerfile）
# Week 16（ブログアプリ）の Dockerfile をもとに作った
# ビルドのコンテキストはリポジトリ直下なので、Laravel のファイルは src/ を付けてコピーする

# ===== 箱A：PHP の部品（vendor）を作る =====
FROM composer:latest AS composer-builder
WORKDIR /app
# 買い物リストだけ先に入れる（変わっていなければキャッシュが使われる）
COPY src/composer.json src/composer.lock ./
RUN composer install --no-dev --optimize-autoloader --no-scripts

# ===== 箱C：画面の CSS・JS（public/build）を作る =====
FROM node:20 AS node-builder
WORKDIR /app
COPY src/package*.json ./
RUN npm ci
COPY src/resources ./resources
# Vite・Tailwind・PostCSS の設定ファイル（ないと Breeze の画面の CSS が作られない）
COPY src/vite.config.js src/tailwind.config.js src/postcss.config.js ./
RUN npm run build

# ===== Nginx の箱：public/ とビルド済みの CSS・JS を入れておく =====
FROM nginx:alpine AS web
COPY src/public /var/www/html/public
COPY --from=node-builder /app/public/build /var/www/html/public/build

# ===== 箱B：アプリを動かす（最終イメージ） =====
FROM php:8.2-fpm-alpine
WORKDIR /var/www/html

# 必要なものだけ入れる（DB 接続 ＋ ヘルスチェック用の cgi-fcgi）
# php-fpm の ping 機能を有効にする（/ping に問い合わせると pong が返る）
RUN apk add --no-cache fcgi \
    && docker-php-ext-install pdo_mysql \
    && echo "ping.path = /ping" >> /usr/local/etc/php-fpm.d/zz-docker.conf

# アップロードの上限（開発用と同じ設定。ないと PHP の初期値 2MB になる）
COPY docker/php/php.ini /usr/local/etc/php/conf.d/uploads.ini

# 箱A・箱C で作った物と、自分のコードを入れる（持ち主は www-data）
COPY --chown=www-data:www-data --from=composer-builder /app/vendor ./vendor
COPY --chown=www-data:www-data src/ .
COPY --chown=www-data:www-data --from=node-builder /app/public/build ./public/build

# root ではなく、普通のユーザー（www-data）で動かす
USER www-data

# php-fpm（ポート9000）の /ping に問い合わせ、pong が返れば正常
HEALTHCHECK --interval=30s --timeout=3s --retries=3 \
  CMD SCRIPT_NAME=/ping SCRIPT_FILENAME=/ping REQUEST_METHOD=GET \
      cgi-fcgi -bind -connect 127.0.0.1:9000 | grep -q pong || exit 1

CMD ["php-fpm"]
