FROM php:8.3-apache
RUN { echo "upload_max_filesize=100M"; echo "post_max_size=100M"; echo "expose_php=Off"; } > /usr/local/etc/php/conf.d/fragnest.ini \
 && { echo "ServerTokens Prod"; echo "ServerSignature Off"; } > /etc/apache2/conf-enabled/hardening.conf
COPY src/ /var/www/html/
RUN mkdir -p /var/www/fragdata /var/www/html/radio && chown -R www-data:www-data /var/www/fragdata /var/www/html
EXPOSE 80
CMD ["sh", "-c", "chown -R www-data:www-data /var/www/fragdata /var/www/html/radio; exec apache2-foreground"]
