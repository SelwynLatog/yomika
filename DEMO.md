# YOMIKA demo guide

A walkthrough of YOMIKA's main workflows, in an order that takes about twenty minutes. Setup is in the [README](README.md#getting-started). Everything below assumes a local install seeded with `php artisan migrate:fresh --seed`, so the catalog, the demo accounts and the simulated community are all in place.

## Accounts

| Role | Sign in as | Password | Good for |
|---|---|---|---|
| Admin | `admin` | `password` | Dashboard, moderation, users, catalog, site settings |
| Member | `mika_reads` | `1234` | A busy library: progress, reviews, collections, a physical shelf, a full yearbook |
| Member | `first_timer_finn` | `1234` | A small, new library |
| Suspended | `cheap_keys_4u` | `1234` | What a suspended account sees: sign-in is refused |

Every community account is listed, with its tastes, in [`database/data/community.json`](database/data/community.json). All of them use the password `1234`.

---

## 1. Browse as a visitor

No account needed.

1. Open the home page, then **Catalog**. Filter by type, genre, format and year, sort by popularity, rating or year, and search by title, alternative title or creator.
2. Open a title, for example *Monster*. The page shows the synopsis, genres, related titles, how many members track it, its average community score and its public reviews.
3. Open **Reviews** for every public review on the site. Spoiler reviews stay blurred until you choose **Reveal Spoilers**.
4. Choose **Get Started** to create an account. Registration can be closed by an admin, in which case the page says so.

## 2. Build a library

Sign in as `mika_reads` (or register a new account to start from nothing).

1. **Home** shows what you're in the middle of, library totals, and what's next in the backlog.
2. In the catalog, choose **+ Add to Library** on any title. Pick a status, set progress, a rating and a priority, and save. The title now appears in **Library**.
3. In **Library**, filter by status, media, tag, rating or favourites, and switch between grid and list.
4. Update progress from an entry, or from the floating **Continue** pill at the bottom of every page: **+1** adds an episode or chapter. Reaching the last episode completes the entry. The rules are enforced on the server: progress can't exceed a title's length, and logging progress on a planned title moves it to watching or reading.
5. **History** lists every progress change.
6. **Backlog** shows planned titles by priority. **Surprise Me** picks one at random.
7. Removing an entry asks for confirmation first.

## 3. Journal, reviews and reports

1. Open **Journal** → **+ New Entry**. Choose the kind (review, journal or moment), the title, a rating for reviews, and whether it is public or contains spoilers.
2. Public reviews appear on the title's page and in **Reviews**. Private entries are visible only to their author.
3. Edit or delete your own entries. Other members' entries can't be edited, and the server refuses it even if the URL is typed in.
4. On someone else's review, choose **Report** and give a reason. The report lands in the admin's moderation queue.

## 4. Profiles and following

1. Click any @username on a review or a collection to open that member's profile at `/u/{username}`. It shows their library totals, follower and following counts, favourites, recent public reviews, public collections and who they follow. Private journal entries, private collections and the shelf never appear there.
2. Choose **Follow**. The other member gets a notification (unless they turned it off in **Settings** → **Notifications**), and the button becomes **Unfollow**. You can't follow yourself, and suspended accounts have no profile.
3. In **Reviews**, switch from **Everyone** to **Following** to read only the people you follow. The seeded members already follow 3–8 others with similar tastes, so `mika_reads` has a feed from the start.
4. **Profile** in the account menu opens your own page, with **Stats** and **Edit Profile** buttons.

## 5. Collections

1. **Library** → **Collections** → **+ New Collection**. Give it a name and description, and make it public or private.
2. Add titles with **+ Add to Collection** on a title page, then drag to reorder them.
3. Public collections have a shareable page (**View Public Page**) that anyone can open without signing in.

## 6. Physical shelf

1. **Library** → **Shelf** lists the volumes you own, grouped by series, with spend, loans and progress per series.
2. **+ Add Volume** adds one volume, or a range when you fill in the last volume too, with edition, condition, price and purchase date.
3. Each series lists its missing volumes. **Mark all as owned** fills the gap in one step.
4. Mark a volume as lent or borrowed and record who has it.

## 7. Stats and yearbook

1. **Stats** shows monthly completions and progress logs, the status breakdown, favourite genres, and totals: completions, episodes, chapters, mean score and shelf spend.
2. **Yearbook** recaps one year: completions, episodes and chapters, average score, and the top five titles. Every year since the account was created can be picked.

## 8. Settings

1. **Settings** → **Account**: profile, bio, avatar and password.
2. **Settings** → **Appearance**: pick a wallpaper and tune the glass (blur, frost, tint, light or dark text), starting from a preset. These preferences are saved in the browser.
3. **Settings** → **Notifications**: choose which notifications to receive, including new followers.

## 9. Administration

Sign out and sign in as `admin`. Open **Admin** from the account menu.

1. **Dashboard**: users, titles, library entries, collections and journal entries, and open reports. A 12-month community chart (new members, reviews, progress updates), the five most tracked titles, and recent activity.
2. **Reports**: the seeded queue holds open reports on the spam account's reviews and on unmarked spoilers. **Resolve** or **Dismiss** each one with a note.
3. **Users**: search and filter members, change roles, **Suspend** or **Unsuspend**, and **Delete** (with confirmation). **Reset password** creates a single-use link that expires after 24 hours. Copy it, open it in a private window, and choose a new password for that member. The first admin can't be suspended, demoted or deleted.
4. **Titles**, **Genres**, **Creators**: the catalog itself. Create, edit and archive titles (archived titles can be restored), upload covers, link related titles, and manage genres and creators.
5. **Activity Log**: every sign-in, change and moderation action, filterable by action and searchable by description.
6. **Settings**: site name, items per page, default wallpaper, announcement banner, whether registration is open, and broadcast notifications to every member.

---

## How this maps to the requirements

| Area | Where to see it |
|---|---|
| Create, read, update, delete | Library entries, journal entries, collections, shelf volumes, tags, follows, and in Admin: titles, genres, creators, users |
| Authentication and roles | Sign-in by username or email, registration, suspension, admin-only pages, ownership checks on every member's data |
| Analytics | Stats charts, yearly yearbook, admin dashboard trends and most tracked titles |
| Special features | Progress rules and history, Continue pill, backlog Surprise Me, public profiles and following, public collections, spoiler-safe reviews, reports and moderation, password reset links, MyAnimeList sync commands, physical shelf with loans and gap filling |
