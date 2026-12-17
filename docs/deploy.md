# Deploying to a VPS

The app runs as five containers from `compose.production.yaml`:

| Service | What it does |
|---|---|
| `app` | nginx and PHP-FPM on port 8080 (the `serversideup/php:8.3-fpm-nginx` image, as its non-root `www-data` user). Every start waits for PostgreSQL, runs the migrations, then caches config, routes, views and events. |
| `worker` | `php artisan queue:work`: the Pull batches and the Report Deliveries (database queue). |
| `scheduler` | `php artisan schedule:work`: in live mode the Pulls, the late-store check and the 07:00 WIB Scheduled Reports (ADR 0005). |
| `postgres` | PostgreSQL 17, its data on the `pgdata` volume. |
| `gotenberg` | Gotenberg 8, which prints the PDF Reports. |

`app`, `worker` and `scheduler` run the same image, with the compiled assets. GitHub Actions builds it from `Dockerfile` on every push to `main` (`.github/workflows/docker-publish.yml`) and pushes it to GHCR as `ghcr.io/codingtengahmalam/sentosamart-laravel/app`, tagged `latest` and `sha-<short sha>`. The VPS only pulls it. Migrations run only in `app`. Seeding is a separate command you run once.

The VPS needs two files from this repository, `compose.production.yaml` and `deploy.env` (from `deploy.env.example`), in one folder. All commands below run from that folder. To shorten them, define:

```bash
alias dc='docker compose -f compose.production.yaml --env-file deploy.env'
```

`--env-file deploy.env` matters: compose reads the database password and the port from it.

## What the host needs

- Docker Engine with the compose plugin (`docker compose version`).
- 2 vCPUs, 4 GB RAM (Gotenberg's Chromium takes about 1 GB) and 20 GB disk.
- Outbound internet: it pulls the images from GHCR and Docker Hub; the app sends email through Resend.
- Read access to the image. The repository is private, so its GHCR package is too: log in once with a GitHub personal access token (classic) that has only the `read:packages` scope:

  ```bash
  echo "<token>" | docker login ghcr.io -u <github-username> --password-stdin
  ```

- A reverse proxy for HTTPS, such as Caddy or nginx. The app listens on `127.0.0.1:8080` by default.

## First deploy

1. Make a folder on the VPS and copy `compose.production.yaml` and `deploy.env.example` from this repository into it:

   ```bash
   mkdir -p ~/sentosamart && cd ~/sentosamart
   # from your machine: scp compose.production.yaml deploy.env.example vps:~/sentosamart/
   ```

2. Write the settings. Every variable is described in `deploy.env.example`.

   ```bash
   cp deploy.env.example deploy.env
   chmod 600 deploy.env
   ```

   Fill in at least these (see [Settings](#settings)):
   - `APP_URL`: the public `https://` address.
   - `APP_KEY`: generate it with `echo "base64:$(openssl rand -base64 32)"`.
   - `DB_PASSWORD`: generate it with `openssl rand -hex 24`.
   - `MAIL_PASSWORD` (your Resend API key) and `MAIL_FROM_ADDRESS`.
   - `SIMULATOR_ACCESS_TOKEN` (`openssl rand -hex 24`) and `SEED_USER_PASSWORD`.

   `deploy.env` is git-ignored. Never commit it.

3. Pull and start. The first start creates the database and applies every migration.

   ```bash
   dc pull
   dc up -d
   dc ps          # wait until every service is "healthy"
   dc logs app    # shows the migrations and "php artisan optimize"
   ```

4. Seed the demo data: 3 Regions, 9 Stores, 200 products and one user per Role, all with the password `SEED_USER_PASSWORD`. Running it again is safe; existing records are left as they are.

   ```bash
   dc exec app php artisan db:seed --force
   ```

   The demo Stores pull from the simulator the app serves itself, at `http://app:8080/api/sim/stores/{code}` inside the compose network, with `SIMULATOR_ACCESS_TOKEN`. Seed after setting the token: the Stores keep the token they were seeded with.

5. Point the reverse proxy at `127.0.0.1:8080` (see [HTTPS with Caddy](#https-with-caddy)).

6. Open `APP_URL` and log in as `delivered+admin@resend.dev` with `SEED_USER_PASSWORD`. The other demo users are `delivered+bilead@`, `delivered+bianalyst@`, `delivered+regionalmanager@` and `delivered+storemanager@resend.dev`.

7. Create your own Admin. Under **Pengguna**, add a user with your email and the Admin Role; the invite email lets you set your own password. Log in as yourself, then disable the demo users you don't need.

   Without the demo data (no seed), create the first Admin from the command line, then use **Lupa kata sandi?** on the login page to set the password by email:

   ```bash
   dc exec app php artisan tinker --execute '$user = new App\Models\User(["name" => "Nama Admin", "email" => "admin@example.com", "password" => Illuminate\Support\Str::random(40)]); $user->forceFill(["role" => App\Enums\Role::Admin, "email_verified_at" => now()])->save();'
   ```

## Settings

Everything lives in `deploy.env`. The app caches its config when it starts, so after changing a value recreate the Laravel containers:

```bash
dc up -d --force-recreate app worker scheduler
```

| Setting | Variables | Notes |
|---|---|---|
| App key | `APP_KEY` | Encrypts sessions and secrets. Keep it: a new key logs everyone out and breaks two-factor secrets. |
| Public address | `APP_URL` | Used in email links and Scheduled Report emails. |
| Database | `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | PostgreSQL creates them on the first start, with an empty `pgdata` volume. Changing them later does not change the existing database. |
| Email (Resend) | `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME` | Sent through Resend's SMTP relay (`smtp.resend.com:465`, user `resend`). `MAIL_PASSWORD` is a Resend API key, and the sender must be on a domain verified in Resend. Use the Resend test addresses (`delivered+...@resend.dev`) to try it without real inboxes. |
| Mode | `MONITORING_MODE` | `live`: the scheduler runs at the current time. `demo`: it schedules nothing and Kontrol demo may pick any Reference Time. See below. |
| Simulator | `SIMULATOR_ENABLED`, `SIMULATOR_ACCESS_TOKEN` | Serves the simulated Store Systems at `/api/sim/stores/...` and shows the scenario panels on Kontrol demo (ADR 0002). |
| Store Systems | `STORE_SYSTEM_DRIVER` | Keep `http`: each Store is pulled from its Store System address. |
| Host port | `APP_BIND`, `APP_PORT` | Keep `127.0.0.1` behind the reverse proxy. |
| Image | `IMAGE_TAG`, `IMAGE` | `latest` follows `main`. A `sha-<short sha>` tag pins one build (see [Updating](#updating)). |
| HTTPS cookies | `SESSION_SECURE_COOKIE` | `true` behind HTTPS. Set `false` only to try the app over plain `http://`. |

### Live and demo mode

- **Live** (`MONITORING_MODE=live`): the scheduler dispatches the sales and stock Pulls of every active Store every 15 minutes and the Member Pull every hour (one queued job per Store), runs the late-store check every 5 minutes, and sends the due Scheduled Reports at 07:00 WIB. Runs started by hand use the current time only.
- **Demo** (`MONITORING_MODE=demo`): the scheduler runs nothing. The Admin starts every run from **Kontrol demo**, at any Reference Time.

In both modes the Admin can run the Pulls, the late-store check and the due reports from **Kontrol demo**, or from the command line:

```bash
dc exec app php artisan monitoring:run pull-sales --queue     # every active Store, through the worker
dc exec app php artisan monitoring:run check-late
```

The first sales Pull of each Store loads 90 days of history and takes a few seconds per Store.

To switch the simulator off, set `SIMULATOR_ENABLED=false` and recreate the containers. The demo Stores' Pulls then fail, since their Store System is gone.

## HTTPS with Caddy

Caddy gets and renews the certificate itself. With the DNS name pointing at the VPS, the whole `/etc/caddy/Caddyfile` is:

```
monitoring.example.com {
    reverse_proxy 127.0.0.1:8080
}
```

Then `sudo systemctl reload caddy`. The app trusts the proxy's `X-Forwarded-*` headers, so the links it makes use `https://`. With nginx, proxy to `http://127.0.0.1:8080` and pass `Host`, `X-Forwarded-For` and `X-Forwarded-Proto`.

## Updating

Merging into `main` builds a new image (the **Actions** tab shows the run). Once it is done:

```bash
dc pull              # the new latest image
dc up -d             # recreates app, worker and scheduler; the app migrates as it starts
dc ps                # wait until every service is "healthy"
docker image prune -f
```

When `compose.production.yaml` or `deploy.env.example` changed in that merge, copy the new compose file to the VPS and add any new setting to `deploy.env` first.

To roll back, or to pin a build, set `IMAGE_TAG` in `deploy.env` to its `sha-<short sha>` tag (listed on the package's page on GitHub), then `dc pull && dc up -d`. Migrations are not rolled back: a build older than the database's last migration may not run against it.

The worker finishes its running job before it stops. The database keeps its data across updates and restarts: it lives on the `sentosamart-prod_pgdata` volume. `dc down` keeps the volume; `dc down -v` deletes it and every record in it.

## Logs

Every service logs to its container output (Laravel's `LOG_CHANNEL` is `stderr`).

```bash
dc logs -f app                 # requests, migrations, errors
dc logs -f worker              # each job: RUNNING, DONE or FAIL
dc logs -f scheduler           # each scheduled run
dc logs --since 1h gotenberg   # PDF requests
```

## Checking the queue and the scheduler

- `dc ps` shows each service's health. The worker and scheduler health checks fail when their process is gone.
- The scheduled entries (live mode only):

  ```bash
  dc exec scheduler php artisan schedule:list
  ```

- Failed jobs, and retrying them:

  ```bash
  dc exec app php artisan queue:failed
  dc exec app php artisan queue:retry all
  ```

- **Status data toko** shows each Store's last successful Pull; in live mode none should be older than about 15 minutes. **Kontrol demo** says "Menunggu worker" while a batch waits for a worker that is not running.
- **Resending a Failed Report Delivery.** A Scheduled Report gets one Report Delivery per period, so a period whose delivery ended Failed (**Laporan → Riwayat pengiriman**) is never sent again by later runs. To resend it, fix the cause, delete that delivery, then run the due reports again on its due day (the date in its **Jadwal** column). The Scheduled Report must still exist and be active; the delivery is rebuilt with its current name, Coverage and active recipients, and the worker sends it; the periods already delivered that day are not sent twice.

  ```bash
  dc exec app php artisan tinker --execute 'App\Models\ReportDelivery::query()->where("status", "failed")->findOrFail(123)->delete();'
  dc exec app php artisan monitoring:run send-due-reports                          # live mode: only while it is still the due day
  dc exec app php artisan monitoring:run send-due-reports --at="2026-12-15 07:00"  # demo mode: any due day
  ```

## Backing up the database

Write a compressed dump:

```bash
dc exec -T postgres pg_dump -U sentosamart -Fc sentosamart > backup-$(date +%F).dump
```

(Use your `DB_USERNAME` and `DB_DATABASE` if you changed them.) Copy the file off the VPS. To restore it, stop the Laravel services, restore into the database, then start them again:

```bash
dc stop app worker scheduler
dc exec -T postgres pg_restore -U sentosamart -d sentosamart --clean --if-exists < backup-2026-12-15.dump
dc start app worker scheduler
```

To back up every night, add a cron line that runs the dump command from the repository folder. Cron's `%` must be escaped as `\%`.

## Troubleshooting

- **`set DB_PASSWORD in deploy.env`**: the command ran without `--env-file deploy.env`; use the `dc` alias.
- **Every email is marked failed.** `MAIL_PASSWORD` is not a valid Resend API key, or `MAIL_FROM_ADDRESS` is not on a domain verified in Resend. The error is in `dc logs worker` or `dc logs app`.
- **Links in emails point to the wrong host.** Set `APP_URL` to the public URL and recreate the containers.
- **Login fails right after submitting.** `SESSION_SECURE_COOKIE=true` needs HTTPS; open the app through the reverse proxy.
- **The PDF fails.** Check `dc ps gotenberg` and `dc logs gotenberg`.
- **The demo Stores' Pulls fail with 401 or 404.** `SIMULATOR_ENABLED` is off, or the Stores were seeded with another `SIMULATOR_ACCESS_TOKEN`; change the token per Store under **Toko dan wilayah**.
- **`dc pull` says `denied` or `unauthorized`.** The VPS is not logged in to GHCR, or the token lacks `read:packages`; see [What the host needs](#what-the-host-needs).
- **`dc pull` says `manifest unknown`.** No build has pushed that tag yet: check the **Actions** run on `main`, or `IMAGE_TAG` in `deploy.env`.
