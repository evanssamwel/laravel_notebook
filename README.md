# Laravel Notebook

A quiet, private journaling web app built with **PHP 8.3**, **Laravel 12**, **Vue 3**, **Vite**, **TipTap**, and **SQLite**.

## Features

- **Bookshelf View & Custom Bindings**: browse your entire collection on a warm wooden bookshelf with 7 cloth/leather hardcover tones (*Walnut, Forest, Navy, Burgundy, Terracotta, Charcoal, Cream*) and woven cloth or stitched leather textures.
- **Read & Write Modes** (`Ctrl/Cmd+E`): switch anytime between a ruled-paper TipTap editor and a calm, distraction-free book reading view with page-flip navigation (`←` / `→`).
- **Weather & Location Stamps**: record where you were and what the sky looked like on each entry (manually or with one-click browser geolocation + live weather auto-stamp).
- **Pinned Polaroid Photos & Voice Memos**: pin real Polaroid-style photos with captions and lightbox zoom, plus record or attach spoken **voice memos** directly onto any page.
- **Multiple Private Journals** with inline creation, renaming, per-user unique titles, and **per-journal passcode locks** (with manual lock & 15-minute inactivity auto-lock).
- **Interactive Calendar, Streaks & "On This Day"**: monthly calendar highlighting days you wrote (click to read or backfill any date), writing streak stats, mood distribution, and memories from previous years.
- **Starred Favorites & Global Quick Search** (`Ctrl/Cmd+K`): pin milestone entries (`★`) and search across all unlocked journals from a fast command palette.
- **Entry Templates & Gentle Prompts**: optional quiet starters on blank pages (*Daily check-in*, *3 grateful moments*, *Weekly reflection*, or a random prompt).
- **Automatic Entry Version History**: lightweight encrypted revision snapshots with preview and one-click restore.
- **Custom Paper & Fonts**: 7 paper tones (*Linen, Rosewater, Sage, Ocean, Lavender, Warm Sand, Midnight*) and 3 fonts (*Classic, Simple, Typewriter*), plus **Focus Mode** (`Ctrl/Cmd+Shift+F`), live word count, and unsaved-change protection.
- **Trash, Export, JSON Import, Full ZIP Archive & Print as Book**: soft-delete Trash with restore, **Markdown (`.md`)** & **JSON (`.json`)** export, one-click **JSON backup import**, **Full-account offline `.zip` archive** (bundling all unlocked journals + all photos & voice memos), and a **Print / Save as PDF** book edition.
- **Evening Desk Mode & Daily Habit Indicator**: app-wide `☀️ / 🌙` Day/Evening dark desk toggle with instant zero-flash theme persistence, plus a live *"Written today ✓"* / *"Start today's entry"* daily habit indicator.
- **Account & Privacy Settings** (`/account`): update your profile name/email, change your password, view overall account statistics, and download your full offline ZIP archive from one page.
- **Privacy & Security**: strict DOM allowlist HTML sanitization, validated image uploads persisted in a Docker volume, and **AES-256 encryption at rest** for diary content & revisions in SQLite.

## Keyboard Shortcuts

- `Ctrl/Cmd + K` — Open global quick search & command palette
- `Ctrl/Cmd + E` — Toggle Read / Write mode
- `Ctrl/Cmd + Shift + F` — Toggle distraction-free Focus mode (`Esc` to exit)
- `Ctrl/Cmd + S` — Save entry immediately
- `←` / `→` (in Read mode) — Flip to older / newer page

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

### Useful Artisan commands

```sh
# Create a consistent SQLite snapshot in storage/app/backups/
docker compose exec app php artisan diary:backup

# Encrypt any legacy unencrypted entries
docker compose exec app php artisan diary:encrypt-existing

# Run the isolated in-memory test suite
docker compose exec app php artisan test
```

Stop the app (preserves both the SQLite `database` and `uploads` volumes):

```sh
docker compose down
```
