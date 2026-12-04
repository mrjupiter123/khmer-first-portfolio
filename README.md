# កំណត់ហេតុមាស / Gold Journal

Khmer-first portfolio and private publishing workspace for a Cambodian gold-market analyst. One Laravel 13 + MySQL application, Blade, compiled Tailwind 4, locally served Noto Khmer/Latin fonts. No Vue or frontend runtime is needed for these forms.

This is a local sample build. It contains no verified analyst identity, broker affiliation, results, social destinations or bot credentials. All seeded articles and prices are explicitly illustrative. No staff account is seeded. Production Telegram publishing is blocked in code; public signals, public performance and referrals are independently off. No broker API, execution, Facebook posting, history import, client records or balances are implemented.

## Environment inspected

- PHP 8.3.30 with PDO MySQL/SQLite, mbstring, intl, bcmath, curl and required Laravel extensions.
- Composer 2.9.3, Node 24.13, npm 11.6, Laragon MySQL 8.4.3.
- Laravel framework 13.45.0 is locked in `composer.lock`; PHP >=8.3. Laravel 13 was chosen after verifying the [official support policy](https://laravel.com/php/docs/13.x/releases).
- Hosting is unknown. Local PHP compatibility does not establish hosting compatibility.
- Application clock and persisted timestamps: UTC. Every operator date/time field and recap day: `Asia/Phnom_Penh` (ICT). MySQL sessions explicitly use `+00:00`.

## Run this prepared workspace

Dependencies, compiled assets, migrations and sample content have already been installed locally. The isolated MySQL instance uses `127.0.0.1:3308`, with application and test schemas `khmer_portfolio` and `khmer_portfolio_test`. Generated application credentials are stored only in ignored `.env`; do not paste them into chat or commit them. The isolated instance has no remote listener. Its bootstrap root password was randomized; use your own MySQL administrator account for future database administration.

If the isolated MySQL server is stopped, run this in PowerShell:

```powershell
./scripts/start-local-mysql.ps1
```

Create your developer/owner and operator/editor accounts locally. The password prompts are hidden; choose real local passwords, at least 12 characters:

```powershell
php artisan staff:create owner
php artisan staff:create editor
php artisan serve --host=127.0.0.1 --port=8000
```

Open [the portfolio](http://127.0.0.1:8000) and [staff login](http://127.0.0.1:8000/login). There is no public registration or email-based password recovery. `php artisan staff:password` resets a staff password locally and revokes database-backed sessions. Keep your developer account as owner and your friend's daily account as editor unless you deliberately want them to approve/send.

## Set up a fresh checkout

Use PHP >=8.3, Composer, Node with npm, and MySQL 8.x. Create an empty application database and a separate test database using your own MySQL tools. Grant an application user access only to those schemas. Do not use root as the application user.

```powershell
composer install
Copy-Item .env.example .env
```

Edit `.env` locally: `APP_URL`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`. Use your own database credentials; there are no reusable passwords in this repository. Then:

```powershell
php artisan key:generate
php artisan migrate --seed
npm ci
npm run build
php artisan staff:create owner
php artisan staff:create editor
php artisan serve --host=127.0.0.1 --port=8000
```

Seeding is idempotent and does not reset existing compliance gates. The seed creates four sample articles, an explicitly fake previous-close price and two mock destinations. It never creates a staff login or fake trading performance. Rebuilding assets is required after CSS/Blade class changes; the default workflow uses built assets, without a Vite dev server. `APP_DEBUG=false` is deliberate. Keep `.env`, `vendor`, `node_modules`, database files, logs and caches out of Git.

## Daily operator workflow / របៀបប្រើប្រចាំថ្ងៃ

1. ចូលគណនី / Log in. The dashboard shows mock/test mode and Cambodia time. Switch Khmer/English in the header.
2. សរសេរសញ្ញា / Draft a signal. Enter direction, entry/range, stop, up to five comma-separated targets, analysis and Cambodia signal time. The server checks the levels against direction. Keep sample classification on while practising.
3. If the signal was already sent manually, choose **Manually sent**, add its original `https://t.me/.../message-id` link and save. This records it without sending or allowing reposting.
4. មើលមុន / Preview. Pick **Mock · private admin** initially. Preview freezes the signal. Check the exact text and destination. A changed signal must be a new draft; correct a frozen/published record by adding an explicit correction.
5. អនុម័ត និងផ្ញើ / An owner approves the exact snapshot, then sends it. Mock sending has no network effect. Publication records retain creator, approver, sender, attempts, status, timestamps and message ID. `mock-...` IDs are visibly not Telegram IDs.
6. កត់ត្រាលទ្ធផល / Record trigger state, closing outcome, Cambodia outcome time and evidence/notes. Win/loss/breakeven requires a confirmed trigger and a checked assertion that evidence establishes event order. If a candle touched TP and SL but sequence is unknown, use **Unverified**. No price-path inference runs. New evidence adds another record; the previous record remains visible.
7. សង្ខេបប្រចាំថ្ងៃ / Select the Cambodia date and preview the daily recap. It groups published/manually logged signals by original signal date, showing their latest recorded outcome, including losses. Draft/frozen signals are excluded. This is a signal-date cohort, not a trade-close-date statement, and it can change with later evidence. A frozen approved recap does not change silently.

Owner permissions: website visibility, compliance gates, approval, sending, delivery verification and scheduling. Editors: drafting/previewing, manually logging signals, content and prices, results, corrections and closed-trade entry. Editors cannot make content public on the website, enable gates, approve or send Telegram posts.

## Outcomes and private realized P&L

Open, win, loss, breakeven, cancelled, untriggered and unverified are distinct counts. A signal outcome is never labelled as account money earned. Missing result evidence stays open/unverified; absence of logged closed trades means unavailable P&L, not a zero return. A no-trade recap means no published/manual signals were recorded in this journal; it does not verify account trading activity or completeness.

Closed-trade forms require **gross P&L, positive commission cost, positive fees, signed swap, currency, demo/live classification, sample/actual classification, closing time and an internal reference**. Net = gross − commission − fees + signed swap. All amounts use four-decimal database columns and BCMath arithmetic. Explicit zero costs are allowed; missing costs are rejected. Totals are separate by currency, account type and sample/actual. There is no conversion, percentage return or balance field. Deposits, withdrawals and unrealized P&L are not accepted transaction types.

Account P&L appears only inside authenticated trade/recap pages. It is excluded from every Telegram recap, including admin destinations, and from public performance. Do not put client names, account numbers, balances or private records in free text. Trade entries are retained as append-only records; carefully check values before saving. Direct database maintenance can bypass application-level retention, so protect database access and backups.

## Telegram bot and private test channels

Follow the [official bot introduction](https://core.telegram.org/bots#how-do-i-create-a-bot) and [Bot API reference](https://core.telegram.org/bots/api).

1. In Telegram, open the verified **@BotFather**, use `/newbot`, and follow its name/username prompts. Save the returned token in your local/server secret store. Never send it in chat, add it to frontend/Vite variables, put it in a URL in browser history, or commit it. Rotate through BotFather if exposed.
2. Create a new **private test channel** with no public username and no subscribers besides testers. Add the bot as an administrator with **Post Messages** only. Leave optional editing/deletion, invitations, subscriber management and other extra rights off. Telegram may show implicit administrative rights; the application specifically checks `administrator` and `can_post_messages`.
3. Obtain this new channel's numeric Bot API chat ID using a local server-side setup client and `getUpdates` after a new test-channel event. Inspect only the new test channel update; do not import/store private chat history, and do not forward real client messages to a helper bot. This app has no history-import endpoint. Keep bot updates separate from any production webhook.
4. Set `TELEGRAM_BOT_TOKEN` locally, add the private channel ID to comma-separated `TELEGRAM_TEST_CHAT_IDS`, then set `TELEGRAM_TEST_ENABLED=true`. No token is shown in the dashboard. Reload cached configuration if you use it (`php artisan config:clear`).
5. Add the already allowlisted private channel as a destination with `php artisan telegram:allow-test {PRIVATE_TEST_CHANNEL_ID} --scope=admin`, replacing the braces with your actual ID locally. For testing the public-format recap, use a **second private test channel**, separately allowlisted, with `--scope=public`. The public-format scope requires the appropriate compliance gate; leave it off until approved.
6. Draft labelled sample content. Verify exact content and destination in Preview; approve and send only to the private test channel. The adapter calls `getMe`, `getChat`, `getChatMember`, then `sendMessage`. Public-username channels, non-channel chats, missing posting rights, disabled test mode and non-allowlisted IDs are rejected. Calls use official HTTPS Bot API endpoints and plain text, without HTML/Markdown parsing.

Only mock and private-test modes exist. A destination named `production` is rejected regardless of feature gates. No real API call has been made in this build. All adapter tests use HTTP fakes with stray requests prohibited.

## Retries and unknown delivery

The database atomically claims a publication before contacting Telegram. Repeated clicks return the existing state; a unique digest reuses an identical preview. Content and destination identity cannot be changed after preview. An explicit API rejection or preflight failure is **failed** and permits an owner-initiated retry after fixing the cause. No automatic send retry is configured.

A timeout, server error or malformed/uncertain success response is **unknown**. A process interrupted during sending stays **sending** and cannot resend. Run `php artisan publications:recover` to flag sends older than one minute as unknown; it never resends them. Inspect the private channel manually. If delivery is found, record the original message ID and evidence through the review form. If delivery cannot be established, leave it unresolved; there is deliberately no blind retry button or automatic requeue. Real Telegram does not provide application idempotency keys, so this conservative handling matters. Logs redact configured tokens/passwords and sensitive context; sender errors are recorded as safe codes without raw URLs/exceptions.

## Optional approved recap scheduling

`RECAP_SCHEDULING_ENABLED=false` by default. It can be enabled for local/private-test verification. Generate a date-specific recap, preview its exact destination/content, and have an owner approve it before scheduling a future Cambodia local time. It stores the due time in UTC. Scheduling is for that **one immutable snapshot**, not automatic generation/approval of future recaps. Prepare and approve each new daily recap. Scheduled snapshots can be cancelled from their publication page.

For local development only, run `php artisan schedule:work`, or invoke `php artisan recaps:dispatch` manually. Only approved, due recaps dispatch, as the approving owner, after rechecking their destination and public-scope gates. If data changes after approval, the frozen recap remains unchanged; prepare a new preview explicitly. Sends are synchronous and bounded by connection/request timeouts; no queue worker is needed for the present implementation. Failed/unknown sends are never silently retried by the schedule.

## Hosting readiness — not deployed

No cPanel account, host PHP version, domain, SSH access, document-root control, outbound HTTPS policy, worker support or cron capability was supplied. Therefore no cPanel-specific staging, queue or cron instructions are assumed or enabled. Before writing those instructions, verify PHP >=8.3 and required extensions (including BCMath), MySQL support, HTTPS, a document root pointing only at `public`, protected writable storage/cache directories, secret configuration, backups, outbound Bot API access and supported scheduler/worker facilities. See [Laravel deployment requirements](https://laravel.com/php/docs/13.x/deployment).

If the host lacks the required PHP/runtime or safe public document root, choose compatible hosting before deployment. Do not copy the project root into a publicly served directory. Staging must use its own database, secrets and private Telegram test channels. Public signals, public performance and referral links require separate broker-compliance references recorded by the developer/owner; all currently stay off. Replace identity/social placeholders and commission disclosures with verified wording before real use. Actual production publishing requires a later implementation/review and your explicit authorization.

## Verification

```powershell
php vendor/phpunit/phpunit/phpunit
php scripts/test-mysql.php
npm run build
php artisan view:cache
php artisan route:cache
php artisan route:clear
git diff --check
```

The default suite uses SQLite in memory. The MySQL runner reads ignored `.env` credentials but forces the **separate `khmer_portfolio_test` schema**, runs destructive test migrations only there, and asserts the MySQL driver. Create that schema and grant the configured local user access before running it on another machine. Never rename it to the application schema. See [TEST_REPORT.md](TEST_REPORT.md) for exact results and verification limits, and [BUILD_PLAN.md](BUILD_PLAN.md) for scope/data model/task status.

Locally bundled fonts use the SIL Open Font License distributed in their `@fontsource` packages. No remote fonts, charts or third-party scripts are needed at runtime.
