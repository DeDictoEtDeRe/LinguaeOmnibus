FROM node:22-bookworm-slim AS frontend-build

WORKDIR /workspace/frontend
COPY frontend/package.json frontend/package-lock.json ./
RUN npm ci
COPY frontend/ ./
RUN npm run build

FROM debian:trixie-slim AS app-files

WORKDIR /srv/linguaeomnibus
COPY backend/ ./backend/
COPY --from=frontend-build /workspace/frontend/dist/ ./backend/public/

FROM php:8.5-fpm AS php-fpm

WORKDIR /srv/linguaeomnibus
COPY --from=app-files /srv/linguaeomnibus/backend/ ./backend/
RUN apt-get update \
    && apt-get install --no-install-recommends --yes libsqlite3-dev \
    && docker-php-ext-install pdo_sqlite \
    && rm -rf /var/lib/apt/lists/* \
    && mkdir -p /var/lib/linguaeomnibus \
    && chown www-data:www-data /var/lib/linguaeomnibus
ENV LINGUAEOMNIBUS_DB_PATH=/var/lib/linguaeomnibus/linguaeomnibus.sqlite
RUN rm -f /usr/local/etc/php-fpm.d/www.conf
COPY deploy/container/php-fpm.conf /usr/local/etc/php-fpm.d/zz-linguaomnibus.conf
RUN php-fpm -tt
CMD ["sh", "-c", "php backend/bin/migrate.php && chown -R www-data:www-data /var/lib/linguaeomnibus && exec php-fpm -F"]

FROM debian:trixie-slim AS lighttpd

RUN apt-get update \
    && apt-get install --no-install-recommends --yes lighttpd \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /srv/linguaeomnibus
COPY --from=app-files /srv/linguaeomnibus/backend/public/ ./backend/public/
COPY deploy/container/lighttpd.conf /etc/lighttpd/lighttpd.conf
RUN sed 's/"host" => "php-fpm"/"host" => "127.0.0.1"/' \
        /etc/lighttpd/lighttpd.conf > /tmp/lighttpd-build-check.conf \
    && lighttpd -tt -f /tmp/lighttpd-build-check.conf

USER www-data
EXPOSE 8080
CMD ["/usr/sbin/lighttpd", "-D", "-f", "/etc/lighttpd/lighttpd.conf"]
