# Performance Analysis — Caching & Load Behaviour (Rev. 57 + 58)

> Static review of the caching layers; no runtime benchmarks (host gate: browser/php).
> Improvements are measured by code inspection, not timing.

## 1. Caching layers in place

| Layer | Mechanism | TTL | Invalidation |
|---|---|---|---|
| RSS feed (`includes/rss.php`) | JSON file `kino/cache/rss_news[_en].json` | 60 min fresh; stale fallback on total source failure (mtime touched = 60 min backoff) | time / source success |
| Query cache (`includes/query_cache.php`, new Rev. 58) | JSON files `kino/cache/query/schedule__<md5>.json` | 60 s | `query_cache_invalidieren('schedule')` after every create/edit/delete |
| Static assets | `?v=filemtime(...)` query strings on CSS/JS (Rev. 57) | browser cache | file change |
| Panel HTML | `Cache-Control: no-store, no-cache, must-revalidate` + `Pragma: no-cache` (Rev. 58) | none | n/a |
| Frontend state | `localStorage` `ch_sched_<panel>` (accordion open state) | session | user toggles |
| LLM health probe | `LlmBridge` 30 s file cache (pre-existing Rev. 45) | 30 s | time |

## 2. Session lock release (Rev. 57)

- `rss_news_holen()` calls `session_write_close()` BEFORE blocking feed fetches
  (only on cache miss) → parallel requests of the same session are not queued.
- `footer.php` calls `session_write_close()` before the LLM health probe.
- `csrf_token()` re-opens the session transparently if a page renders a form after
  the close → no lost tokens (verified by reading `db.php` `csrf_token`).

## 3. Query-cache design review

- **Key shape:** `schedule:list:<md5(filters,date)>` and
  `schedule:timeline:<md5(filters,week)>`; tag = prefix before `:` (sanitized
  `[a-z0-9_-]`); file = `<tag>__<md5(key)>.json`. Safe for filesystem.
- **Read path:** fresh JSON < TTL → return `wert`; else run closure + store.
- **Write path:** every successful `anlegen` / `bearbeiten` / `loeschen` sets
  `$erfolg` → end of POST block calls `query_cache_invalidieren('schedule')` →
  both panels refresh together (shared tag requirement met).
- **Limits:** (1) master-data edits (film/hall/special names) elsewhere stay stale
  ≤ 60 s (Q-02, accepted); (2) files accumulate per filter/week variant; no prune
  job (Q-03, deployment note); (3) cache dir must be writable by the web server.

## 4. Eliminated blocking paths

| Before | After |
|---|---|
| RSS: 6 s timeout/feed, empty result cached over stale data | 4 s timeout, stale-cache fallback, session unlocked |
| Session held during feeds/LLM probe | `session_write_close()` before blocking I/O |
| Admin/management HTML cached by browser unpredictably | explicit `no-store` for live panel data |
| No asset versioning → stale CSS/JS after deploys | `?v=filemtime` on every CSS/JS reference |
| Schedule page ran full list + Gantt queries on every request | 60 s file cache with write invalidation |

## 5. Assessment

Score 8/10. Remaining ideas (not implemented, low priority): cache pruning cron,
shared invalidation on film/saal/special writes, optional gzip of cache files.
