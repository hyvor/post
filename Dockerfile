###################################################
# Alias for deppendencies
FROM node:24.9.0 AS node
FROM composer:2.8.8 AS composer
FROM dunglas/frankenphp:1.14.2-php8.5.14 AS frankenphp

###################################################
################  FRONTEND STAGES  ################
###################################################

###################################################
FROM node AS frontend-base
WORKDIR /app/frontend
# install dependencies
COPY frontend/package.json frontend/package-lock.json \
    frontend/vite.config.ts \
    frontend/.prettierrc frontend/.prettierignore \
    frontend/tsconfig.json /app/frontend/
# copy code
COPY frontend/src /app/frontend/src
COPY frontend/static /app/frontend/static
COPY shared /app/shared

###################################################
FROM frontend-base AS frontend-dev
COPY docs /app/docs
RUN npm ci
CMD ["npm", "run", "dev"]

###################################################
FROM frontend-base AS frontend-prod
# build the frontend (docs removed)
RUN  rm -rf "src/routes/(docs)" \
    && npm ci \
    && npm run build \
    && find . -maxdepth 1 -not -name build -not -name . -exec rm -rf {} \;



###################################################
################  ARCHIVE STAGES  ################
###################################################

###################################################
FROM node AS archive-base
WORKDIR /app/archive
# install dependencies
COPY archive/package.json archive/package-lock.json \
    archive/vite.config.ts \
    archive/.prettierrc archive/.prettierignore \
    archive/tsconfig.json /app/archive/
# copy code
COPY archive/src /app/archive/src
COPY archive/static /app/archive/static
COPY shared /app/shared

###################################################
FROM archive-base AS archive-dev
COPY archive/.env /app/archive/
RUN npm ci
CMD ["npm", "run", "dev"]

###################################################
FROM archive-base AS archive-prod
# build the archive
RUN  npm ci \
    && npm run build \
    && find . -maxdepth 1 \
        -not -name build \
        -not -name node_modules \
        -not -name package.json \
        -not -name . \
        -exec rm -rf {} \;



###################################################
################  EMBED STAGES  ################
###################################################

###################################################
FROM node AS embed-base
WORKDIR /app/embed
# install dependencies
COPY embed/package.json embed/package-lock.json \
    embed/vite.config.ts \
    embed/tsconfig.json \
    embed/tsconfig.app.json \
    embed/tsconfig.node.json \
    embed/.prettierrc embed/.prettierignore \
    /app/embed/

COPY embed/src /app/embed/src

###################################################
FROM embed-base AS embed-dev
EXPOSE 80
RUN npm ci
CMD ["npm", "run", "dev"]

###################################################
FROM embed-base AS embed-prod
# build the embed
RUN  npm ci \
    && npm run build \
    && find . -maxdepth 1 -not -name dist -not -name . -exec rm -rf {} \;



###################################################
################  BACKEND STAGES  #################
###################################################

###################################################
FROM frankenphp AS backend-base

WORKDIR /app/backend

# install php and dependencies
COPY --from=composer /usr/bin/composer /usr/local/bin/composer
RUN install-php-extensions zip intl pdo_pgsql opcache apcu
RUN apt update && apt install -y supervisor


###################################################
FROM backend-base AS backend-dev
# pcov for coverage
RUN install-php-extensions pcov
COPY backend/composer.json backend/composer.lock /app/backend/
RUN composer install --no-interaction
# set up code and install composer packages
COPY backend /app/backend/
COPY shared /app/shared/

COPY meta/image/dev/Caddyfile.dev /etc/caddy/Caddyfile
COPY meta/image/dev/supervisord.dev.conf /etc/supervisor/conf.d/supervisord.conf
COPY meta/image/dev/php.dev.ini /usr/local/etc/php/conf.d/app.ini
COPY meta/image/dev/run.dev /app/run
CMD ["sh", "/app/run"]

###################################################
FROM backend-base AS final

ENV APP_ENV=prod
ENV APP_DEBUG=0

# supervisor
# nodejs for archive
RUN apt update \
    && curl -fsSL https://deb.nodesource.com/setup_22.x | bash - \
    && apt install -y nodejs

COPY backend /app/backend
COPY shared /app/shared

RUN composer install --no-cache --prefer-dist --no-dev --no-scripts --no-progress

# Copy Frontend, Embed and Archive builds
COPY --from=frontend-prod /app/frontend/build /app/static
COPY --from=embed-prod /app/embed/dist /app/static/form
COPY --from=archive-prod /app/archive/ /app/archive
# publish bundle assets (e.g. messenger monitor UI) to /app/static/bundles
RUN php bin/console assets:install /app/static --no-debug

COPY meta/image/prod/Caddyfile.prod /etc/caddy/Caddyfile
COPY meta/image/prod/supervisord.conf /etc/supervisor/conf.d/supervisord.conf
COPY meta/image/prod/php.prod.ini /usr/local/etc/php/conf.d/app.ini
COPY meta/image/prod/run.prod /app/run

EXPOSE 80
CMD ["sh", "/app/run"]
