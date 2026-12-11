# Laravel Notebook

## Project status

The app is a working local diary MVP. It supports:

- User accounts and private journals.
- Dated entries, an entry archive, and automatic saving while writing.
- Per-journal paper colors and writing fonts: Classic, Simple, and Typewriter.
- A ruled-page editor designed to keep writing aligned with its lines.

The app currently runs in Docker with Laravel 7, PHP 7.4, and SQLite. It is intended for local use; modernizing the framework and PHP runtime should be a priority before any public deployment.

## Run locally

On first use, create a local environment file and generate its application key:

```sh
cp -n .env.example .env
docker compose run --build --rm app php artisan key:generate
```

Keep `.env` private and do not regenerate its key on an existing installation. If an existing installation used the key previously committed in Compose, rotate it once with `docker compose run --build --rm app php artisan key:generate --force`. Rotation invalidates encrypted cookies and sessions. Start the app and apply database migrations:

```sh
docker compose up --build
```

Open [http://localhost:8080](http://localhost:8080), register or sign in, and create a journal.

Stop the app:

```sh
docker compose down
```

Diary data is stored in the Docker `database` volume and is preserved when the app is stopped. Avoid `docker compose down -v` unless you intend to delete that data.

## Tests

Run the focused diary feature tests using an isolated in-memory database:

```sh
docker compose exec \
  -e DB_CONNECTION=sqlite \
  -e DB_DATABASE=:memory: \
  app ./vendor/bin/phpunit --filter Diary
```

## Potential next steps

These are proposals, not scheduled releases:

1. Upgrade Laravel, PHP, and dependencies to supported versions before considering an internet-facing deployment.
2. Add journal export and backup/restore so entries are portable.
3. Add entry search and date filtering for larger journals.
4. Continue improving accessibility, mobile writing, and editor customization.
