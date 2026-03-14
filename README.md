# OnlyFans Profile Scraper & Search

A Laravel 12 application that scrapes public OnlyFans profiles asynchronously and provides full-text search across stored records. Built as a demonstration of queue-driven architecture, scheduled background jobs, and multi-strategy search benchmarking at scale (1 million records).

---

## Features

- **Async scraping** — submit a username, a Horizon queue worker scrapes the public OnlyFans profile and writes it to the database
- **Scheduled re-scraping** — profiles with >100k likes refreshed every 24 h; others every 72 h
- **Full-text search** — Laravel Scout + Meilisearch across `username`, `name`, `bio`
- **Search benchmark** — compare Meilisearch, Eloquent ORM, Raw SQL, and PDO side-by-side on 1 million records
- **Laravel Horizon** — real-time queue monitoring dashboard at `/horizon`

---

## Requirements

| Dependency | Version |
|---|---|
| PHP | ≥ 8.2 |
| Composer | ≥ 2.x |
| Node.js | ≥ 20.x |
| MySQL | ≥ 8.0 |
| Redis | ≥ 7.x |
| Meilisearch | ≥ 1.x |

---

## Installation

### 1. Clone and install dependencies

```bash
git clone <repo-url> onlyfans-scraper
cd onlyfans-scraper

composer install
npm install
```

### 2. Environment setup

```bash
cp .env.example .env
php artisan key:generate
```

Edit `.env` with your local values:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=onlyfans_scraper
DB_USERNAME=root
DB_PASSWORD=

REDIS_HOST=127.0.0.1
REDIS_PORT=6379

MEILISEARCH_HOST=http://127.0.0.1:7700
MEILISEARCH_KEY=

QUEUE_CONNECTION=redis
SCOUT_DRIVER=meilisearch
```

### 3. Database

```bash
# Create the database first
mysql -u root -e "CREATE DATABASE onlyfans_scraper CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# Run migrations
php artisan migrate
```

### 4. Meilisearch index settings

```bash
php artisan scout:sync-index-settings
```

### 5. Seed 1 million profiles (optional — for search benchmark demo)

> This takes 3–5 minutes depending on your machine.

```bash
php artisan db:seed --class=ProfileSeeder
```

After seeding, import all records into Meilisearch:

```bash
php artisan scout:import "App\Models\Profile"
```

### 6. Build frontend assets

```bash
npm run build
# or for development with hot reload:
npm run dev
```

---

## Running the Application

You need **four processes** running simultaneously. Open four terminal tabs:

```bash
# Tab 1 — Web server
php artisan serve

# Tab 2 — Horizon queue worker (processes scraping jobs)
php artisan horizon

# Tab 3 — Scheduler (triggers periodic re-scraping)
php artisan schedule:work

# Tab 4 — Vite (only needed in development)
npm run dev
```

Then open [http://localhost:8000](http://localhost:8000).

---

## Usage

### Register & log in

Navigate to `/register`, create an account (a profile is automatically created for your username).

### Scrape a profile

On the home page, enter any OnlyFans username and click **Scrape**. The job is dispatched to Horizon immediately. You can monitor it at [http://localhost:8000/horizon](http://localhost:8000/horizon).

> **Note:** OnlyFans is a JavaScript-rendered SPA. Plain HTTP scraping returns a JS shell with no profile data, so scrape jobs will fail gracefully with a timeout error. This is an inherent limitation of scraping a JS-heavy site without a headless browser. The queue, retry, and failure-handling logic all work correctly — visible in Horizon's Failed Jobs tab.

### Search profiles

Use the **Search Profiles** section to search across 1 million seeded records by username, name, or bio. The benchmark table shows response times across all four search strategies.

---

## Search Strategies

| Strategy | How it works | Timeout enforcement |
|---|---|---|
| **Meilisearch** | Dedicated search engine via Laravel Scout | `searchCutoffMs: 1000` in index config |
| **Eloquent** | ORM `LIKE` queries | `SET SESSION MAX_EXECUTION_TIME = 1000` |
| **Raw SQL** | `DB::select()` with optimizer hint | `/*+ MAX_EXECUTION_TIME(1000) */` |
| **PDO** | Prepared statement, minimal overhead | `/*+ MAX_EXECUTION_TIME(1000) */` |

---

## Scheduled Jobs

| Schedule | Query | Frequency |
|---|---|---|
| Re-scrape high engagement | `likes_count > 100 000` | Every 24 hours |
| Re-scrape low engagement | `likes_count ≤ 100 000` | Every 72 hours |

Both schedules use `withoutOverlapping()` to prevent pile-up if a run takes longer than expected.

---

## Testing

```bash
php artisan test
```

The test suite uses an in-memory SQLite database and `RefreshDatabase` — no external services required.

---

## Key Technical Decisions

- **Strategy Pattern** for search — each implementation behind a `SearchStrategy` interface, making it trivial to add new strategies
- **`ScraperContract` interface** — the scraper is bound in `AppServiceProvider`, fully mockable in tests
- **`readonly` constructor promotion** on the job — payload properties are immutable after dispatch
- **Horizon auth** — in `local` env any authenticated user can access `/horizon`; in production restricted to `HORIZON_ADMIN_EMAIL`
- **PHPStan level 6** + **Laravel Pint** (PSR-12) enforced across the codebase

---

## Project Structure

```
app/
  Contracts/ScraperContract.php     # Scraper interface
  Jobs/ScrapeProfileJob.php         # Queued scraping job (tries=3, backoff=60s)
  Models/Profile.php                # Scout-searchable model
  Search/
    SearchStrategy.php              # Strategy interface
    MeilisearchStrategy.php
    EloquentStrategy.php
    RawSqlStrategy.php
    PdoStrategy.php
  Services/OnlyFansScraper.php      # HTTP scraper implementation
routes/
  console.php                       # Scheduled re-scraping commands
  web.php                           # Application routes
resources/js/Pages/Profiles/        # Vue 3 + Inertia frontend
```
