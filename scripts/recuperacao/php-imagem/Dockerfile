# Reconstrução da imagem mapos5-preview-php:8.5.13 (a imagem de produção NÃO tem Dockerfile versionado; esta receita foi
# reconstituída em 26/12/2026 a partir do histórico da imagem e testada contra ela). A cópia exata da imagem de produção está
# em backup/imagens-docker/mapos5-preview-php-8.5.13.tar (docker load -i): prefira-a; esta receita é a segunda via.
FROM php@sha256:bad1d3498eaa489efe88c1d532e47e2f4111304c3f0b19fbc428842c39ec155c
COPY install-php-extensions /usr/local/bin/install-php-extensions
RUN chmod 755 /usr/local/bin/install-php-extensions
RUN install-php-extensions bcmath bz2 calendar exif gd gettext intl mysqli opcache pdo_mysql sockets xsl zip \
    && rm -rf /var/lib/apt/lists/* /tmp/* /var/tmp/*
RUN usermod -u 1000 www-data && groupmod -g 1000 www-data
COPY zz-mapos.ini /usr/local/etc/php/conf.d/zz-mapos.ini
COPY zz-mapos-uploads.ini /usr/local/etc/php/conf.d/zz-mapos-uploads.ini
WORKDIR /var/www/html
CMD ["php-fpm"]
