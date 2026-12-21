# Production deployment

The production stack uses the VPS host's existing NGINX as the public reverse proxy. Docker publishes the Laravel/Apache container only on `127.0.0.1:8081`; PostgreSQL is reachable only on the private Compose network. The deployment does not bind Docker to host ports 80 or 443 and does not replace the host NGINX service.

## GitHub Actions secrets

Add these under **Settings -> Secrets and variables -> Actions**:

- `VPS_HOST`: `38.101.58.68` (or the VPS hostname).
- `VPS_USER`: `deploy-inventaris`.
- `VPS_SSH_KEY`: the private key paired with `/home/deploy-inventaris/.ssh/authorized_keys_inventaris`. Never commit or share this key.
- `VPS_PORT`: `22`.
- `GHCR_READ_TOKEN`: GitHub Personal Access Token (classic) with `read:packages`, owned by an account that can read this repository's GHCR package.

The workflow uses the built-in `GITHUB_TOKEN` to publish the image. The VPS uses `GHCR_READ_TOKEN` to pull it. The `deploy-inventaris` account must be able to run Docker; membership in the `docker` group grants root-equivalent control of the host.

## One-time application environment

Create `/opt/inventaris-2026/.env` on the VPS. This file is not copied from GitHub and must never be committed.

At minimum, set the Laravel environment variables required by this application, including:

```dotenv
APP_NAME="Inventaris Kantor"
APP_ENV=production
APP_KEY=base64:GENERATE_A_FRESH_KEY
APP_DEBUG=false
APP_URL=https://inventaris.vibekoding.biz.id
APP_LOCALE=id
APP_FALLBACK_LOCALE=en
LOG_CHANNEL=stack
LOG_LEVEL=warning

DB_CONNECTION=pgsql
DB_HOST=db
DB_PORT=5432
DB_DATABASE=inventaris
DB_USERNAME=inventaris
DB_PASSWORD=GENERATE_A_UNIQUE_LONG_RANDOM_PASSWORD

SESSION_DRIVER=database
SESSION_LIFETIME=120
CACHE_STORE=database
QUEUE_CONNECTION=database
FILESYSTEM_DISK=local
```

Generate a fresh Laravel key with `php artisan key:generate --show` in a trusted Laravel environment, and generate a unique random database password. Do not reuse credentials that have ever been pasted into chat, tickets, logs, or source control. Ensure the file is owned/readable by `deploy-inventaris` (for example, owner `deploy-inventaris`, mode `600`). Compose must be able to read it during deployment.

## One-time NGINX virtual host

Create a separate NGINX site file; do not overwrite the existing default site or `nginx.vibekoding.biz.id` configuration.

```nginx
server {
    listen 80;
    listen [::]:80;
    server_name inventaris.vibekoding.biz.id;

    client_max_body_size 20m;

    location / {
        proxy_pass http://127.0.0.1:8081;
        proxy_http_version 1.1;
        proxy_set_header Host $host;
        proxy_set_header X-Real-IP $remote_addr;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto $scheme;
        proxy_set_header X-Forwarded-Host $host;
    }
}
```

Enable the new site as a separate NGINX site, validate with `nginx -t`, then reload NGINX. Once HTTP routing works, install/use Certbot's NGINX plugin and issue the certificate for `inventaris.vibekoding.biz.id` (for example, `certbot --nginx -d inventaris.vibekoding.biz.id`). Keep TCP 80 and 443 open in both the VPS and provider firewalls. The workflow intentionally does not modify host NGINX or issue certificates because those operations require host administrator access.

## Automatic deployment

A push to either `main` or `setup/docker-github-actions-cicd` runs:

1. Install Composer dependencies and run Laravel tests on PHP 8.4.
2. Build the Docker image and publish `latest` plus the commit-SHA tag to GHCR.
3. Copy `docker-compose.prod.yml` to `/opt/inventaris-2026`.
4. SSH to the VPS, authenticate to GHCR, pull the image, and run `docker compose up -d`.

Pull requests targeting `main` run tests but do not deploy. Pushing to the setup branch deploys to production too; merge the PR into `main` when ready, or use `main` for normal production releases.

The application container runs `php artisan storage:link --force` and `php artisan migrate --force` before Apache starts. PostgreSQL data persists in the named Docker volume `inventaris_2026_postgres_data`. Never run `docker compose down -v` on production.
