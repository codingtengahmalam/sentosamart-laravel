# Sentosa Mart

Store monitoring for Sentosa Mart, built on Laravel and Livewire.

## Development services

The app runs locally. PostgreSQL (ADR 0006) and Gotenberg (PDF reports) run in Docker, from `compose.yaml`.

1. Copy `.env.example` to `.env`, run `php artisan key:generate`, and set `DB_USERNAME` and `DB_PASSWORD`.
2. Start the services:
   - With no PostgreSQL of your own: `docker compose --profile db up -d` starts PostgreSQL 17 with the `sentosamart` and `sentosamart_testing` databases, plus Gotenberg.
   - With your own PostgreSQL (for example laradock) on `DB_HOST`/`DB_PORT`: create the `sentosamart_testing` database there, then start only Gotenberg with `docker compose up -d gotenberg`.

   Gotenberg listens on `127.0.0.1:3000`. Set `FORWARD_DB_PORT` or `FORWARD_GOTENBERG_PORT` in `.env` if those ports are taken.
3. Create the schema and the demo data (3 Regions, 9 Not Connected Stores, 200 products). Seeding is safe to run again.

   ```sh
   php artisan migrate --seed
   composer run dev
   ```

## Tests

The tests run on PostgreSQL, in the `sentosamart_testing` database, with the host and credentials from `.env`. Every test starts from a clean database.

```sh
php artisan test --compact
```
