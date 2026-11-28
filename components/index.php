<?php
/**
 * ============================================================================
 *  oziScript FRAMEWORK WEBSITE  -  components/index.php
 * ============================================================================
 *  This file is the VISUAL CONTENT of the "/" route. It is pure UI: it prints
 *  HTML by assembling widgets and markup. No databases, no business logic.
 *  The release panels read display-only data from comp_files/updates.php.
 *
 *  -----------------------------------------------------------------------
 *  HOW THE REQUEST FLOW WORKS (read this once, then the rest is easy)
 *  -----------------------------------------------------------------------
 *  1. Browser requests a pretty URL:              yoursite.com/
 *  2. index.php boots the framework via system_config.php (libraries, config)
 *  3. ui_config.php renders the HTML <head> + shell, then calls ScreenRouter()
 *  4. router.php reads the URL and loads the matching file in /screens
 *        e.g.  "/"            -> screens/homepage
 *        e.g.  "/widget"      -> screens/widget
 *  5. Each screen file calls a function registered in view.php
 *        screens/homepage -> homepage()   (declared in view.php)
 *  6. That view function loads a COMPONENT in /components
 *        homepage() -> requires components/index.php  (THIS FILE)
 *  7. Everything echoed here is printed into the page body.
 *
 *  GOLDEN RULES (full details in AGENT.md)
 *  - Screens/      = routes only ("screens/homepage" -> home page)
 *  - Components/   = UI only. Assemble widgets like lego blocks.
 *  - Cores/        = backend logic + database work (never prints HTML)
 *  - system_files/ = framework libraries, config, installed widgets/plugins
 *
 *  To make your FIRST page, copy this file's shape:
 *    1.  php ozi screen about create
 *    2.  open components/about.php
 *    3.  call widgets until the page looks right (examples below)
 *    4.  visit yoursite.com/about
 *
 *  STYLING: the default design system is Tailwind CSS (see system_files/cssd.php).
 *  Widgets emit Tailwind utility classes; custom sections below use them too.
 * ============================================================================
 */

/* ------------------------------------------------------------------------
 *  NAVIGATION (the app shell)
 *  The sidebar you see around this screen is the app-wide shell. It is
 *  enabled and configured from system_files/config/app.php ("sidebar" key)
 *  and rendered by ui_config.php - not here. Screens stay plain markup.
 * ---------------------------------------------------------------------- */

/* ------------------------------------------------------------------------
 *  WIDGET #1 - HERO SECTION
 *  Widgets are just PHP functions that echo HTML. Named arguments make
 *  them self-describing. linkTo() creates clean, pretty URLs.
 * ---------------------------------------------------------------------- */
ozi_hero_modern(
    title: "Build bigger apps without slowing down",
    desc: "oziScript is now large-app ready: PSR-4 services, built-in auth, CSRF and rate limits, transactions, real tests and CI — while the simple widget workflow stays exactly the same.",
    cta: "See the latest updates",
    img: "assets/media/images/icons/android-chrome-192x192.png",
    ctaUrl: linkTo("updates"),
    docsUrl: "https://github.com/datruth14/oziScript#readme"
);
?>

<?php
require_once __DIR__ . '/comp_files/updates.php';
$release = ozi_release_snapshot();
?>

<!-- ====================================================================
     SECTION : LATEST FRAMEWORK UPDATES (same data file as /updates)
     ==================================================================== -->
<section id="updates" class="border-y border-slate-200 bg-slate-50">
    <div class="mx-auto max-w-6xl px-4 py-16">
        <div class="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <span class="inline-flex items-center gap-2 rounded-full bg-indigo-50 px-3 py-1 text-xs font-bold uppercase tracking-wider text-indigo-700">
                    <i class="fas fa-bolt"></i> Latest &middot; <?= ozi_update_esc($release['date']) ?>
                </span>
                <h2 class="mt-4 text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl">
                    Fresh from the GitHub-connected build
                </h2>
                <p class="mt-3 max-w-2xl text-slate-500">
                    The framework you know, now ready for larger apps. Here is what changed in
                    <a href="<?= ozi_update_esc($release['links']['commit']) ?>" target="_blank" rel="noopener noreferrer" class="font-semibold text-indigo-600 hover:text-indigo-800"><?= ozi_update_esc($release['commit']) ?></a>
                    and the commits before it.
                </p>
            </div>
            <a href="<?= ozi_update_esc(linkTo('updates')) ?>" class="inline-flex shrink-0 items-center gap-2 rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:border-indigo-300 hover:text-indigo-700">
                Full updates <i class="fas fa-arrow-right"></i>
            </a>
        </div>

        <div class="mt-9 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <a href="<?= ozi_update_esc($release['links']['workflow']) ?>" target="_blank" rel="noopener noreferrer" class="rounded-2xl border border-emerald-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">CI status</span>
                <strong class="mt-2 block text-2xl font-extrabold text-emerald-600">Green</strong>
                <span class="mt-1 block text-xs text-slate-500">on <?= ozi_update_esc($release['commit']) ?></span>
            </a>
            <a href="<?= ozi_update_esc($release['links']['workflow']) ?>" target="_blank" rel="noopener noreferrer" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Coverage</span>
                <strong class="mt-2 block text-2xl font-extrabold text-indigo-600"><?= ozi_update_esc($release['coverage']) ?></strong>
                <span class="mt-1 block text-xs text-slate-500">80% CI gate</span>
            </a>
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Tests</span>
                <strong class="mt-2 block text-2xl font-extrabold text-slate-900"><?= (int) $release['tests'] ?> / <?= (int) $release['assertions'] ?></strong>
                <span class="mt-1 block text-xs text-slate-500">tests / assertions</span>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Defaults</span>
                <strong class="mt-2 block text-2xl font-extrabold text-slate-900">1 DB</strong>
                <span class="mt-1 block text-xs text-slate-500">database.sql &amp; CSRF on</span>
            </div>
        </div>

        <div class="mt-8 grid gap-5 md:grid-cols-3">
            <?php foreach (array_slice($release['changes'], 0, 3) as $change): ?>
                <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
                    <div class="flex items-center gap-3">
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                            <i class="<?= ozi_update_esc($change['icon']) ?>"></i>
                        </span>
                        <span class="text-xs font-bold uppercase tracking-wider text-indigo-600"><?= ozi_update_esc($change['label']) ?></span>
                    </div>
                    <h3 class="mt-4 text-lg font-bold text-slate-900"><?= ozi_update_esc($change['title']) ?></h3>
                    <p class="mt-2 text-sm leading-relaxed text-slate-500"><?= ozi_update_esc($change['body']) ?></p>
                </article>
            <?php endforeach; ?>
        </div>

        <div class="mt-8 flex flex-wrap items-center gap-3">
            <a href="<?= ozi_update_esc(linkTo('updates')) ?>" class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700">
                Read all updates <i class="fas fa-arrow-right"></i>
            </a>
            <a href="<?= ozi_update_esc($release['links']['compare']) ?>" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 transition hover:border-slate-300 hover:bg-slate-50">
                <i class="fas fa-code-branch"></i> Review the commits
            </a>
        </div>
    </div>
</section>

<!-- ====================================================================
     SECTION : HOW A PAGE IS ASSEMBLED (Tailwind utility classes only)
     ==================================================================== -->
<div class="mx-auto max-w-6xl px-4 py-16" id="tour">
    <h2 class="text-center text-3xl font-extrabold tracking-tight text-slate-900">
        <i class="fas fa-route text-indigo-600 mr-2"></i>How a page is assembled
    </h2>
    <p class="mt-3 text-center text-slate-500">
        One URL &rarr; one screen file &rarr; one view function &rarr; one component that prints widgets.
    </p>

    <div class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-3xl border border-slate-200/80 bg-white p-6 text-center shadow-md shadow-slate-900/5 transition hover:-translate-y-1 hover:shadow-xl">
            <div class="mb-3 text-indigo-600" style="font-size:2rem;"><i class="fas fa-compass"></i></div>
            <h5 class="font-bold text-slate-900">1. URL</h5>
            <p class="mt-2 mb-3 text-sm text-slate-500">The pretty URL decides the screen. Everything after the screen name becomes <code>$_GET</code> pairs.</p>
            <pre class="mb-0 rounded-xl bg-slate-900 p-3 text-left text-xs text-slate-100 overflow-x-auto"><code>/about/productId/123</code></pre>
        </div>

        <div class="rounded-3xl border border-slate-200/80 bg-white p-6 text-center shadow-md shadow-slate-900/5 transition hover:-translate-y-1 hover:shadow-xl">
            <div class="mb-3 text-indigo-600" style="font-size:2rem;"><i class="fas fa-file-alt"></i></div>
            <h5 class="font-bold text-slate-900">2. Screen</h5>
            <p class="mt-2 mb-3 text-sm text-slate-500">A tiny router file. It just calls the screen's view function. That's all.</p>
            <pre class="mb-0 rounded-xl bg-slate-900 p-3 text-left text-xs text-slate-100 overflow-x-auto"><code>&lt;?php about(); ?&gt;</code></pre>
        </div>

        <div class="rounded-3xl border border-slate-200/80 bg-white p-6 text-center shadow-md shadow-slate-900/5 transition hover:-translate-y-1 hover:shadow-xl">
            <div class="mb-3 text-indigo-600" style="font-size:2rem;"><i class="fas fa-list-ol"></i></div>
            <h5 class="font-bold text-slate-900">3. View</h5>
            <p class="mt-2 mb-3 text-sm text-slate-500">Registered in <code>view.php</code>. Connects a screen name to a component file.</p>
            <pre class="mb-0 rounded-xl bg-slate-900 p-3 text-left text-xs text-slate-100 overflow-x-auto"><code>function about() {<br>    require "components/about.php";<br>}</code></pre>
        </div>

        <div class="rounded-3xl border border-slate-200/80 bg-white p-6 text-center shadow-md shadow-slate-900/5 transition hover:-translate-y-1 hover:shadow-xl">
            <div class="mb-3 text-indigo-600" style="font-size:2rem;"><i class="fas fa-cubes"></i></div>
            <h5 class="font-bold text-slate-900">4. Component</h5>
            <p class="mt-2 mb-3 text-sm text-slate-500">Your UI. Call widgets in order. This page <em>is</em> such a component.</p>
            <pre class="mb-0 rounded-xl bg-slate-900 p-3 text-left text-xs text-slate-100 overflow-x-auto"><code>ozi_nav_simple(...);<br>ozi_hero_modern(...);</code></pre>
        </div>
    </div>
</div>

<!-- ====================================================================
     SECTION : MAKE YOUR FIRST PAGE
     ==================================================================== -->
<div class="mx-auto max-w-5xl px-4 py-16">
    <div class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-md shadow-slate-900/5 sm:p-10 transition hover:-translate-y-1 hover:shadow-xl">
        <h2 class="text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">
            <i class="fas fa-rocket text-indigo-600 mr-2"></i>Make your first page in 3 steps
        </h2>

        <div class="mt-8 flex items-start gap-4">
            <span class="mt-0.5 inline-flex h-8 w-8 flex-none items-center justify-center rounded-full bg-indigo-600 font-bold text-white">1</span>
            <div class="min-w-0">
                <h6 class="font-bold text-slate-900">Create the screen (CLI wires route + view + component)</h6>
                <pre class="mt-2 rounded-xl bg-slate-900 p-3 text-xs text-slate-100 overflow-x-auto"><code>php ozi screen about create</code></pre>
            </div>
        </div>

        <div class="mt-6 flex items-start gap-4">
            <span class="mt-0.5 inline-flex h-8 w-8 flex-none items-center justify-center rounded-full bg-indigo-600 font-bold text-white">2</span>
            <div class="min-w-0">
                <h6 class="font-bold text-slate-900">Open <code>components/about.php</code> and assemble widgets</h6>
                <pre class="mt-2 rounded-xl bg-slate-900 p-3 text-xs text-slate-100 overflow-x-auto"><code>&lt;?php
ozi_nav_simple(brand: "My App", links: ["Home" =&gt; linkTo("homepage")]);
ozi_hero_modern(title: "Hello!", desc: "My first oziScript page.");
ozi_footer_clean(copyright: "My App");
?&gt;</code></pre>
            </div>
        </div>

        <div class="mt-6 flex items-start gap-4">
            <span class="mt-0.5 inline-flex h-8 w-8 flex-none items-center justify-center rounded-full bg-indigo-600 font-bold text-white">3</span>
            <div class="min-w-0">
                <h6 class="font-bold text-slate-900">Visit it</h6>
                <pre class="mt-2 rounded-xl bg-slate-900 p-3 text-xs text-slate-100 overflow-x-auto"><code>http://localhost:3000/about</code></pre>
                <p class="mt-2 text-sm text-slate-500">
                    Need a different widget? <code>php ozi widget list</code> then <code>php ozi widget &lt;name&gt; install</code>.
                </p>
            </div>
        </div>
    </div>
</div>

<!-- ====================================================================
     SECTION : PRETTY URLS + DEVICE BRIDGE (live examples)
     ==================================================================== -->
<div class="mx-auto max-w-6xl px-4 py-16">
    <div class="grid gap-6 lg:grid-cols-2">
        <div class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-md shadow-slate-900/5 sm:p-8 transition hover:-translate-y-1 hover:shadow-xl">
            <h5 class="text-xl font-bold text-slate-900">
                <i class="fas fa-link text-indigo-600 mr-2"></i>Pretty URLs &amp; parameters
            </h5>
            <p class="mt-2 text-sm text-slate-500">
                <code>linkTo("about&&productId=123")</code> generates <code>/about/productId/123</code>,
                and the router puts <code>productId=123</code> into <code>$_GET</code> automatically.
            </p>
            <pre class="mt-4 mb-4 rounded-xl bg-slate-900 p-3 text-xs text-slate-100 overflow-x-auto"><code>&lt;?php
// Link ...
echo linkTo("about&&productId=123");        // /about/productId/123

// ... and on the destination component:
echo $_GET['productId'];                    // 123
?&gt;</code></pre>
            <a href="<?= linkTo("homepage") ?>" class="inline-flex rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Back to top</a>
        </div>

        <div class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-md shadow-slate-900/5 sm:p-8 transition hover:-translate-y-1 hover:shadow-xl">
            <h5 class="text-xl font-bold text-slate-900">
                <i class="fas fa-mobile-alt text-indigo-600 mr-2"></i>Device Bridge (live)
            </h5>
            <p class="mt-2 text-sm text-slate-500">
                <code>OziDevice</code> is available on every page - one API for Web, PWA, Electron,
                Capacitor and native Android. This card reads it with a few lines of vanilla JS.
            </p>
            <ul class="mt-4 mb-4 space-y-1.5 text-sm text-slate-700">
                <li>Running on: <strong><span id="dev-platform">...</span></strong></li>
                <li>Online: <strong><span id="dev-online">...</span></strong></li>
                <li>Version: <strong><span id="dev-version">...</span></strong></li>
            </ul>
            <button type="button" id="dev-battery" class="inline-flex rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700">
                <i class="fas fa-battery-half mr-2"></i>Check battery level
            </button>
        </div>
    </div>
</div>

<!-- ====================================================================
     SECTION : CONSUMING THE JSON API
     ==================================================================== -->
<div class="mx-auto max-w-5xl px-4 py-16">
    <div class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-md shadow-slate-900/5 sm:p-10 transition hover:-translate-y-1 hover:shadow-xl">
        <h2 class="text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">
            <i class="fas fa-database text-indigo-600 mr-2"></i>Calling your backend as JSON
        </h2>
        <p class="mt-3 text-slate-500">
            Cores in <code>cores/api/</code> become raw JSON endpoints at
            <code>/api/&lt;name&gt;</code>. Named backend cores in <code>cores/</code> are
            callable at <code>/bk/&lt;name&gt;</code>. Native apps, scripts and this page all
            use the same cores. Try it - the result of the ping endpoint appears below.
        </p>
        <pre class="mt-4 rounded-xl bg-slate-900 p-3 text-xs text-slate-100 overflow-x-auto"><code>// cores/api/ping.php  (already shipped with the framework)
api_require_method("GET", "POST");
api_response(["status" =&gt; "ok", "name" =&gt; ozi_app_config("name")]);</code></pre>
        <div class="mt-4 flex flex-wrap items-center gap-3">
            <button type="button" id="api-ping" class="inline-flex rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700">
                <i class="fas fa-play mr-2"></i>Fetch /api/ping
            </button>
        </div>
        <pre id="api-output" class="mt-4 rounded-xl bg-slate-900 p-4 text-xs leading-relaxed text-slate-100 overflow-x-auto"><code>Click the button to see live JSON.</code></pre>
    </div>
</div>

<script>
/* Vanilla JS for the live demos above. Everything here is optional -
   the data comes from OziDevice and the /api/ping endpoint. */
document.addEventListener('DOMContentLoaded', function () {

    // --- Device Bridge demo ---
    if (window.OziDevice) {
        var infoEl = { platform: document.getElementById('dev-platform'), online: document.getElementById('dev-online'), version: document.getElementById('dev-version') };
        OziDevice.getInfo().then(function (info) {
            if (infoEl.platform) infoEl.platform.textContent = info.platform;
            if (infoEl.version) infoEl.version.textContent = info.version;
        });
        window.setInterval(function () {
            if (infoEl.online) infoEl.online.textContent = OziDevice.isOnline() ? 'online' : 'offline';
        }, 1000);

        var batteryBtn = document.getElementById('dev-battery');
        if (batteryBtn) {
            batteryBtn.addEventListener('click', function () {
                OziDevice.getBattery().then(function (b) {
                    if (!b) { alert('Battery API not available on this platform.'); return; }
                    alert('Battery: ' + b.level + '% ' + (b.charging ? '(charging)' : ''));
                });
            });
        }
    }

    // --- API demo ---
    var apiBtn = document.getElementById('api-ping');
    var apiOut = document.getElementById('api-output');
    if (apiBtn && apiOut) {
        apiBtn.addEventListener('click', function () {
            fetch('/api/ping')
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    apiOut.innerHTML = '';                                  // clear old text node
                    apiOut.textContent = JSON.stringify(data, null, 2);
                })
                .catch(function (err) {
                    apiOut.textContent = 'Request failed: ' + err.message;
                });
        });
    }
});
</script>