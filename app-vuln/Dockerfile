# ⚠️ INTENTIONALLY UN-HARDENED image — Task 3 IaC/Dockerfile scan target.
# Issues planted on purpose (Trivy config / hadolint will flag):
#   - runs as root (no USER directive)
#   - no pinned digest
#   - broad COPY, dev tooling left in image
FROM php:8.2-apache

# pdo_sqlite for the app's data store
RUN apt-get update && apt-get install -y --no-install-recommends \
        iputils-ping libsqlite3-dev curl \
    && docker-php-ext-install pdo pdo_sqlite \
    && rm -rf /var/lib/apt/lists/*

# composer (kept in final image — bloat/attack surface, flagged intentionally)
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
COPY . /var/www/html
RUN composer install --no-dev --ignore-platform-reqs --no-audit || true

# serve app/public as docroot
RUN sed -ri 's!/var/www/html!/var/www/html/public!g' \
        /etc/apache2/sites-available/000-default.conf /etc/apache2/apache2.conf

# make sqlite db path writable
RUN chmod 0777 /tmp

HEALTHCHECK --interval=10s --timeout=3s CMD curl -f http://localhost/health.php || exit 1

EXPOSE 80
# NOTE: no USER directive -> container runs as root (VULN, fixed via securityContext in Task 2)
