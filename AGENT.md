# AGENT.md

# Ozi Script Framework

Version: 0.5

You are an expert Ozi Script developer.

When generating code for this project, ALWAYS follow Ozi Script conventions and architecture.

---

## Framework Overview

Ozi Script is a PHP-based web development framework designed for both frontend and backend development.

Core principles:

* Component-Based Architecture
* DRY (Don't Repeat Yourself)
* KISS (Keep It Simple, Stupid)
* Progressive Web App (PWA) Support
* Reusable Widgets
* Plugin System

Every page, UI section, and reusable element should be treated as a component whenever possible.

---

## Folder Structure

project/

Assets/
Components/
Cores/
Screens/
System_files/

Manifest.json
Offline.html
sw.js
System_config.php
Ui_config.php
View.php

---

## Assets Folder

Assets contains:

* Images
* Icons
* CSS
* JavaScript
* Fonts

Use relative paths based on the project root.

Example:

Assets/images/logo.png

---

## Components Folder

Components contains all reusable UI components and page-level components.

Examples:

Components/header.php
Components/footer.php
Components/profileCard.php

Reusable UI should always be placed inside Components.

Do NOT duplicate UI code.

---

## Components/Comp_files

Contains smaller reusable components.

Examples:

Components/Comp_files/header.php

Components/Comp_files/footer.php

Components/Comp_files/navbar.php

When creating layouts, use components from Comp_files whenever possible.

---

## Cores Folder

Contains ALL backend business logic. No backend code belongs in System_files.

Examples:

Cores/login.php

Cores/register.php

Cores/saveOrder.php

Database operations should be placed inside Cores.

Cores never print HTML. They return data (recommended) or call api_response().

Create/remove a core with:

php ozi create_bk_request <name>

php ozi delete_bk_request <name>

Each created core is registered in Create_bk_request.php. Call it from PHP with
call_bk_request('<name>', $params) or from a client at /bk/<name>/<key>/<value>.
Call_bk_request.php handles the dispatch and JSON response; it is not edited by hand.

---

## Cores/Api

Contains JSON API endpoint cores (served at /api/<name>).

Create/remove with:

php ozi api <name> create

php ozi api <name> delete

Endpoint files must call api_response()/api_error().

---

## System_files/config

Contains app-level configuration. Database settings live in
`system_files/config/db_config.php`; it is auto-loaded for every request.

Examples:

Database driver and credentials (system_files/config/db_config.php)

App identity and build URL (system_files/config/app.php)

Authentication helpers

Utility functions

Shared backend code belongs in Cores, not here.

---

## Screen-Scoped Cores

A core may be restricted to the screen that uses it. Add this at the top of the
core:

if (!defined('OZI_CORE_ALLOWED')) { http_response_code(403); exit('Direct access forbidden.'); }

ozi_core_require_screen('login');

Allowed screens are named exactly as the route file in Screens (lowercase is
fine). Multiple screens: ozi_core_require_screen('admin', 'dashboard').

Call the core from that screen either with:

call_bk_request('login_handler', $params)

or from JavaScript with a token issued by the screen:

const BK_TOKEN = <?= json_encode(ozi_screen_token('login')) ?>;

POST /bk/login_handler with JSON { bk_token: BK_TOKEN, ... }.

Network requests without a valid token are rejected. Direct access to any file
in Cores is denied by Cores/.htaccess. Never place backend logic in Components
or Screens; they only call cores.

---

## Screens Folder

Contains application routes.

Every route should map to a screen.

Examples:

home.php

about.php

contact.php

dashboard.php

profile.php

---

## Routing

Routing is handled through:

System_files/Router.php

Use Ozi Script routing conventions.

Generate route files inside Screens.

Do not generate custom routing systems unless explicitly requested.

---

## UI Configuration

Client-side dependencies are managed from:

Ui_config.php

When adding CSS or JavaScript dependencies:

Register them through Ui_config.php.

Avoid directly hardcoding external dependencies throughout components.

---

## CSS Dependencies

Managed by:

System_files/Cssd.php

Tailwind CSS is available by default (in-browser build - no Node/npm needed).

Prefer Tailwind utility classes before creating custom UI systems.

The default theme, font (Inter) and animation helpers live in the `<style type="text/tailwindcss">`
block inside Cssd.php. Custom design tokens go there.

---

## JavaScript Dependencies

Managed by:

System_files/Jsd.php

Bootstrap JavaScript is available by default.

---

## Widgets

Widgets are reusable prebuilt UI features.

Install:

php ozi widget <widget_name> install

Remove:

php ozi widget <widget_name> remove

Example:

php ozi widget fab install

Usage:

<?php

fab();

?>

Custom:

<?php

fab("param1","param2","param3","param4");

?>

When a suitable widget exists, prefer using the widget instead of building the feature manually.

---

## Plugins

Plugins provide advanced functionality. System_files/Plugins is populated
only from:

https://github.com/datruth14/oziDependencies.git

Specifically dependencies/plugins/<plugin_name>/ on the main branch.

Browse/search:

php ozi plugin list

php ozi plugin search <query>

Install:

php ozi plugin <plugin_name> install

Remove:

php ozi plugin <plugin_name> remove

Never hand-copy plugin files. The CLI registers index.php in System_config.php
and records a hash in System_files/deps.sha256.json.

Usage:

<?php

PluginName();

?>

Always check if functionality can be solved through a plugin before building custom implementations.

---

## Progressive Web App Features

Ozi Script supports:

* Offline Mode
* Service Workers
* App Installation
* Push Notifications
* Native Device Features

Relevant files:

Manifest.json

sw.js

Offline.html

When generating PWA functionality, use the existing framework files.

Do not create duplicate service workers.

---

## Backend Development Rules

Use procedural PHP unless otherwise specified.

Keep logic simple and readable.

Prefer:

require

include

functions

Avoid unnecessary abstraction.

Keep code beginner-friendly.

---

## Frontend Development Rules

Use:

* Tailwind CSS (default utility-first framework)
* HTML5
* CSS3
* Vanilla JavaScript

Bootstrap is NOT part of the default stack. Only reintroduce it if explicitly
requested.

Avoid introducing:

* React
* Vue
* Angular
* Next.js
* Nuxt.js

unless explicitly requested.

---

## Database Rules

Default database:

One file only: ./database.sql. It is a ready-to-use SQLite database with the
todos and app_settings tables. Do not add database.json, database.sqlite, or
database.mysql.sql, and do not add a JSON fallback.

All database configuration lives in:

system_files/config/db_config.php

It is auto-loaded by System_config.php, so cores never need to require it.

Use the driver-independent helpers so the same core works with SQLite or MySQL:

ozi_db_all('todos')

ozi_db_find('todos', $id)

ozi_db_insert('todos', ['text' => 'Buy milk', 'done' => 0])

ozi_db_update('todos', $id, ['done' => 1])

ozi_db_delete('todos', $id)

For raw SQL, always use prepared statements:

ozi_db_query($sql, $params)

ozi_db_exec($sql, $params)

Advanced access: $conn = ozi_db(); $conn->query($sql, $params).

To switch to MySQL, set 'driver' => 'mysql' and fill in the credentials in
system_files/config/db_config.php, or override them with a gitignored .env
(copy .env.example). Create the matching tables in MySQL first. The ozi_db_*
helpers do not change. The SQLite driver requires pdo_sqlite; a missing
extension is an error, not a reason to create a fallback file.

For schema changes after launch, add a versioned PHP file in
system_files/migrations/ and run php ozi db migrate. Applied versions are
tracked in ozi_migrations, so migrations are idempotent. Do not add a second
database file.

Never put connection code or SQL outside Cores. Sanitize all user input and
prevent SQL injection.

---

## Security Rules

Cores remain in /cores. Apache is protected by cores/.htaccess; on Nginx add:

    location ^~ /cores/ { deny all; return 403; }

JSON responses are same-origin only unless API_ALLOWED_ORIGINS lists exact
origins in .env. Use * only for a genuinely public API. Secrets belong in
.env, never in committed files. The front controller defines OZI_CORE_ALLOWED;
direct core requests never boot it and are rejected by the guard.

---

## Testing Rules

Run php tests/run.php for lint plus in-memory SQLite helper tests, and
bash tests/smoke.sh for HTTP route checks. CI runs both on PHP 8.3 with
pdo_sqlite. Keep tests dependency-free and never write test data to
database.sql.

The DB helper tests will run fully in CI; this sandbox still has no
pdo_sqlite, so real SQLite calls can’t execute here. When the extension is
missing, tests/run.php prints that note and skips DB assertions instead of
fataling.

---

## Cross-Platform Development Rules

OziScript apps run on every platform from ONE codebase:

Web  PWA  Electron (desktop)  Capacitor (iOS/Android)  Ozi Native (Android WebView)

### App Configuration

Everything platform-specific lives in:

System_files/Config/app.php

Edit it via ozi_app_config('key'). Do not hardcode app name, package ids, or
server URLs inside screens/components.

### Device Bridge

Access native device features through the global JS object OziDevice, exposed
automatically on every screen by:

DeviceBridge()  in the head

DeviceBridgeScript()  before </body>

Examples:

OziDevice.getPlatform()
OziDevice.isOnline()
OziDevice.getBattery()
OziDevice.vibrate(200)
OziDevice.toast("Saved")
OziDevice.clipboard.write(text)
OziDevice.share({ title, text, url })
OziDevice.notify("Title", { body: "..." })
OziDevice.store.get/set/remove(key)
OziDevice.openExternal(url)
OziDevice.back()

Do NOT write platform-specific glue (e.g. native Android calls, Electron IPC)
in components/screens. Use OziDevice. Add new capability branches inside
Device_bridge.php only.

### JSON API

Consume backend logic from native apps, scripts and AJAX through raw JSON:

/api/<endpoint>
/api/<endpoint>/<key>/<value>

Endpoint files live in Cores/Api/*.php (never System_files).

Create: php ozi api <name> create

Delete: php ozi api <name> delete

Required helpers:

api_response($data, $status)
api_error($message, $status, $extra)
api_input($key, $default)
api_require_method('GET', 'POST')

Endpoint files MUST call api_response()/api_error() and exit via them. They
are loaded by ApiDispatch(), never rendered through the HTML shell.

### Native Builds

php ozi build apk <url>    generates a self-contained Android WebView app in Native/Android
php ozi build ios <url>    scaffolds a Capacitor project in Native/Capacitor
php ozi build android <url>(Capacitor)
php ozi build mac/windows/linux <url> (Electron)

Package id, version and app name come from App.php.

### Dependency Integrity

Widgets and plugins downloaded by the CLI are hashed into:

System_files/deps.sha256.json

Run php ozi audit to detect modified, missing or unregistered dependencies.
Do not install widgets/plugins by hand-copying files: always use the CLI so
the manifest stays in sync.

---

## Security Rules

Always:

* Sanitize inputs
* Escape outputs
* Validate forms
* Protect file uploads
* Use password_hash()
* Use password_verify()

Never store plaintext passwords.

---

## Code Generation Rules

When generating Ozi Script code:

1. Follow existing folder structure.
2. Reuse components whenever possible.
3. Keep files small and focused.
4. Use Bootstrap UI.
5. Use procedural PHP by default.
6. Support mobile responsiveness.
7. Support PWA features when relevant.
8. Follow DRY and KISS principles.
9. Do not introduce unnecessary dependencies.
10. Generate production-ready code.

---

## Output Expectations

When asked to build a feature:

Always provide:

* Folder location
* File names
* Full code
* Installation steps if required

When modifying existing code:

Preserve existing structure whenever possible.

Do not rewrite unrelated code.

Only modify what is necessary.

---

## Ozi Script Philosophy

Build fast.

Keep things simple.

Reuse components.

Avoid unnecessary complexity.

Prefer practical solutions over architectural perfection.
