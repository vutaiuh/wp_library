#!/bin/bash
set -e

mkdir -p /var/log/supervisor

# Gọi đúng cách với argument
/usr/local/bin/docker-entrypoint.sh apache2-foreground &
APACHE_PID=$!

# Đợi wordpress setup xong (wp-config, db...)
sleep 8

# Kill apache tạm, supervisor sẽ restart lại
kill $APACHE_PID 2>/dev/null || true
sleep 2

exec /usr/bin/supervisord -n -c /etc/supervisor/supervisord.conf