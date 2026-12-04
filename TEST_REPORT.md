# Local verification — 4 December 2026 (Cambodia)

## Signal message format — latest verification

- SQLite: **50 tests, 340 assertions passed**. MySQL: **50 tests, 384 assertions passed**, using the separate test schema.
- Eight new tests verify the supplied SELL block, BUY/range/multiple-target variants, decimal formatting, sample labels, paired optional planned percentages without defaults, correct UTF-16 offsets around emoji/Khmer, escaped preview rendering, exact text/entities in mocked `sendMessage`, duplicate-send protection, immutable percentages/formatting and unchanged legacy plain-text publications.
- The heading is rendered bold via Telegram entities; no HTML/Markdown parse mode is used for operator text. Actual trade P&L is not used to populate the optional planned percentages.
- Nullable field migration applied locally. Frontend build, Blade compilation, route caching/clearing and diff whitespace checks passed.
- No real Telegram calls/messages or production activation. Actual appearance in Telegram and browser visual inspection of the new fields remain unverified; the preview HTML and outgoing payload are covered by tests.

## Production publishing extension — earlier verification

- SQLite: **42 tests, 301 assertions passed** (`php vendor/phpunit/phpunit/phpunit --no-progress`).
- MySQL 8.4.3: **42 tests, 337 assertions passed** (`php scripts/test-mysql.php`), using the separate test schema.
- The 18 new tests verify disabled migration defaults, exact Jupiter Daily Signal ID/name, owner-only activation/deactivation and approval, audit records, exact outgoing content/destination, one send despite repeated clicks, channel identity, administrator/Post Messages permission, independent signal/performance compliance gates at preview/approval/send, server and owner off switches, uncertain delivery suppression, and exclusion of actual trade amounts/references/notes from public recaps.
- News and sourced-price production sends are exercised using HTTP fakes. Private-test public-channel rejection remains enforced even with the production switch on. Test setup cannot convert a production destination, and the production migration preserves an existing private-test destination on an ID collision.
- All Telegram calls are intercepted with HTTP fakes/stray-request prevention. No real bot permission check, channel lookup or delivery was performed.
- `npm run build`, Blade compilation, route caching/clearing and `git diff --check` passed.
- Applied the new local migration, then read back: production server flag **OFF**, configured channel **-1005995187731**, owner activation **OFF**. No compliance gate was enabled during implementation.
- The owner settings form and production preview are rendered by HTTP tests. Their browser appearance was not re-inspected for this extension.
- Exact future setup, activation, deactivation and configuration-cache steps are in README.md. Actual channel access and production delivery remain unverified until separately authorized real use.

The following sections retain the original Phase 1 verification record.

## Automated workflow and safeguards

PHP 8.3.30, Laravel 13.45.0. All Telegram HTTP traffic is mocked; no bot token or real channel was used. Tests use disposable fake users/records, not app/operator accounts.

| Check | Result |
| --- | --- |
| SQLite suite, `php vendor/phpunit/phpunit/phpunit --no-progress` | 24 tests, 170 assertions passed |
| MySQL 8.4.3 suite, `php scripts/test-mysql.php` | 24 tests, 188 assertions passed; asserts MySQL connection for workflow cases |
| Full operator path | HTTP login → draft → exact preview/destination → owner approval → mock send → win/loss result → dated recap passed |
| Honest outcomes | One win and one loss reported; no-trade day has unavailable P&L; ambiguous TP/SL rejected as win without chronology and stored unverified; open/cancelled/untriggered/unverified remain separate |
| Manual Telegram logging | Original link required; manual record cannot create a repost |
| Idempotency and retries | Identical preview reused; repeated send attempts retain one mock message/attempt; permission failure safely retries after correction; timeout remains unknown with one attempt |
| Channel permissions and destinations | Private-channel identity and `can_post_messages` checked; public username blocked; allowlist and production-mode blocks tested |
| Evidence and correction retention | Frozen signal and publication text cannot be overwritten; outcome is append-only; correction retains original analysis |
| Realized account math | Demo USD sample net 42.0000; live KHR sample 9965.0000; live USD sample 22.0000 from independent fake trades; signed swap included, missing costs rejected, no account P&L in outgoing recap |
| Cambodia midnight | 00:00 ICT = 17:00 UTC previous day; includes first instant, excludes next midnight; price observation conversion and schedule conversion verified |
| Scheduling | Off by default; approved snapshot dispatches once when due; a second scheduler run does not send again |
| Access and input safety | No signup; dashboard authentication; editor cannot approve/send/change settings; compliance note required; CSRF returns 419 outside test mode; login throttling/logout; output escaping and secret masking passed |
| Interrupted send | Stale sending flagged unknown for review; recovery never resends |
| View coverage | All dashboard pages, signal details, publication preview and recap render under HTTP tests; public Khmer/English pages render |

## Build and framework checks

- `npm run build`: passed; final compiled Tailwind CSS 50.69 kB / 12.29 kB gzip, no frontend JS runtime (empty app chunk), local fonts.
- `php artisan view:cache`: passed.
- `php artisan route:cache`: passed; cache then cleared for development.
- `git diff --check`: passed (Windows CRLF-normalization notices only).
- Local MySQL application migrations and idempotent sample seed passed on isolated loopback port 3308. The test runner uses `khmer_portfolio_test`, not the app database.

## Browser checks

- Opened the actual local MySQL-backed app in the in-app browser.
- Inspected Khmer public home on desktop: clear typography, labelled sample previous-close quote, source URL, Cambodia timestamp and visible risk disclosure.
- Switched Khmer to English successfully through the real locale form.
- Inspected login at 375 × 812: stacked fields, readable labels and usable button.
- Phone home confirmed at 375 × 812; a Tailwind `container` utility collision was found and resolved with a dedicated `page-container` class. Final DOM measurement confirms 16px content gutters and no horizontal page overflow.
- Temporary browser tab and owned preview/database processes were closed after QA. Restart commands are in README.md; no staff credentials are seeded.

## Not verified / deliberately off

- No real Telegram Bot API delivery, bot setup or private-channel rights were exercised against Telegram. HTTP fakes verify adapter behavior only.
- Sequential duplicate-click tests passed; simultaneous multi-process click/load testing was not performed. MySQL row locks plus the persisted sending state provide the implementation guard.
- Authenticated dashboard visual inspection, physical inexpensive-phone performance, screen-reader usage and Khmer editorial review by a native operator are not verified. Dashboard responses/forms are covered by HTTP tests.
- Hosting/cPanel staging, queue daemons, cron, HTTPS deployment, real social URLs and broker-compliance approval are unverified. Host-specific instructions are deferred.
- No production sender, public publishing, broker connection/trade execution, private history import or Facebook posting was activated.
