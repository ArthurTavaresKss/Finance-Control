FROM php:8.3-apache

ENV TZ=America/Sao_Paulo

RUN apt-get update && apt-get install -y --no-install-recommends tzdata libonig-dev \
    && ln -snf /usr/share/zoneinfo/$TZ /etc/localtime && echo $TZ > /etc/timezone \
    && docker-php-ext-install pdo_mysql mbstring \
    && a2enmod rewrite headers \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# PHP: fuso, limites de upload do CSV e sem expor a versão
RUN { \
      echo "date.timezone=America/Sao_Paulo"; \
      echo "expose_php=Off"; \
      echo "display_errors=Off"; \
      echo "log_errors=On"; \
      echo "upload_max_filesize=2M"; \
      echo "post_max_size=4M"; \
    } > /usr/local/etc/php/conf.d/financecontrol.ini

# Só a pasta public/ é servida pela web. config/, includes/, migrations/,
# production/ e .git ficam fora do alcance do navegador.
RUN sed -ri 's!DocumentRoot /var/www/html!DocumentRoot /var/www/html/public!' /etc/apache2/sites-available/000-default.conf \
    && printf 'ServerTokens Prod\nServerSignature Off\n' > /etc/apache2/conf-available/zz-financecontrol.conf \
    && a2enconf zz-financecontrol

COPY --chown=www-data:www-data ./app /var/www/html
