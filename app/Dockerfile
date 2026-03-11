FROM registry.gitlab.com/kvsocial/docker-images/kyvio-core-php-fpm:7.4

WORKDIR "/application"

COPY . /application

RUN composer install && \
    chown -R www-data:www-data ./

# Next parts not remove in any case until you have approval from DevOps !!

# Copy update shell in crontab file
RUN sed -i s/sh/bash/g /etc/crontab
# Add content of crontab to proper place
RUN cat ./cron/conf/crontab >> /etc/cron.d/php


# Change user running
RUN usermod -u 1000 www-data

#Final command to start cron servcie and continue with php
CMD export > /.env && service cron start && /usr/sbin/php-fpm7.4 -O
