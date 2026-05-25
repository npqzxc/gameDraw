#!/bin/bash
set -e

echo "=== Starting MariaDB ==="
mkdir -p /var/run/mysqld
chown mysql:mysql /var/run/mysqld

if [ ! -d /var/lib/mysql/mysql ]; then
    echo "=== Initializing MariaDB data directory ==="
    mysql_install_db --user=mysql --datadir=/var/lib/mysql
fi

mysqld_safe --skip-networking=off --skip-grant-tables &
MYSQL_PID=$!

echo "=== Waiting for MariaDB to be ready ==="
for i in $(seq 1 30); do
    if mysqladmin ping --silent 2>/dev/null; then
        echo "MariaDB is ready!"
        break
    fi
    echo "Waiting for MariaDB... ($i/30)"
    sleep 1
done

if [ ! -f /var/lib/mysql/.initialized ]; then
    echo "=== Initializing database ==="
    mysql < /app/sql/init.sql
    mysql -e "FLUSH PRIVILEGES; ALTER USER 'root'@'localhost' IDENTIFIED BY 'rootpassword'; CREATE USER IF NOT EXISTS 'lottery'@'localhost' IDENTIFIED BY 'lotterypass'; GRANT ALL PRIVILEGES ON wordpress.* TO 'lottery'@'localhost'; FLUSH PRIVILEGES;"
    touch /var/lib/mysql/.initialized
    echo "Database initialized successfully!"
else
    echo "Database already initialized, skipping..."
fi

mysqladmin -u root -prootpassword shutdown 2>/dev/null || true
sleep 2

echo "=== Restarting MariaDB with normal auth ==="
mysqld_safe --skip-networking=off &
MYSQL_PID=$!

echo "=== Waiting for MariaDB to be ready ==="
for i in $(seq 1 30); do
    if mysqladmin ping -u root -prootpassword --silent 2>/dev/null; then
        echo "MariaDB is ready!"
        break
    fi
    echo "Waiting for MariaDB... ($i/30)"
    sleep 1
done

echo "=== Setting environment variables ==="
export DB_HOST=localhost
export DB_NAME=wordpress
export DB_USER=lottery
export DB_PASS=lotterypass

echo "=== Configuring Apache DocumentRoot ==="
cat > /etc/apache2/sites-available/000-default.conf <<EOF
<VirtualHost *:80>
    DocumentRoot /app
    <Directory /app>
        Options Indexes FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>
    ErrorLog \${APACHE_LOG_DIR}/error.log
    CustomLog \${APACHE_LOG_DIR}/access.log combined
</VirtualHost>
EOF

echo "=== Starting Apache ==="
apachectl start

echo "=== All services started ==="
echo "  - MariaDB: running (PID: $MYSQL_PID)"
echo "  - Apache: running on port 80"
echo "  - Lottery App: http://localhost/public/index.php"
echo "  - Admin Panel: http://localhost/admin/index.php"

wait $MYSQL_PID
