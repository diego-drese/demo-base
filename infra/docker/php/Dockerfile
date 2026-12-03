# Imagem PHP de desenvolvimento da API: mesma base FrankenPHP da produção (PHP 8.4), como no allux e no seadv2.
FROM dunglas/frankenphp:1-php8.4-alpine

ARG UID=1000
ARG GID=1000

# gd + exif: foto do usuário (ADR-005). mysql-client + mariadb-connector-c: mysqldump do backup (ADR-012).
# tini: init como PID 1, recolhe processos órfãos (zumbis) do agendador e do Horizon (ver ARQUITETURA, "Containers").
RUN install-php-extensions pdo_mysql intl zip bcmath pcntl opcache redis gd exif \
    && apk add --no-cache git unzip curl mysql-client mariadb-connector-c libcap tini \
    && setcap -r /usr/local/bin/frankenphp

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY php.ini /usr/local/etc/php/conf.d/zz-demo-base.ini

ENV XDG_CONFIG_HOME=/tmp/caddy-config XDG_DATA_HOME=/tmp/caddy-data \
    DB_DUMP_EXTRA_OPTIONS=--skip-ssl-verify-server-cert

WORKDIR /var/www/api
USER ${UID}:${GID}

# tini como PID 1 na frente do entrypoint da imagem base. Trocar o ENTRYPOINT zera o CMD herdado: o CMD fica logo abaixo.
ENTRYPOINT ["/sbin/tini", "--", "docker-php-entrypoint"]

# Modo clássico (sem worker) no dev: recarrega o código a cada requisição.
CMD ["frankenphp", "php-server", "--listen", ":8000", "--root", "public"]
