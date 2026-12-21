# Production deployment

This repository deploys the Laravel application to an Ubuntu VPS using GitHub Actions, GitHub Container Registry (GHCR), Docker Compose, and Caddy.

## GitHub Actions secrets

Add these under **Settings -> Secrets and variables -> Actions**:

- `VPS_HOST`: VPS public IP or hostname.
- `VPS_USER`: SSH user with permission to run Docker (the current VPS setup uses `root`).
- `VPS_SSH_KEY`: private SSH key for the deployment user.
- `VPS_PORT`: SSH port (usually `22`).
- `GHCR_READ_TOKEN`: GitHub Personal Access Token (classic) with `read:packages` permission. The package must be readable by this account.

The workflow uses the built-in `GITHUB_TOKEN` to publish images. The separate `GHCR_READ_TOKEN` is only used by the VPS to pull the private image.

## One-time VPS environment file

Create `/opt/inventaris-2026/.env` on the VPS. Do not commit this file.

Minimum values:

```dotenv
APP_NAME="Inventaris Kantor"
APP_ENV=production
APP_KEY=base64:REPLACE_WITH_GENERATED_KEY
APP_DEBUG=false
APP_URL=https://your-domain.example
APP_LOCALE=id
APP_FALLBACK_LOCALE=en
LOG_CHANNEL=stack
LOG_LEVEL=warning

APP_DOMAIN=your-domain.example

DB_CONNECTION=pgsql
DB_HOST=db
DB_PORT=5432
DB_DATABASE=inventaris
DB_USERNAME=inventaris
DB_PASSWORD=REPLACE_WITH_A_LONG_RANDOM_PASSWORD

SESSION_DRIVER=database
SESSION_LIFETIME=120
CACHE_STORE=database
QUEUE_CONNECTION=database
FILESYSTEM_DISK=local
```

Generate a key with `php artisan key:generate --show` in a trusted Laravel environment, then place the returned value in `APP_KEY`. Generate a unique strong database password. Keep this file readable only by root:

```bash
chmod 600 /opt/inventaris-2026/.env
```

Do not use `docker compose down -v`; it deletes the persistent PostgreSQL volume.

## DNS and firewall

Point the domain's DNS A record to the VPS public IPv4 address. If an AAAA record exists, it must point to a working IPv6 address or be removed. Allow inbound TCP ports 80 and 443 (and UDP 443 for HTTP/3) in the VPS firewall and provider firewall. Caddy obtains and renews HTTPS certificates automatically.

## Deployment

Every push to `main` runs:

1. Laravel tests on PHP 8.3.
2. Docker image build.
3. Push `latest` and commit-SHA tags to GHCR.
4. Copy production Compose/Caddy configuration to the VPS over SSH.
5. Pull the new image and run `docker compose up -d`.

The app container runs `php artisan migrate --force` before Apache starts. PostgreSQL data is stored in the named Docker volume `inventaris_2026_postgres_data`.
