# 🚀 oziScript Framework

[![CI](https://github.com/datruth14/oziScript/actions/workflows/ci.yml/badge.svg)](https://github.com/datruth14/oziScript/actions/workflows/ci.yml)

**oziScript** is a modern, component-based PHP framework designed for building high-performance PWAs and Hybrid Apps with a **"No-Script" philosophy**. Build beautiful, functional experiences by simply composing reusable widgets—no deep PHP or CSS knowledge required.

---

## ✨ Key Features

- 🧩 **Function-Based Components**: Build your UI using simple PHP functions (Widgets).
- 🌐 **Native PWA Support**: Out-of-the-box service workers, manifest, and offline support.
- 🛣️ **Pretty URLs**: Clean, path-based routing (e.g., `/about/id/1`) built-in.
- 📦 **Remote Ecosystem**: Install widgets and plugins directly from the [oziDependencies](https://github.com/datruth14/oziDependencies) repository.
- 🛠️ **Powerful CLI**: Manage your entire app life cycle with the `ozi` command-line tool.
- 🚀 **Native Device Bridge**: One JS API (`OziDevice`) across Web, PWA, Electron, Capacitor, and native Android WebView.
- 📡 **JSON API Layer**: Expose your cores as raw JSON endpoints (`/api/...`) for native apps and scripts.
- 🏗️ **Real Native Builds**: `php ozi build apk/ios` actually scaffolds Android/iOS targets, plus Electron for desktop.
- 🧱 **Large-App Ready**: PSR-4 namespaces (`Ozi\`), a service container and global accessors; existing `ozi_db_*()` calls remain compatibility shims.
- 🔐 **Built-In Security**: Auth/roles, CSRF and rate limiting are first-class helpers for `/bk/*` and `/api/*`.
- 🧾 **Operational Basics**: DB transactions with migration rollback, structured logs with request IDs, JSON error envelopes and cache-backed sessions.
- ✅ **Tested**: Dependency-free smoke tests plus PHPUnit tests on in-memory SQLite with a CI coverage gate.
- 📰 **Docs-style website**: The framework website includes a React Native.dev-inspired docs shell with shared top nav, docs sidebar, footer, and release pages powered by the same display-only release data.
- 🎨 **Premium UI Kit**: Standardized, modern widgets (gradient heroes, glass nav) styled with **Tailwind CSS** out of the box - no build step, no npm.

---

## 📥 Installation

### 1. Requirements
- PHP 8.1+
- Apache with `mod_rewrite` enabled (XAMPP/cPanel)

### 2. Setup
Download and install oziScript via Composer:
```bash
composer create-project ozi/ozi_script projectName
cd projectName
```

### 3. Serve Locally
Use the built-in development server:
```bash
php ozi serve
```
Your app is now live at `http://localhost:3000`!

---

## 🛠 Command Line Tool (ozi CLI)

The `ozi` tool is your companion for building apps.

### Manage Screens
- **Create**: `php ozi screen <name> create`
- **Delete**: `php ozi screen <name> delete`

### Manage Widgets
- **List Available**: `php ozi widget list` (Fetches from oziDependencies)
- **Search**: `php ozi widget search <query>`
- **Install**: `php ozi widget <name> install`
- **Remove**: `php ozi widget <name> remove`

### Manage Plugins
Plugins in `system_files/plugins/` come from
[`https://github.com/datruth14/oziDependencies.git`](https://github.com/datruth14/oziDependencies.git),
specifically `dependencies/plugins/<name>/` on the `main` branch.

- **List Available**: `php ozi plugin list`
- **Search**: `php ozi plugin search <query>`
- **Install**: `php ozi plugin <name> install` (e.g., `php ozi plugin carbon install`)
- **Remove**: `php ozi plugin <name> remove`

Installation uses a sparse `git clone` of that repository (with a GitHub API
fallback when `git` is unavailable). Installed plugins are registered in
`system_config.php` and fingerprinted in `system_files/deps.sha256.json`;
use `php ozi audit` to verify integrity.

### Manage JSON API Endpoints
- **Create**: `php ozi api <name> create` (creates `cores/api/<name>.php`, serves `/api/<name>`)
- **Delete**: `php ozi api <name> delete`

### Manage Backend Requests (Cores)
- **Create**: `php ozi create_bk_request <name>` (creates `cores/<name>.php` and registers it)
- **Delete**: `php ozi delete_bk_request <name>`

### Build for Other Platforms
- `php ozi build check [platform] [device-id]` (tools/config pre-flight + real-device checklist)
- `php ozi build apk https://yoursite.com` (Android WebView app, no npm needed)
- `php ozi build ios https://yoursite.com` (Capacitor scaffold, needs macOS/Xcode)
- `php ozi build android https://yoursite.com` (Capacitor scaffold)
- `php ozi build mac|windows|linux https://yoursite.com` (Electron)

Identity, package id and version for every build come from `system_files/config/app.php`.

See [docs/native-build-validation.md](docs/native-build-validation.md) for the
mandatory physical-device sign-off and
[docs/release-checklist.md](docs/release-checklist.md) for the full production
release gate.

### Audit Dependencies
- `php ozi audit` (checks installed widgets/plugins against `system_files/deps.sha256.json`)

---



## 🌐 Website Routes

The built-in framework website now includes these top-level routes:

| Route | Purpose |
| --- | --- |
| `/` | React Native.dev-inspired homepage |
| `/docs` | Getting started documentation |
| `/components` | Component and widget catalog |
| `/apis` | Backend request and JSON API reference |
| `/architecture` | Framework architecture and request flow |
| `/releases` | Release highlights from the shared release snapshot |
| `/updates` | Full release update page (same data source as `/releases`) |
| `/community` | Community links and participation |
| `/contributing` | Contribution workflow and guidelines |
| `/showcase` | Example app/use-case showcase |
| `/blog` | Project news and guides |
| `/dashboard` | Sample app screen in the docs-style shell |
| `/widget` | Widget demo page |

### Installed oziDependency widgets

The website uses real widgets copied from `oziDependencies-main/dependencies/widgets/` into `system_files/widgets/` and registered in `system_config.php`:

- `hero_section.php` - `heroSection1()..heroSection50()` (homepage uses `heroSection1()` because `heroSection49()` has static demo links)
- `navbar.php` - `navBarStyle2()` + `navBar2()` (homepage dependency navbar)
- `cardItems.php` - `cardItemStyle()` + `cardItem()` (feature/catalog cards)
- `fab.php` - `fab()` (floating Get Started button)

Required CDN assets for these widgets are loaded from `system_files/libraries/cssd.php` and `system_files/libraries/jsd.php`: Bootstrap 5, Unicons, Animate.css, plus existing Tailwind/Font Awesome/SweetAlert assets.
## 📐 Building Your App

### 1. Functional Navigation
Use the `linkTo()` helper to generate clean, pretty URLs:
```php
<a href="<?= linkTo("about&&productId=123"); ?>">View Product</a>
<!-- Generates: /about/productId/123 -->
```

### 2. Composition (No-Code Style)
In oziScript, you don't write complex HTML. You call widgets like Lego blocks in your `components/` files:

```php
// components/index.php
ozi_nav_simple("My Brand");

ozi_hero_modern(
    title: "The Future is Now",
    subTitle: "Composed entirely using Ozi Widgets.",
    btnText: "Join Now"
);

// 3. Using a Plugin (e.g., mailer)
// OziMailer("contact@example.com", "Subject");

ozi_footer_clean();
```

### 3. Accessing Data
Pretty URL parameters are automatically parsed into the `$_GET` superglobal:
```php
// URL: /product/id/99
echo $_GET['id']; // Outputs: 99
```

### 4. Native Device Features (One Codebase)
Every screen automatically gets a global `OziDevice` object. Use the same
calls on Web, PWA, Electron, iOS and Android:
```html
<script>
  OziDevice.getBattery().then(b => console.log(b.level + '%'));
  OziDevice.vibrate(200);
  OziDevice.toast("Saved");
  OziDevice.store.set("token", "abc").then(() => OziDevice.store.get("token"));
  OziDevice.share({ title: "My App", url: "https://example.com" });
</script>
```

### 5. Backend Cores (Business Logic)
All backend code lives in `cores/`, never in `system_files/`. Create one with
`php ozi create_bk_request saveOrder`, then put your database/business logic in
`cores/saveOrder.php`:

```php
// cores/saveOrder.php — caller parameters are in scope (and in $params)
return ['saved' => true, 'id' => $id ?? null];
```

Call it from a screen/component or from a client:

```php
$data = call_bk_request('saveOrder', ['id' => 12]);
```
```bash
curl https://yoursite.com/bk/saveOrder/id/12
```
In markup, use `bkLink('saveOrder', ['id' => 12])` to generate that URL.

`create_bk_request.php` holds the registry of named cores;
`call_bk_request.php` dispatches them and returns JSON. Neither file needs
manual editing — the CLI keeps the registry in sync.

#### Screen-scoped cores (e.g. `login_handler.php`)

A core can be locked to the screen that is allowed to use it:

```bash
php ozi screen login create
php ozi create_bk_request login_handler
php ozi create_bk_request trackingin_handler
php ozi create_bk_request payment_handler
```

```
screens/login   ->  login() in view.php  ->  components/login.php
                                                   |
                                                   +--> call_bk_request('login_handler', $params)
                                                   +--> call_bk_request('trackingin_handler', $params)
                                                   +--> call_bk_request('payment_handler', $params)
                                                            |
                                                            +--> cores/<name>.php
```

Each core opts into its screen:

```php
<?php
// cores/login_handler.php
if (!defined('OZI_CORE_ALLOWED')) { http_response_code(403); exit('Direct access forbidden.'); }
ozi_core_require_screen('login');

// $email and $password are normal variables here (also in $params)
return ['loggedIn' => password_verify($password, $hash)];
```

* **Direct PHP call** from `components/login.php` works while `/login` renders:
  ```php
  $result = call_bk_request('login_handler', ['email' => $_POST['email'], 'password' => $_POST['password']]);
  ```
* **AJAX call** carries a token issued by that screen:
  ```php
  <!-- components/login.php -->
  <script>
  const BK_TOKEN = <?= json_encode(ozi_screen_token('login')) ?>;
  fetch('/bk/login_handler', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ bk_token: BK_TOKEN, email: email, password: password })
  }).then(r => r.json()).then(console.log);
  </script>
  ```
* `/bk/login_handler` from any other screen (or without the token) returns a
  JSON error. A direct hit on `/cores/login_handler.php` is blocked by
  `cores/.htaccess` and the `OZI_CORE_ALLOWED` guard.

A different core simply names a different screen:

| Core file                        | Guard                              | Callable from |
|----------------------------------|------------------------------------|---------------|
| `cores/login_handler.php`        | `ozi_core_require_screen('login')` | `/login`      |
| `cores/trackingin_handler.php`   | `ozi_core_require_screen('track')` | `/track`      |
| `cores/payment_handler.php`      | `ozi_core_require_screen('checkout')` | `/checkout` |
| `cores/report_handler.php`       | `ozi_core_require_screen('admin', 'dashboard')` | both screens |

### 6. Services, auth and security

New namespaced code lives in `src/` and is loaded through a dependency-free
PSR-4 loader (`Ozi\` → `src/`). Composer uses the same mapping. Cores can keep
using globals, or call services through the container:

```php
$auth = ozi_service('auth');              // Ozi\Auth\Auth
$db   = ozi_service('db');                // lazy OziDbStore wrapper
ozi_log('info', 'order created', ['id' => $id]);
```

`ozi_db_*()` remains auto-loaded as a compatibility shim, so older cores and
ToApp-style apps keep working unchanged.

Auth, roles, CSRF and rate limiting are available everywhere:

```php
ozi_auth()->login(['id' => 12], ['editor']);
ozi_auth()->requireRole('editor');
$token = ozi_csrf_token();                // include as csrf_token in POSTs
echo ozi_csrf_field();                    // hidden field for normal forms
```

`/bk/*` and `/api/*` requests are rate-limited by IP and verify `csrf_token` on
POST/PUT/PATCH/DELETE by default. CLI calls are exempt. Configure with
`CSRF_ENABLED`, `RATE_LIMIT_ENABLED`, `RATE_LIMIT_MAX` and `RATE_LIMIT_WINDOW`
in `.env`. Errors from these paths use a consistent envelope with `status`,
`message`, `code`, `request` (when applicable) and `request_id`.

Sessions use a shared file path by default. For multi-instance deployments:

```dotenv
SESSION_DRIVER=redis
REDIS_HOST=redis.internal
REDIS_PORT=6379
```

### 7. Database (one file: `database.sql`)

Every app ships with exactly **one** database file: `database.sql`.

It is a real SQLite database with the `todos` and `app_settings` tables already
inside it. There is no `database.json`, `database.sqlite`, or
`database.mysql.sql`, and there is no JSON fallback.

All database configuration lives in `system_files/config/db_config.php`.
That file is auto-loaded by `system_config.php`, so no `require` is needed:

```php
$todos = ozi_db_all('todos');
$id    = ozi_db_insert('todos', ['text' => 'Buy milk', 'done' => 0]);
$todo  = ozi_db_find('todos', $id);
ozi_db_update('todos', $id, ['done' => 1]);
ozi_db_delete('todos', $id);
```

Raw prepared SQL is available too:

```php
$rows     = ozi_db_query('SELECT * FROM todos WHERE done = ?', [0]);
$affected = ozi_db_exec('UPDATE todos SET done = ? WHERE id = ?', [1, $id]);
```

Multi-step writes can use a transaction with automatic rollback:

```php
$id = ozi_db_transaction(function ($db) {
    $id = $db->insert('todos', ['text' => 'Buy milk', 'done' => 0]);
    $db->insert('app_settings', ['key' => 'last_todo', 'value' => (string) $id]);
    return $id;
});
```

`$conn` and `$db` are lazy aliases too, so `$conn->query($sql, $params)` works.
For the raw driver object use `ozi_db()->pdo()` or `ozi_db()->mysqli()`.

Check that the database boots with `/api/db_status`.

To switch to MySQL, edit `system_files/config/db_config.php`:

```php
'driver' => 'mysql',
'mysql' => [
    'host'    => 'localhost',
    'port'    => 3306,
    'name'    => 'my_app',
    'user'    => 'root',
    'pass'    => '',
    'charset' => 'utf8mb4',
],
```

Create the tables once in your MySQL database:

```sql
CREATE TABLE todos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    text VARCHAR(200) NOT NULL,
    done TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE app_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    `key` VARCHAR(100) NOT NULL UNIQUE,
    value TEXT
);
```

The same `ozi_db_*` calls keep working, so you do not rewrite your cores.
The default SQLite driver requires `pdo_sqlite`; if it is missing you get a
clear error telling you to enable it or switch to MySQL.

### 8. Environment and secrets

Defaults stay in `system_files/config/app.php` and
`system_files/config/db_config.php`. Copy `.env.example` to `.env` for local or
production overrides — `.env` is gitignored, so passwords never enter Git.

```bash
cp .env.example .env
```

Common values:

```dotenv
DB_DRIVER=mysql
DB_HOST=localhost
DB_NAME=my_app
DB_USER=my_user
DB_PASS=secret
APP_SERVER_URL=https://myapp.example.com
API_ALLOWED_ORIGINS=https://myapp.example.com,https://admin.example.com
```

`DB_FILE` also accepts `:memory:` for tests. Relative paths resolve from the
project root.

### 9. Migrations

`database.sql` remains the only shipped database. For changes after launch,
add a versioned file in `system_files/migrations/` and apply it:

```bash
php ozi db migrate
php ozi db status
```

Return `['up' => ..., 'down' => ...]` from a migration to make it reversible,
then undo one version with `php ozi db rollback <version>`. Applied versions are
tracked in `ozi_migrations`, so re-running is safe.

### 10. Hardening for production

- Cores stay in `/cores`. Apache is protected by `cores/.htaccess`. On Nginx
  add this to your server block:
  ```nginx
  location ^~ /cores/ { deny all; return 403; }
  ```
- JSON responses are **same-origin only** by default. Add exact origins to
  `API_ALLOWED_ORIGINS`; use `*` only for genuinely public APIs.
- Never commit `.env`. Keep database credentials out of tracked PHP files.

### 11. Tests and CI

```bash
composer install
php tests/run.php                                  # lint + smoke tests; SQLite when available
vendor/bin/phpunit --coverage-clover=build/coverage/clover.xml
php tests/check_coverage.php build/coverage/clover.xml 80
bash tests/smoke.sh                                # HTTP smoke test on port 3999
php ozi build check apk <device-id>                # native pre-flight + device checklist
```

GitHub Actions runs all of these on every push and pull request (PHP 8.3,
`pdo_sqlite` and PCOV). PHPUnit tests cover each `src/` service (container,
auth, CSRF, rate limiter, logger, sessions, DB facade) and the core dispatcher
against an in-memory SQLite database. CI fails if `src/` line coverage drops
below 80%. Native builds are checked for tools/config in CI; physical-device
validation is a documented manual release gate in
[docs/native-build-validation.md](docs/native-build-validation.md).

The DB helper tests will run fully in CI; this sandbox still has no
`pdo_sqlite`, so real SQLite calls can’t execute here. `tests/run.php` prints
that note and skips only the DB assertions when the extension is missing.

### 12. JSON API for Native Apps
Cores are also reusable as raw JSON endpoints reachable by your native screen, AJAX, or any script:
```php
// cores/api/status.php
api_require_method('GET');
api_response(['status' => 'ok', 'version' => ozi_app_config('version')]);
```
```bash
curl https://yoursite.com/api/status
```

---

## 📂 Project Structure

- `assets/`: Media, icons, and local styles.
- `components/`: Pure logic/UI functions for your pages.
- `screens/`: Route entry points (automatically handled).
- `cores/`: **All backend business logic and database work.**
- `cores/<name>.php`: Named backend requests (`/bk/<name>`, `call_bk_request('<name>')`).
- `cores/api/`: JSON API endpoint cores (`/api/<name>`, `/api/db_status`).
- `database.sql`: The one default database (SQLite file).
- `.env.example`: Template for local secrets; copy to gitignored `.env`.
- `src/`: Namespaced PSR-4 services (`Ozi\Container`, `Ozi\Auth`, `Ozi\Security`, `Ozi\Log`, `Ozi\Session`, `Ozi\Database`).
- `system_files/`: Framework libraries, config, plugins and installed widgets — no app backend.
- `system_files/config/app.php`: Single app config (name, version, package id, build URL, security/logging).
- `system_files/config/db_config.php`: The only DB config/switch + auto-loaded `ozi_db_*` helpers.
- `system_files/config/env.php`: Dependency-free `.env` loader.
- `system_files/migrations/`: Optional versioned DB migrations.
- `tests/`: Lint, smoke, PHPUnit unit tests and the coverage gate.
- `phpunit.xml.dist`: PHPUnit config with `src/` coverage.
- `docs/native-build-validation.md`: Physical-device validation steps.
- `docs/release-checklist.md`: Production release sign-off template.
- `.github/workflows/ci.yml`: CI for lint, SQLite tests, coverage gate and smoke tests.
- `system_files/libraries/api.php`: JSON API layer (`api_response`, `api_input`, `ApiDispatch`).
- `system_files/libraries/device_bridge.php`: `OziDevice` platform bridge.
- `system_files/deps.sha256.json`: Integrity manifest for installed widgets/plugins.
- `view.php`: Central registry for your screen functions.
- `system_config.php`: Global configuration and auto-loading.
- `ui_config.php`: App entry point configuration (HTML shell + URL short-circuits).
- `index.php`: Main page renderer that requires `system_config.php`.
- `main.js`: JavaScript for user custom settings.
- `offline.html`: Offline page shown when the user is offline.
- `sw.js`: Service worker configuration for the PWA.
- `create_bk_request.php`: Registry of backend requests (managed by the CLI).
- `call_bk_request.php`: Calls/dispatches a registered backend request.
- `composer.json`: Composer configuration.
- `manifest.json`: PWA manifest.
- `ozi`: CLI entry point for commands in `system_files/libraries/ozi_comands/`.


---

## 🌟 Vision
oziScript aims to be the go-to framework for designers and creators. By abstracting complexity into a searchable marketplace of widgets and plugins, we empower anyone to build "App-Store ready" applications using just a few lines of functional code.

---

## 📝 License
MIT License. Free for personal and commercial use.

#OziScript #PHP #PWA #NoCode #WebDevelopment #HybridApps

---

## 🎥 Tutorials & Learning
Watch our video tutorials to master oziScript:
- [Ozi Script YouTube Channel](https://www.youtube.com/watch?v=9T42YqABTM0)
