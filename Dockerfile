# Used by Render. Local development does not need Docker (see README.md).
FROM node:22-slim AS website
WORKDIR /app
COPY frontend/package.json frontend/package-lock.json frontend/
RUN npm --prefix frontend ci
COPY frontend frontend
RUN mkdir -p backend/public && npm --prefix frontend run build

FROM php:8.3-apache
RUN apt-get update && apt-get install -y --no-install-recommends libpq-dev \
    && rm -rf /var/lib/apt/lists/* \
    && docker-php-ext-install pdo_pgsql \
    && a2enmod rewrite headers expires remoteip
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
RUN echo 'Listen ${PORT}' > /etc/apache2/ports.conf
WORKDIR /app
COPY backend backend
COPY --from=website /app/backend/public backend/public
RUN mkdir -p backend/storage && chown -R www-data:www-data backend/storage backend/public/uploads
ENV PORT=10000
EXPOSE 10000
