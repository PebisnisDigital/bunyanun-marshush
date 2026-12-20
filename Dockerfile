FROM php:8.4-apache
RUN docker-php-ext-install pdo_mysql && a2enmod rewrite headers
COPY v3/ /var/www/html/v3/
COPY donasi/ /var/www/html/donasi/
COPY railway-php/donations.php /var/www/html/api/donations.php
COPY railway-php/admin/ /var/www/html/admin/
COPY railway-php/tutorial-shots/ /opt/bunyanun/tutorial-shots/
COPY railway-php/content.php /var/www/html/api/content.php
COPY railway-php/article.php /var/www/html/article.php
COPY railway-php/home.php railway-php/program.php railway-php/program-media.php /var/www/html/
COPY railway-php/content-common.php railway-php/article-editor.php railway-php/google-seo*.php railway-php/admin-team*.php railway-php/payment-settings*.php railway-php/programs*.php railway-php/program-seed.php railway-php/home-settings*.php /opt/bunyanun/
COPY railway-php/apache-safe-log.conf /etc/apache2/conf-enabled/bunyanun-safe-log.conf
RUN sed -i 's/ combined$/ bunyanun_no_query/' /etc/apache2/sites-available/000-default.conf
COPY railway-php/article-media.php /var/www/html/article-media.php
RUN printf 'upload_max_filesize=3M\npost_max_size=4M\n' > /usr/local/etc/php/conf.d/bunyanun-article.ini
COPY railway-php/health.php /var/www/html/health.php
COPY railway-php/database.php railway-php/schema.sql /opt/bunyanun/
COPY railway-php/bootstrap.php /opt/bunyanun/bootstrap.php
COPY railway-php/routes.conf /etc/apache2/conf-enabled/bunyanun.conf
COPY railway-php/start.sh /usr/local/bin/bunyanun-start
RUN for file in /var/www/html/api/*.php /var/www/html/admin/*.php /var/www/html/*.php /opt/bunyanun/*.php; do php -l "$file" || exit 1; done
RUN chmod 755 /usr/local/bin/bunyanun-start
EXPOSE 80
CMD ["/usr/local/bin/bunyanun-start"]
