# YOMIKA

> *"Every story, part of your collection."*

> Replace goofy ahh  tagline

**YOMIKA: A Personal Anime and Manga Library and Progress Tracking System**

YOMIKA is a Laravel 13 web platform for cataloging anime and manga, organizing personal libraries, tracking episode/chapter/volume progress, curating public or private collections, journaling reviews and moments, managing a physical manga shelf, and exploring annual Yearbooks.

---

## Tech Stack

- **Backend:** PHP 8.2+, Laravel 13, MySQL 8.4, Blade
- **Frontend:** Tailwind CSS v4 and Alpine.js bundled with Vite, Chart.js (CDN), and the `resources/css/liquid-glass.css` design system
- **Authentication & Authorization:** Hand-written controllers, FormRequests, login throttling, suspension enforcement, Policies, and `admin` middleware

---

## Setup & Installation

1. **Install dependencies and build assets:**
   ```bash
   composer install
   npm install
   npm run build
   ```
2. **Environment configuration:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Configure MySQL in `.env`:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=yomika
   DB_USERNAME=root
   DB_PASSWORD=
   ```
3. **Create the database:**
   ```sql
   CREATE DATABASE IF NOT EXISTS yomika CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
4. **Migrate, seed, and link storage:**
   ```bash
   php artisan migrate:fresh --seed
   php artisan storage:link
   ```
5. **Run the app:**
   - Laragon: `http://yomika.test` (when placed in `C:\laragon\www\yomika`)
   - Built-in server: `php artisan serve` (`http://127.0.0.1:8000`)

---

## Demo Accounts

| Role  | Name     | Username   | Email                | Password   |
|-------|----------|------------|----------------------|------------|
| Admin | Admin    | `admin`    | `admin@yomika.test`  | `password` |
| User  | Selwatch | `selwatch` | `selwatch@yomika.test` | `1234`     |

> Note: The first seeded admin (`admin`) cannot be deleted, demoted, or suspended.

---

## Adding Wallpapers

Drop one or more `.jpg`, `.jpeg`, `.png`, `.webp`, or `.avif` images into:

```text
public/images/bg/
```

- `App\Support\Wallpaper` automatically discovers images in `public/images/bg/` and selects `settings.background_image` (editable in **Admin -> Settings**) or the first file alphabetically.
- Users can customize glass blur (`8–60px`), frost opacity, tint amount (`0–40%`), Light/Dark text contrast, and switch between multiple wallpapers live in **Settings -> Appearance** (persisted in `localStorage`).

---

## MyAnimeList Sync Command (`yomika:sync-mal`)

YOMIKA seeds directly from `database/data/anime.csv` and `database/data/manga.csv` without guessing metadata or requiring network access during `migrate:fresh --seed`. To fetch covers, synopses, release years, genres, studios, and authors from Jikan API v4:

```bash
php artisan yomika:sync-mal
```

Available flags & alias:
- `--only-missing` — only fetch entries missing a cover file, synopsis, or release year
- `--covers-only` (or alias `php artisan yomika:fetch-covers`) — download cover images only
- `--dry-run` — preview MAL matches without modifying files or database rows
- `--slug=<slug>` — sync a single title by slug
- `--source=auto|jikan|anilist` — use Jikan API v4 first and fall back automatically to AniList GraphQL (`idMal` matched) if Jikan is unreachable (`auto` by default)

Manual MAL ID overrides are configured in `database/data/mal_overrides.php` as `'title-slug' => mal_id`.

To expand the shared catalog with additional popular anime and manga (default target `1000` titles) and refresh the offline snapshot `database/data/catalog_extra.json`:

```bash
php artisan yomika:seed-catalog --target=1000
```

---

## Demo-Filler Titles (10 Extra Entries)

In addition to my personal MyAnimeList rows. The seeder creates 10 extra demo-filler titles so **Discover**, **Backlog**, and the floating **Continue** pill have active content out of the box. Valid taste or nah:

### Anime
1. **Vinland Saga** (TV) — *Watching*, 10/24 episodes
2. **Dandadan** (TV) — *Plan to Watch*, High priority
3. **Steins;Gate** (TV) — *Plan to Watch*, Medium priority
4. **Hunter x Hunter (2011)** (TV) — *Plan to Watch*, Low priority
5. **Fullmetal Alchemist: Brotherhood** (TV) — *On Hold*, 20/64 episodes

### Manga
6. **Berserk** (Manga) — *Reading*, ~120 chapters / 14 volumes
7. **Sousou no Frieren** (Manga) — *Plan to Read*, High priority
8. **Pluto** (Manga) — *Plan to Read*, Low priority
9. **Vinland Saga** (Manga) — Catalog only
10. **Witch Hat Atelier** (Manga) — Catalog only

---

## Testing

Run the PHPUnit smoke and feature test suite:

```bash
php artisan test
```
