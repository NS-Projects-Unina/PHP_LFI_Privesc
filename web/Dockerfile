FROM php:8.5-apache

RUN docker-php-ext-install pdo_mysql

RUN apt-get update && apt-get install -y --no-install-recommends cron \
    && rm -rf /var/lib/apt/lists/*

COPY src/ /var/www/html/

COPY config/php.ini /usr/local/etc/php/conf.d/zz-lab.ini

RUN rm -f /var/log/apache2/access.log \
    && touch /var/log/apache2/access.log \
    && chmod 0644 /var/log/apache2/access.log

RUN echo "flag{ImUser} Hint: Check /opt/maintenance, it may help in root flag retrieval" > /home/user.txt \
    && chown www-data:www-data /home/user.txt \
    && chmod 400 /home/user.txt

RUN echo "flag{ImRoot}" > /root/root.txt \
    && chmod 400 /root/root.txt

COPY cron/backup.sh /opt/maintenance/backup.sh
COPY cron/lab-cron /etc/cron.d/lab-cron
RUN chmod 0644 /etc/cron.d/lab-cron

COPY cron/entrypoint.sh /usr/local/bin/lab-entrypoint.sh
RUN chmod 0755 /usr/local/bin/lab-entrypoint.sh
ENTRYPOINT ["lab-entrypoint.sh"]

EXPOSE 80
