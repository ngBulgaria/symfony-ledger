FROM dunglas/frankenphp:1-php8.4

# install-php-extensions ships with the base image and also installs the system libraries each extension needs.
RUN install-php-extensions intl opcache pdo_mysql zip

# Development settings: show all errors.
RUN cp "$PHP_INI_DIR/php.ini-development" "$PHP_INI_DIR/php.ini"

# Take only the Composer binary from the official Composer image.
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

# Run as the host user, so files created in the mounted code aren't owned by root.
# --non-unique: the host's IDs may already be taken inside the image.
ARG HOST_UID=1000
ARG HOST_GID=1000
RUN groupadd --non-unique --gid "$HOST_GID" app \
    && useradd --non-unique --uid "$HOST_UID" --gid "$HOST_GID" --create-home app \
    && chown -R app:app /data/caddy /config/caddy

USER app
