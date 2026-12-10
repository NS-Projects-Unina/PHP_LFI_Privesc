#!/bin/sh
set -e

if [ "$HARDENED" = "1" ]; then
    chown root:root /opt/maintenance/backup.sh
    chmod 0755 /opt/maintenance/backup.sh
    cat > /usr/local/etc/php/conf.d/zz-hardening.ini <<'INI'
session.cookie_httponly = 1
session.cookie_samesite = Lax
INI
else
    chmod 0777 /opt/maintenance/backup.sh
    rm -f /usr/local/etc/php/conf.d/zz-hardening.ini
fi

service cron start

exec apache2-foreground
