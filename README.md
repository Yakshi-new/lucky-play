# LuckyPlay Workspace Guide

LuckyPlay is a free-to-play, non-gambling virtual coin prediction entertainment platform (no real-money deposits, cash withdrawals, redeemable coins, or P2P transfers). It consists of a Laravel 13 backend (`backend/`) and a Kotlin Jetpack Compose Android app (`android/`), plus Windows local orchestration scripts in the repository root.

## Repository Layout

- `backend/` — Laravel 13 (PHP 8.3) modular monolith: REST API (`/api/v1/*`), Blade public & player web UI, separate RBAC Admin portal (`/admin/*`), Laravel Reverb WebSockets, and 60-second round engine.
  - Note: `backend/AGENTS.md` contains Laravel Boost / PHP / Pint / PHPUnit guidelines that apply when working inside `backend/`.
- `android/` — Native Android app (`com.luckyplay.app`, `minSdk = 26`, `targetSdk = 35`, Java 17) using Jetpack Compose, Material 3, Navigation Compose, Retrofit/OkHttp, DataStore, and a custom OkHttp Reverb WebSocket client.
- `.dev-tools/` — Local Windows dev binaries/logs (`php83/php.exe`, `gradle/`, `logs/`, `luckyplay.pids`; gitignored).
- Root PowerShell scripts:
  - `start-local.ps1` — Starts the single Laravel HTTP server (`0.0.0.0:8000`) via `.dev-tools\php83\php.exe` by default (Single-Server Mode); pass `-WithRealtime` to also start Reverb (`8080`), `luckyplay:rounds-daemon`, and `queue:work`.
  - `stop-local.ps1` — Stops processes tracked in `.dev-tools\luckyplay.pids`.
  - `build-phone-apk.ps1` — Auto-detects LAN IPv4 (or accepts `-LanIp <IP>`), runs `testDebugUnitTest` + `assembleDebug` (skip tests with `-SkipTests`), and installs via `adb` unless `-NoInstall` is passed.
  - `build-render-apk.ps1` — Builds a signed Release APK for a hosted `-ServerUrl` (e.g. Render HTTPS URL) and copies it to `backend/public/downloads/luckyplay-release.apk` for footer downloads (`/download/app`).
  - `render.yaml` + `backend/Dockerfile` — Single-Server Docker deployment blueprint for Render with external MySQL and SMTP.

## Common Commands

### Backend (`backend/`)
- Run tests (uses in-memory SQLite via `phpunit.xml`):
  `php artisan test` (or `..\..\.dev-tools\php83\php.exe artisan test` on Windows if `php` is not on `PATH`)
- Format modified PHP files before finalizing:
  `vendor/bin/pint --dirty --format agent`
- Build frontend assets (Tailwind CSS v3 + vendored `pusher.min.js` & `echo.iife.js`, zero external CDNs):
  `npm run build`
- Reconcile wallet balances against immutable transaction ledger:
  `php artisan luckyplay:reconcile-wallets`
- Single round-engine tick (useful outside daemon):
  `php artisan luckyplay:rounds-tick`

### Android (`android/`)
- Run unit tests and build debug APK:
  `.\gradlew.bat testDebugUnitTest assembleDebug`
- Build release APK:
  `.\gradlew.bat assembleRelease`
- Build and configure for physical phone on LAN:
  `.\build-phone-apk.ps1` (supports `-LanIp`, `-SkipTests`, `-NoInstall`)
- Debug build properties: `-PLUCKYPLAY_API_URL` (defaults to `http://10.0.2.2:8000/`) and `-PLUCKYPLAY_REVERB_HOST` (defaults to `10.0.2.2`), Reverb port `8080`, app key `luckyplay-key`.

## Backend Architecture (`backend/app/`)

Domain logic lives under `app/Modules/` rather than flat `Models/`/`Services/` folders:
- `Modules/Auth/` — `GuestAuthService` (HMAC-keyed device fingerprint, initial 500 Lucky Coins once per `device_id`), `OtpService` (6-digit HMAC-SHA256 OTP, 5-min expiry, 60s resend cooldown, max 5 attempts; converts guest in-place and awards +2,000 bonus once), `EnsureUserIsActive` middleware.
- `Modules/Wallet/` — `WalletService`, `DailyRewardService` (1 claim per `Asia/Kolkata` calendar day), `CoinWallet`, `CoinTransaction` (immutable ledger; every debit/credit must be atomic with ledger entries).
- `Modules/Games/` — `RoundEngineService` (60s rounds, cache lock per game, `STATUS_OPEN` -> `STATUS_PUBLISHED`, plus `ensureFreshOpenRound` & `tickExpiredRoundsIfNeeded` for daemonless Single-Server Mode), `CsprngResultGenerator` (implements `ResultGeneratorInterface`, stores `rng_proof_hash`), `PredictionService` (idempotent predictions via `Idempotency-Key`, atomic debit, `ROUND_LOCKED` / `INSUFFICIENT_BALANCE` / `GUEST_REGISTRATION_REQUIRED` guards), `GameCacheService` (caches plain arrays because Laravel 13 sets `'serializable_classes' => false`).
- `Modules/Realtime/` — Broadcast events on public `game.{slug}` (`RoundOpened`, `RoundLocked`, `ResultPublished`) and private `private-user.{userId}` (`WalletUpdated`, `PredictionConfirmed`, `NotificationReceived`).
- `Modules/PublicSite/` — Public Blade pages, `PlayerWebController`, `EnsureAgeVerified` middleware (prepended to `web` group before `AuthenticatesRequests`).
- `Modules/Admin/` — Separate `admin` guard (`AdminAuthenticate`, `RequireAdminPermission` RBAC middleware, `AdminAuditService`).
- `Http/Controllers/Api/V1/` — Sanctum-authenticated REST API endpoints mapped in `routes/api.php`.

## Android Architecture (`android/app/src/main/java/com/luckyplay/app/`)

- `di/AppContainer.kt` — Manual DI container (`SessionDataStore`, `OkHttpClient` with `AuthInterceptor`, `LuckyPlayApiService`, `ReverbWebSocketClient`, `LuckyPlayRepository`).
- `data/` — Retrofit DTOs (`data/api/dto/ApiDtos.kt`), local DataStore & endpoint switcher (`data/local/`), Pusher-protocol Reverb client (`data/realtime/ReverbWebSocketClient.kt`).
- `ui/` — Jetpack Compose screens (`ui/screens/`), ViewModels (`ui/viewmodel/`), navigation (`ui/navigation/LuckyPlayNav.kt`), theme (`ui/theme/Theme.kt`).

## Project Conventions & Guardrails

- **Non-gambling compliance**: Preserve the flags in `config/luckyplay.php` (`real_money_gambling`, `real_money_deposits`, `cash_withdrawals`, `redeemable_coins`, `peer_to_peer_transfers` all `false`). Never add real-money mechanics or live admin result overrides (`allow_test_result_override` must remain `false` in production/staging).
- **Timestamps**: Store and send UTC (`*_utc`); format display timestamps in `Asia/Kolkata` (`*_ist`) per `config/luckyplay.php`.
- **Zero-CDN Web Assets**: Public and admin Blade layouts must reference local compiled/vendored assets (`public/css/luckyplay.css`, `public/vendor/luckyplay/`) rather than external CDNs.
- **Laravel 13 Cache**: Keep `GameCacheService` caching plain arrays rather than serialized Eloquent models.
- **Database Seeding**: Core seeders are `DatabaseSeeder`, `AdminRbacSeeder`, `GameSeeder`, and `SystemSettingSeeder`.
