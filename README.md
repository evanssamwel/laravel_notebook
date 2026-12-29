# Laravel Notebook

A quiet, private journaling web app built with **PHP 8.3**, **Laravel 12**, **Vue 3**, **Vite**, **TipTap**, and **SQLite**.

## Features

- **Multiple private journals** with inline creation, renaming, and per-user unique titles.
- **Ruled-page rich editor (TipTap)** with 7 paper colors (*Linen, Rosewater, Sage, Ocean, Lavender, Warm Sand, Midnight*), 3 writing fonts (*Classic, Simple, Typewriter*), checklists, quotes, and drag-and-drop / toolbar image uploads.
- **Editable entry dates** for backfilling past days, plus **month grouping**, **instant search**, and **mood & tag filtering**.
- **Distraction-free focus mode** (`Ctrl/Cmd+Shift+F`, `Esc` to exit), live **word count & reading time**, autosave with `Ctrl/Cmd+S`, and unsaved-change protection when closing the tab.
- **Soft-delete Trash** with one-click restore, permanent delete, and empty trash.
- **One-click Export** to **Markdown (`.md`)** or **JSON (`.json`)**.
- **Privacy & security**: strict allowlist HTML sanitization, validated image uploads persisted in a Docker volume, and **AES-256 encryption at rest** for diary content in SQLite (with seamless reading of legacy plaintext entries).

## Run locally with Docker

On first use, create `.env` and generate `APP_KEY`:

```sh
cp -n .env.example .env
docker compose run --build --rm app php artisan key:generate
```

Start the app (builds Vite assets & PHP 8.3 image, links public storage, and runs migrations):

```sh
docker compose up --build -d
```

Open [http://localhost:8081](http://localhost:8081), register or sign in, and start writing.

To encrypt any legacy unencrypted entries created prior to the upgrade:

```sh
docker compose exec app php artisan diary:encrypt-existing
```

Stop the app (preserves both the SQLite `database` and `uploads` volumes):

```sh
docker compose down
```

## Tests

```sh
docker compose exec app php artisan test
```
