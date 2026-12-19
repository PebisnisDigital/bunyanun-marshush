FROM php:8.4-apache
RUN docker-php-ext-install pdo_mysql && a2enmod rewrite headers
COPY v3/ /var/www/html/v3/
COPY donasi/ /var/www/html/donasi/
COPY railway-php/donations.php /var/www/html/api/donations.php
COPY railway-php/health.php /var/www/html/health.php
COPY railway-php/database.php railway-php/schema.sql /opt/bunyanun/
COPY railway-php/bootstrap.php /opt/bunyanun/bootstrap.php
COPY railway-php/routes.conf /etc/apache2/conf-enabled/bunyanun.conf
COPY railway-php/start.sh /usr/local/bin/bunyanun-start
RUN chmod 755 /usr/local/bin/bunyanun-start
EXPOSE 80
CMD ["/usr/local/bin/bunyanun-start"]
