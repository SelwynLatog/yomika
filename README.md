# YOMIKA

> *Every story, part of your collection.*

YOMIKA is a personal anime and manga library. Track every episode, chapter and volume; keep a journal of what you watched and read; build collections worth sharing; catalogue the manga on your actual shelf; and look back on the year in a yearbook of your own.

It is built with Laravel 13 and Blade, and wrapped in a dark liquid-glass interface that stays out of the way of the cover art.

![Sign in to YOMIKA](docs/screenshots/sign-in.jpg)

---

## Contents

- [What it does](#what-it-does)
- [A look around](#a-look-around)
- [Tech stack](#tech-stack)
- [Getting started](#getting-started)
- [Demo accounts](#demo-accounts)
- [The catalog and MyAnimeList sync](#the-catalog-and-myanimelist-sync)
- [Wallpapers and appearance](#wallpapers-and-appearance)
- [Testing](#testing)
- [Project layout](#project-layout)

A guided tour of the main workflows is in [DEMO.md](DEMO.md).

---

## What it does

**Your library**
- Add any title from a catalog of 1,000 anime and manga, then track it as watching or reading, completed, on hold, dropped or planned.
- Log progress by episode, chapter or volume, one tap at a time from the floating **Continue** pill. Every change is kept in a progress history.
- Rate from 1 to 10, mark favourites, tag entries, and give planned titles a priority.
- A **Backlog** of everything planned, sorted by priority, plus a **Surprise me** button for when you can't choose.

**Journal and community**
- Write reviews, journal entries and short "moments". Each can be private or public, and spoilers can be marked so they stay blurred until someone reveals them.
- Read **Community Reviews** from every member, or only from the people you follow, and report anything that breaks the rules.
- Every member has a public **profile** with their library totals, favourites, public reviews and collections. Follow the members whose taste you trust, and get notified when someone follows you.
- Build **collections** (ordered, drag to reorder) and share the public ones by link.

**Physical shelf**
- Record the volumes you own, with edition, condition, price and purchase date.
- Track loans in both directions, and see which volumes of a series are missing. You can fill a run of volumes in one go.

**Stats and yearbook**
- Charts for monthly activity and status breakdown, your favourite genres, and totals such as mean score and chapters read.
- A yearly recap for every year since you joined: completions, episodes and chapters, average score and your top five titles.

**Administration**
- A dashboard with platform totals, a 12-month community chart, the most tracked titles and recent activity.
- Manage users (roles, suspension, single-use password reset links), the catalog (titles, genres, creators), reports, the activity log and site settings.

---

## A look around

| | |
|---|---|
| ![Home dashboard](docs/screenshots/home.jpg) **Home.** What you're in the middle of, your library at a glance, and what's next in the backlog. | ![Library](docs/screenshots/library.jpg) **Library.** Every entry, filtered by status, media, tag or rating, in a grid or a list. |
| ![Catalog](docs/screenshots/catalog.jpg) **Catalog.** Search and filter the whole catalog, with or without an account. | ![Title page](docs/screenshots/title.jpg) **Title page.** Synopsis, related titles, your entry and the community's reviews. |
| ![Stats](docs/screenshots/stats.jpg) **Stats.** Monthly activity and where your library stands. | ![Yearbook](docs/screenshots/yearbook.jpg) **Yearbook.** Your year in stories, with its five highlights. |
| ![Member profile](docs/screenshots/profile.jpg) **Profiles.** A member's totals, followers, favourites and who they follow. | ![Community reviews](docs/screenshots/reviews.jpg) **Community reviews.** Public reviews from everyone or just the people you follow, spoilers blurred. |
| ![Physical shelf](docs/screenshots/shelf.jpg) **Shelf.** Owned volumes, spend, loans and missing gaps. | ![Admin dashboard](docs/screenshots/admin-dashboard.jpg) **Admin.** Platform totals, community activity and moderation. |
| <img src="docs/screenshots/mobile-home.jpg" alt="YOMIKA on a phone" width="260"> **On a phone.** The same app, with bottom navigation and the Continue pill in reach of a thumb. | |

---

## Tech stack

| Layer | What's used |
|---|---|
| Backend | PHP 8.3+, Laravel 13, Eloquent, Form Requests, Policies |
| Database | MySQL 8 (SQLite in-memory for tests) |
| Frontend | Blade, Tailwind CSS v4, Alpine.js (bundled with Vite), Chart.js |
| Design | `resources/css/liquid-glass.css`: the glass surfaces, theme colours and type scale |
| Tests | PHPUnit 12 feature tests, run in CI on every push |

There are no queues, no Redis and no external services at runtime. Catalog metadata is fetched only when you run the sync commands yourself.

---

## Getting started

You need PHP 8.3+, Composer, Node 22+ and MySQL 8.

```bash
git clone <this repository> yomika && cd yomika
composer install
npm install && npm run build

cp .env.example .env
php artisan key:generate
```

Create the database (the defaults in `.env.example` expect `yomika` on `127.0.0.1` as `root` with no password):

```sql
CREATE DATABASE yomika CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Then migrate, seed and serve:

```bash
php artisan migrate:fresh --seed
php artisan storage:link
php artisan serve        # http://127.0.0.1:8000
```

With Laragon, put the project in `C:\laragon\www\yomika` and open `http://yomika.test`. `composer dev` runs the server and Vite together while you work on the frontend.

**What seeding creates.** In a local environment, `--seed` builds the full demo: the catalog, the demo accounts below, and a simulated community of 24 members with a year of history behind them, who already follow one another. In production it seeds only settings and genres. Running `php artisan db:seed` again skips community members who already exist.

---

## Demo accounts

| Role | Username | Email | Password |
|---|---|---|---|
| Admin | `admin` | `admin@yomika.test` | `password` |
| User | `selwatch` | `selwatch@yomika.test` | `1234` |

You can sign in with either the username or the email. The first admin account can't be deleted, demoted or suspended.

**The community.** The 24 simulated members are listed in [`database/data/community.json`](database/data/community.json), each with their own tastes: preferred media, loved and avoided genres, how much they use the app, and how harshly they rate. They all sign in with the password `1234`. Some good ones to try:

| Username | Who they are |
|---|---|
| `mika_reads` | Heavy manga reader: romance and shoujo, a full shelf, generous scores |
| `kenji_frames` | Animation nerd, harsh critic, lots of reviews |
| `inkwell_ines` | Historical manga collector with a well-stocked physical shelf |
| `first_timer_finn` | Joined last month; a small, fresh library |
| `cheap_keys_4u` | A suspended spam account, to see what suspension looks like |

---

## The catalog and MyAnimeList sync

The catalog seeds offline from `database/data/anime.csv`, `database/data/manga.csv` and the `catalog_extra.json` snapshot, so `migrate:fresh --seed` never needs the network.

To fetch covers, synopses, release years, genres, studios and authors:

```bash
php artisan yomika:sync-mal
```

| Option | What it does |
|---|---|
| `--only-missing` | Only titles missing a cover, synopsis or release year |
| `--covers-only` | Download covers only (also available as `yomika:fetch-covers`) |
| `--dry-run` | Show the matches without changing anything |
| `--slug=<slug>` | Sync a single title |
| `--source=auto\|jikan\|anilist` | Jikan (MyAnimeList) first, falling back to AniList if it's unreachable (the default, `auto`) |

If a title matches the wrong entry, pin it in `database/data/mal_overrides.php` as `'title-slug' => mal_id`.

To grow the catalog with more popular titles and refresh the offline snapshot:

```bash
php artisan yomika:seed-catalog --target=1000
```

The demo library also adds ten hand-picked titles, so Home, the Backlog and the Continue pill have something going on from the first sign-in. Among them: *Vinland Saga* ten episodes in, *Berserk* on chapter 120, *Frieren* waiting on the backlog at high priority. Good taste, if we say so ourselves.

---

## Wallpapers and appearance

Drop `.jpg`, `.png`, `.webp` or `.avif` images into `public/images/bg/`. They are picked up automatically, and **Admin → Settings** chooses the site default. The sign-in page uses that wallpaper as well.

Each user can pick their own wallpaper and tune the glass (blur, frost, tint, light or dark text) in **Settings → Appearance**, starting from one of three presets. These preferences are saved in that browser.

---

## Testing

```bash
php artisan test
```

90 feature tests run against an in-memory SQLite database, so they never touch your MySQL data. They cover authentication and suspension, authorization between users, the progress and status rules, the shelf, collections, profiles and follows, reports and moderation, password reset links, the admin pages and the community seeder. GitHub Actions builds the assets and runs the suite on every push to `main`.

Code style is enforced with Laravel Pint: `vendor/bin/pint`.

---

## Project layout

```text
app/
  Console/Commands/   yomika:sync-mal, yomika:seed-catalog
  Enums/              library status, media type, progress metric, priority…
  Http/Controllers/   one controller per area; Admin/ and Auth/ grouped
  Http/Requests/      validation for every form
  Models/             Eloquent models (HasUniqueSlug for slugged ones)
  Policies/           ownership checks for entries, journal, collections, volumes
  Services/           ProgressService (progress rules), StatsService (charts and yearbook)
database/
  data/               catalog CSVs, catalog snapshot, community.json
  seeders/            settings, genres, catalog, demo library, community
resources/
  css/liquid-glass.css  the design system
  js/                 Alpine components (shell.js, components.js)
  views/              Blade pages, layouts and components
docs/screenshots/     the images in this README
```
