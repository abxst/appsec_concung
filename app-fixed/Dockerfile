# ✅ HARDENED image build. Fixes the Dockerfile misconfigs flagged on app-vuln.
#   - runs as non-root (USER www-data)
#   - listens on 8080 so no privileged port / no extra capability needed
#   - no composer binary shipped in the image (smaller attack surface).
#     composer.lock stays in the repo for SCA; the app doesn't use phpmailer at runtime.
# ponytail: pin base by digest in real prod (kept as tag here so the demo builds offline-ish)
FROM php:8.2-apache

RUN apt-get update && apt-get install -y --no-install-recommends \
        iputils-ping libsqlite3-dev curl \
    && docker-php-ext-install pdo pdo_sqlite \
    && rm -rf /var/lib/apt/lists/*

# serve app/public on port 8080 (non-privileged) so a non-root user can bind it
RUN sed -ri 's!/var/www/html!/var/www/html/public!g' \
        /etc/apache2/sites-available/000-default.conf /etc/apache2/apache2.conf \
    && sed -ri 's!Listen 80$!Listen 8080!' /etc/apache2/ports.conf \
    && sed -ri 's!:80>!:8080>!' /etc/apache2/sites-available/000-default.conf

WORKDIR /var/www/html
COPY . /var/www/html
RUN chown -R www-data:www-data /var/www/html && chmod 1777 /tmp

USER www-data
HEALTHCHECK --interval=10s --timeout=3s CMD curl -f http://localhost:8080/health.php || exit 1
EXPOSE 8080
