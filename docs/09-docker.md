# Step 9: Docker & FrankenPHP Setup

## Why Docker?

Docker packages your application with its entire environment (PHP, FrankenPHP, Caddy) into a single container. This means:

- **"Works on my machine"** becomes **"Works on every machine"**
- No need to install PHP locally
- Consistent environment across development and production
- Easy to share and deploy

## The Dockerfile

```dockerfile
FROM dunglas/frankenphp:latest

COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /app

COPY composer.json ./
RUN composer install --no-dev --optimize-autoloader

COPY . .

CMD ["frankenphp", "run", "--config", "/app/Caddyfile"]
```

**Line by line:**

| Line | What It Does |
|------|-------------|
| `FROM dunglas/frankenphp:latest` | Start from the official FrankenPHP image (includes PHP + Caddy) |
| `COPY --from=composer:latest ...` | Copy the Composer binary from the Composer image (multi-stage copy) |
| `WORKDIR /app` | Set the working directory inside the container |
| `COPY composer.json ./` | Copy only composer.json first (for Docker layer caching) |
| `RUN composer install ...` | Install PHP dependencies |
| `COPY . .` | Copy the rest of the application code |
| `CMD [...]` | Start FrankenPHP with our Caddyfile config |

**Why copy `composer.json` separately?**

Docker caches layers. If your PHP code changes but `composer.json` doesn't, Docker skips `composer install` and reuses the cached layer. This makes rebuilds much faster.

## The Caddyfile

```
{
    frankenphp
}

:80 {
    root * /app/public

    php_server

    file_server

    encode zstd gzip

    log {
        output stdout
    }
}
```

| Directive | What It Does |
|-----------|-------------|
| `frankenphp` | Enables the FrankenPHP module |
| `:80` | Listen on port 80 |
| `root * /app/public` | Serve files from the `public/` directory |
| `php_server` | Handle PHP files through FrankenPHP |
| `file_server` | Serve static files (CSS, JS, images) |
| `encode zstd gzip` | Compress responses for faster transfer |
| `log { output stdout }` | Send logs to stdout (visible in `docker compose logs`) |

The `php_server` directive is what makes everything route through `public/index.php` — it acts as a front controller, similar to how Nginx uses `try_files`.

## Docker Compose

```yaml
services:
  app:
    build: .
    ports:
      - "8080:80"

  dev:
    build: .
    ports:
      - "8080:80"
    volumes:
      - .:/app
    profiles:
      - dev
    command: frankenphp run --config /app/Caddyfile --watch
```

### Production Service (`app`)

- Builds the Docker image
- Maps port 8080 (host) to port 80 (container)
- Code is baked into the image

### Development Service (`dev`)

- Mounts your local code into the container (`volumes: .:/app`)
- Uses the `--watch` flag for hot reload — changes to PHP files are picked up automatically
- Only starts with `docker compose --profile dev up dev`

## Running the Application

```bash
# Production mode
docker compose up -d

# Development mode (with hot reload)
docker compose --profile dev up dev -d

# View logs
docker compose logs -f

# Shell into the container
docker compose exec app sh

# Stop everything
docker compose down
```

## Next Step

[Step 10: Putting It All Together](10-request-lifecycle.md)
