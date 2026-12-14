#!/bin/sh
set -e
# Create or update the database schema, then start Apache.
php /var/www/html/bin/migrate.php
exec "$@"
