#!/bin/sh
set -e

# Hardened: only root can edit the script. Otherwise it is world-writable (privesc path)
if [ "$HARDENED" = "1" ]; then
    chown root:root /opt/maintenance/backup.sh
    chmod 0755 /opt/maintenance/backup.sh
else
    chmod 0777 /opt/maintenance/backup.sh
fi

# Start cron, then hand PID 1 over to Apache
service cron start

exec apache2-foreground
