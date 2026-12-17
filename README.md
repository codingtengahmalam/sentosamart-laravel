# Sentosa Mart

Store monitoring for Sentosa Mart, built on Laravel and Livewire.

## Development services

The app runs locally. PostgreSQL (ADR 0006) and Gotenberg (PDF reports) run in Docker, from `compose.yaml`.

1. Copy `.env.example` to `.env`, run `php artisan key:generate`, and set `DB_USERNAME` and `DB_PASSWORD`.
2. Start the services:
   - With no PostgreSQL of your own: `docker compose --profile db up -d` starts PostgreSQL 17 with the `sentosamart` and `sentosamart_testing` databases, plus Gotenberg.
   - With your own PostgreSQL (for example laradock) on `DB_HOST`/`DB_PORT`: create the `sentosamart_testing` database there, then start only Gotenberg with `docker compose up -d gotenberg`.

   Gotenberg listens on `127.0.0.1:3000`. Set `FORWARD_DB_PORT` or `FORWARD_GOTENBERG_PORT` in `.env` if those ports are taken.
3. Create the schema and the demo data (3 Regions, 9 Not Connected Stores, 200 products and one user per Role). Seeding is safe to run again.

   ```sh
   php artisan migrate --seed
   composer run dev
   ```

   The seeded users log in with the password in `SEED_USER_PASSWORD` (`password` when it's empty):

   | Role | Email |
   |---|---|
   | Admin | `delivered+admin@resend.dev` |
   | BI Lead | `delivered+bilead@resend.dev` |
   | BI Analyst | `delivered+bianalyst@resend.dev` |
   | Regional Manager (Jabodetabek) | `delivered+regionalmanager@resend.dev` |
   | Store Manager (Sentosa Mart Kemang) | `delivered+storemanager@resend.dev` |

   There is no public sign-up: an Admin creates users, and each new user gets an invite to set their own password.

## Pulls, modes and the simulator

Each Store's sales are pulled from its Store System through our contract (ADR 0003). The demo Stores point at the simulated Store System this app serves at `/api/sim/stores/{code}/...` while `SIMULATOR_ENABLED=true`.

- **Demo mode** (`MONITORING_MODE=demo`, the local default): the scheduler runs nothing. Run an Action by hand, at any Reference Time in WIB:

  ```sh
  php artisan monitoring:run pull-sales                               # every active Store, now
  php artisan monitoring:run pull-sales --store=JKT-01 --at="2026-12-15 10:00"
  php artisan monitoring:run pull-sales --queue                       # as a job batch for the queue worker
  ```

  A Store's first sales Pull brings in 90 days of history. Without `--queue` the command shows each Store's result.
- **Live mode** (`MONITORING_MODE=live`): `php artisan schedule:work` (or the scheduler container) dispatches the sales Pull of every active Store every 15 minutes, as one queued job per Store, and `--at` is refused. Run a queue worker (`php artisan queue:work`).

When the app is served by a single-process server, `STORE_SYSTEM_DRIVER=simulator` lets monitoring ask the simulator in-process instead of over HTTP.

### Kontrol demo

An Admin runs the same Actions from **Kontrol demo** (`/control`): the sales, stock and Member Pulls and the late-store check. The page and `monitoring:run` share one path (`App\Services\MonitoringRunner`), so both record the same results.

- **One Store** runs at once and shows its result.
- **Every Store** dispatches a job batch of one Pull per Store; the page polls the batch and shows each Store's result (berhasil, gagal with the error, dilewati, terkunci). Jobs only run with a queue worker, so keep one running while you demo:

  ```sh
  php artisan queue:work
  ```

  Without a worker the page says "Menunggu worker".
- **Demo mode** accepts a Reference Time (WIB, default now); **live mode** always uses the current time and refuses a chosen one.
- With `SIMULATOR_ENABLED=true` the page also sets and clears the simulator scenarios: a product out of stock, a sales drop on the Reference Time's Business Day, a Store that stops responding, or a reset of every scenario of one Store.

## Deploying

Production runs on one host with docker compose: the app, a queue worker and the scheduler from one image, PostgreSQL 17 and Gotenberg (`compose.production.yaml`, settings in `deploy.env`). GitHub Actions builds the image on every push to `main` and pushes it to GHCR; the host pulls it. See [docs/deploy.md](docs/deploy.md).

## Tests

The tests run on PostgreSQL, in the `sentosamart_testing` database, with the host and credentials from `.env`. Every test starts from a clean database.

```sh
php artisan test --compact
```

The Store System is the simulator called in-process (`STORE_SYSTEM_DRIVER=simulator` in `phpunit.xml`). The one contract test, `tests/Feature/Monitoring/HttpStoreSystemTest.php`, runs the real HTTP client against the simulator's routes without a network server: `Http::fake()` hands each request to the app's HTTP kernel through the test's `call()`.
