FROM ghcr.io/astro-masters/symfony-rr:8.5-prod@sha256:c89b01a103234baf68fc85d0280841b4a477aa3d07a7304bb75a7f20630e199a

RUN php -r 'if (PHP_VERSION_ID < 80512) { fwrite(STDERR, "Требуется PHP 8.5.12 или новее\n"); exit(1); }'

WORKDIR /var/www/api
USER root
RUN chown app:app /var/www/api
USER app

COPY --chown=app:app composer.json composer.lock symfony.lock ./
COPY --chown=app:app packages ./packages

RUN composer install --no-dev --no-scripts --prefer-dist --no-progress --no-interaction

COPY --chown=app:app . .

RUN touch .env \
    && mkdir -p var/cache var/log var/storage/default config/jwt \
    && composer dump-autoload --no-dev --optimize --classmap-authoritative

CMD ["rr", "serve", "-c", ".rr.prod.yaml"]
