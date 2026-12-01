# Intentionally vulnerable image: local lab only, never expose it
FROM php:8.5-apache

RUN docker-php-ext-install pdo_mysql

RUN apt-get update && apt-get install -y --no-install-recommends cron \
    && rm -rf /var/lib/apt/lists/*

COPY src/ /var/www/html/

COPY config/php.ini /usr/local/etc/php/conf.d/zz-lab.ini

# access.log is a symlink to stdout in the base image: replace it with a real file for log poisoning
RUN rm -f /var/log/apache2/access.log \
    && touch /var/log/apache2/access.log \
    && chmod 0644 /var/log/apache2/access.log

COPY cron/backup.sh /opt/maintenance/backup.sh
COPY cron/lab-cron /etc/cron.d/lab-cron
RUN chmod 0644 /etc/cron.d/lab-cron

COPY cron/entrypoint.sh /usr/local/bin/lab-entrypoint.sh
RUN chmod 0755 /usr/local/bin/lab-entrypoint.sh
ENTRYPOINT ["lab-entrypoint.sh"]

EXPOSE 80
