FROM php:8.2-apache

# Install C++17 compiler, CA certificates (for Cloud MySQL TLS), and PHP PDO MySQL extensions
RUN apt-get update \
    && apt-get install -y --no-install-recommends g++ ca-certificates \
    && docker-php-ext-install pdo pdo_mysql \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*

# Set working directory to Apache document root
WORKDIR /var/www/html

# Copy project files into Apache document root
COPY . /var/www/html/

# Compile the C++17 micro-grid optimizer natively for Linux
RUN g++ -O2 -std=c++17 /var/www/html/engine/optimizer.cpp -o /var/www/html/engine/optimizer \
    && chmod +x /var/www/html/engine/optimizer

# Install entrypoint script with Unix LF line endings and executable permissions
RUN mv /var/www/html/docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh \
    && sed -i 's/\r$//' /usr/local/bin/docker-entrypoint.sh \
    && chmod +x /usr/local/bin/docker-entrypoint.sh \
    && rm -f /var/www/html/Dockerfile /var/www/html/render.yaml

EXPOSE 80

ENTRYPOINT ["docker-entrypoint.sh"]

