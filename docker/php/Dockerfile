FROM php:8.5-cli

ARG USER_ID=1000
ARG GROUP_ID=1000

RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip libicu-dev libonig-dev \
    && docker-php-ext-install mbstring intl \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

RUN addgroup --gid $GROUP_ID developer && \
    adduser --disabled-password --gecos '' --uid $USER_ID --gid $GROUP_ID developer

USER developer:developer

WORKDIR /app
