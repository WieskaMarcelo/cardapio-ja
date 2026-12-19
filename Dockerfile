FROM php:8.3-cli
WORKDIR /app
COPY public ./public
RUN mkdir -p /app/data && chown -R www-data:www-data /app/data
ENV DATA_DIR=/app/data
USER www-data
EXPOSE 8080
CMD ["sh", "-c", "php -S 0.0.0.0:${PORT:-8080} -t public"]
