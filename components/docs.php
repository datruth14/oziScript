<?php
require_once __DIR__ . '/comp_files/rn_site.php';

$composerInstall = <<<'SH'
composer create-project ozi/ozi_script projectName
cd projectName
SH;

$manualInstall = <<<'SH'
git clone https://github.com/datruth14/oziScript.git projectName
cd projectName
composer install
SH;

$envCreate = <<<'SH'
cp .env.example .env
# then edit .env for your machine
SH;

$envFile = <<<'ENV'
DB_DRIVER=sqlite
DB_FILE=database.sql
APP_SERVER_URL=http://localhost:3000
CSRF_ENABLED=true
RATE_LIMIT_ENABLED=true
ENV;

$serveCode = <<<'SH'
php ozi serve 3000
# open http://localhost:3000
SH;

$verifyCode = <<<'SH'
php ozi build check
php tests/run.php
# GET http://localhost:3000/api/ping
SH;

$dependencyCode = <<<'SH'
php ozi widget list
php ozi widget fab install
php ozi plugin carbon install
php ozi audit
SH;

rn_docs_page_start(
    'docs',
    'Getting started',
    'Learn oziScript',
    'Build web, PWA and native apps by composing PHP widgets for UI and keeping business logic in cores.'
);
?>

<section id="installation">
    <h2 class="text-2xl font-bold text-slate-900">Installation guide</h2>
    <p class="mt-3 text-slate-600">Install oziScript, configure one database, start the local server, and verify that the framework is ready. This website is itself an oziScript app, so these are the same steps used to build it.</p>

    <nav class="mt-5 rounded-2xl border border-slate-200 bg-white p-5" aria-label="On this page">
        <p class="text-xs font-bold uppercase tracking-wider text-slate-500">On this page</p>
        <div class="mt-3 flex flex-wrap gap-2 text-sm">
            <a href="/docs#requirements" class="rounded-lg bg-slate-100 px-3 py-1.5 font-semibold text-slate-700 no-underline hover:bg-indigo-50 hover:text-indigo-700">Requirements</a>
            <a href="/docs#install" class="rounded-lg bg-slate-100 px-3 py-1.5 font-semibold text-slate-700 no-underline hover:bg-indigo-50 hover:text-indigo-700">Install</a>
            <a href="/docs#configure" class="rounded-lg bg-slate-100 px-3 py-1.5 font-semibold text-slate-700 no-underline hover:bg-indigo-50 hover:text-indigo-700">Configure</a>
            <a href="/docs#serve" class="rounded-lg bg-slate-100 px-3 py-1.5 font-semibold text-slate-700 no-underline hover:bg-indigo-50 hover:text-indigo-700">Run locally</a>
            <a href="/docs#verify" class="rounded-lg bg-slate-100 px-3 py-1.5 font-semibold text-slate-700 no-underline hover:bg-indigo-50 hover:text-indigo-700">Verify</a>
            <a href="/docs#deploy" class="rounded-lg bg-slate-100 px-3 py-1.5 font-semibold text-slate-700 no-underline hover:bg-indigo-50 hover:text-indigo-700">Deploy</a>
        </div>
    </nav>
</section>

<section id="requirements">
    <h2 class="text-2xl font-bold text-slate-900">1. Requirements</h2>
    <div class="mt-4 grid gap-4 sm:grid-cols-2">
        <div class="min-w-0 rounded-2xl border border-slate-200 bg-white p-5">
            <h3 class="font-semibold text-slate-900"><i class="fas fa-code-branch text-indigo-600 mr-2"></i>PHP 8.1+</h3>
            <p class="mt-2 text-sm leading-6 text-slate-600">CI validates PHP 8.3. Enable <code>json</code> and <code>openssl</code>; add <code>mbstring</code> and <code>pdo_sqlite</code> or <code>pdo_mysql</code> for the database helpers.</p>
        </div>
        <div class="min-w-0 rounded-2xl border border-slate-200 bg-white p-5">
            <h3 class="font-semibold text-slate-900"><i class="fas fa-box text-indigo-600 mr-2"></i>Composer</h3>
            <p class="mt-2 text-sm leading-6 text-slate-600">Used by <code>composer create-project</code> and to install the PHPUnit dev tools. A manual Git checkout is also supported.</p>
        </div>
        <div class="min-w-0 rounded-2xl border border-slate-200 bg-white p-5">
            <h3 class="font-semibold text-slate-900"><i class="fas fa-route text-indigo-600 mr-2"></i>Pretty URLs</h3>
            <p class="mt-2 text-sm leading-6 text-slate-600">Apache needs <code>mod_rewrite</code> and <code>AllowOverride All</code>. The bundled <code>.htaccess</code> sends unknown paths to <code>index.php</code>.</p>
        </div>
        <div class="min-w-0 rounded-2xl border border-slate-200 bg-white p-5">
            <h3 class="font-semibold text-slate-900"><i class="fas fa-database text-indigo-600 mr-2"></i>One database</h3>
            <p class="mt-2 text-sm leading-6 text-slate-600">SQLite is the default and ships as <code>database.sql</code>. MySQL works by switching <code>DB_DRIVER</code> and filling in credentials in <code>.env</code>.</p>
        </div>
    </div>
</section>

<section id="install">
    <h2 class="text-2xl font-bold text-slate-900">2. Install the framework</h2>
    <p class="mt-3 text-slate-600">Choose Composer for the fastest setup, or clone the repository if you want to work from source.</p>
    <div class="mt-4">
        <?php rn_code_tabs([
            ['label' => 'Composer', 'language' => 'shell', 'code' => $composerInstall],
            ['label' => 'Git clone', 'language' => 'shell', 'code' => $manualInstall],
        ], 'Install oziScript'); ?>
    </div>
</section>

<section id="configure">
    <h2 class="text-2xl font-bold text-slate-900">3. Configure your app</h2>
    <p class="mt-3 text-slate-600">Copy the example environment file and adjust it for your machine. Defaults live in <code>system_files/config/*.php</code>; <code>.env</code> is gitignored and holds only local values.</p>
    <div class="mt-4">
        <?php rn_code_tabs([
            ['label' => 'terminal', 'language' => 'shell', 'code' => $envCreate],
            ['label' => '.env', 'language' => 'dotenv', 'code' => $envFile],
        ], 'Environment'); ?>
    </div>
    <p class="mt-4 text-slate-600">Keep <code>database.sql</code> as the only shipped database. For MySQL, set <code>DB_DRIVER=mysql</code> and provide <code>DB_HOST</code>, <code>DB_NAME</code>, <code>DB_USER</code> and <code>DB_PASS</code>. The <code>ozi_db_*()</code> helpers stay the same in both modes.</p>
</section>

<section id="serve">
    <h2 class="text-2xl font-bold text-slate-900">4. Run it locally</h2>
    <p class="mt-3 text-slate-600">The CLI starts PHP’s built-in server with pretty-URL routing already wired.</p>
    <div class="mt-4">
        <?php rn_code_block($serveCode, 'Shell'); ?>
    </div>
</section>

<section id="verify">
    <h2 class="text-2xl font-bold text-slate-900">5. Verify the install</h2>
    <p class="mt-3 text-slate-600">Run the pre-flight checks and smoke tests, then load the docs and API endpoints in a browser.</p>
    <div class="mt-4">
        <?php rn_code_block($verifyCode, 'Shell'); ?>
    </div>
    <div class="mt-4 grid gap-4 sm:grid-cols-3">
        <div class="min-w-0 rounded-2xl border border-slate-200 bg-white p-5">
            <p class="font-semibold text-slate-900"><code>/</code></p>
            <p class="mt-2 text-sm text-slate-600">Homepage with real oziDependency widgets.</p>
        </div>
        <div class="min-w-0 rounded-2xl border border-slate-200 bg-white p-5">
            <p class="font-semibold text-slate-900"><code>/docs</code></p>
            <p class="mt-2 text-sm text-slate-600">This documentation shell.</p>
        </div>
        <div class="min-w-0 rounded-2xl border border-slate-200 bg-white p-5">
            <p class="font-semibold text-slate-900"><code>/api/ping</code></p>
            <p class="mt-2 text-sm text-slate-600">JSON response confirming the API layer works.</p>
        </div>
    </div>
</section>

<section id="dependencies">
    <h2 class="text-2xl font-bold text-slate-900">6. Install widgets and plugins</h2>
    <p class="mt-3 text-slate-600">Dependencies come from <a href="https://github.com/datruth14/oziDependencies" target="_blank" rel="noopener noreferrer" class="font-semibold text-indigo-700 no-underline hover:text-indigo-900">oziDependencies</a>. The CLI copies files, registers them in <code>system_config.php</code>, and fingerprints them for <code>php ozi audit</code>.</p>
    <div class="mt-4">
        <?php rn_code_block($dependencyCode, 'Shell'); ?>
    </div>
    <p class="mt-4 text-slate-600">Do not install <code>linkTo.php</code> into oziScript: it redeclares the framework’s core <code>linkTo()</code> helper. Browse the <a href="https://github.com/datruth14/oziDependencies" target="_blank" rel="noopener noreferrer" class="font-semibold text-indigo-700 no-underline hover:text-indigo-900">oziDependencies repository</a> for available widgets and plugins.</p>
</section>

<section id="deploy">
    <h2 class="text-2xl font-bold text-slate-900">7. Deploy to a web server</h2>
    <ul class="mt-3 space-y-3 text-slate-600">
        <li><i class="fas fa-check text-emerald-500 mr-2"></i>Point the document root at the project root and keep <code>index.php</code> as the front controller.</li>
        <li><i class="fas fa-check text-emerald-500 mr-2"></i>Enable <code>mod_rewrite</code> and allow <code>.htaccess</code> overrides so pretty URLs resolve.</li>
        <li><i class="fas fa-check text-emerald-500 mr-2"></i>Make <code>system_files/cache/</code> and <code>system_files/logs/</code> writable by the web server.</li>
        <li><i class="fas fa-check text-emerald-500 mr-2"></i>Keep <code>.env</code> gitignored, set <code>APP_SERVER_URL</code> to your HTTPS URL, and never commit secrets.</li>
        <li><i class="fas fa-check text-emerald-500 mr-2"></i>Run <code>php ozi build check</code> before release; native targets still require the documented physical-device sign-off.</li>
    </ul>
</section>

<section id="troubleshooting">
    <h2 class="text-2xl font-bold text-slate-900">Troubleshooting</h2>
    <div class="mt-4 w-full max-w-full overflow-x-auto rounded-xl border border-slate-200 bg-white">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-left text-slate-600">
                <tr><th class="px-4 py-3">Symptom</th><th class="px-4 py-3">Fix</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-200 text-slate-700">
                <tr><td class="px-4 py-3">Pretty URLs return 404</td><td class="px-4 py-3">Enable <code>mod_rewrite</code> and <code>AllowOverride All</code>, or use <code>php ozi serve</code> locally.</td></tr>
                <tr><td class="px-4 py-3">Database connection fails</td><td class="px-4 py-3">Check <code>DB_DRIVER</code>/<code>DB_FILE</code> in <code>.env</code> and confirm <code>pdo_sqlite</code> or <code>pdo_mysql</code> is enabled.</td></tr>
                <tr><td class="px-4 py-3">Widget function not found</td><td class="px-4 py-3">Confirm the dependency is required in <code>system_config.php</code>, then run <code>php ozi audit</code>.</td></tr>
                <tr><td class="px-4 py-3">CSRF or API origin errors</td><td class="px-4 py-3">Set <code>APP_SERVER_URL</code> and, only if needed, <code>API_ALLOWED_ORIGINS</code> in <code>.env</code>.</td></tr>
            </tbody>
        </table>
    </div>
</section>

<section>
    <h2 class="text-2xl font-bold text-slate-900">Project structure</h2>
    <p class="mt-3 text-slate-600">Once installed, work in these folders:</p>
    <div class="mt-4 grid gap-4 sm:grid-cols-2">
        <div class="min-w-0 rounded-2xl border border-slate-200 bg-white p-5">
            <h3 class="font-semibold text-slate-900"><i class="fas fa-folder-open text-indigo-600 mr-2"></i>components/</h3>
            <p class="mt-2 text-sm text-slate-600">UI only. Assemble widgets and markup. No database or business logic.</p>
        </div>
        <div class="min-w-0 rounded-2xl border border-slate-200 bg-white p-5">
            <h3 class="font-semibold text-slate-900"><i class="fas fa-server text-indigo-600 mr-2"></i>cores/</h3>
            <p class="mt-2 text-sm text-slate-600">Backend logic and data access. Cores can be called via <code>call_bk_request()</code> or exposed as <code>/bk/*</code> and <code>/api/*</code>.</p>
        </div>
        <div class="min-w-0 rounded-2xl border border-slate-200 bg-white p-5">
            <h3 class="font-semibold text-slate-900"><i class="fas fa-route text-indigo-600 mr-2"></i>screens/</h3>
            <p class="mt-2 text-sm text-slate-600">Top-level routes. Each screen file maps a URL to a view function.</p>
        </div>
        <div class="min-w-0 rounded-2xl border border-slate-200 bg-white p-5">
            <h3 class="font-semibold text-slate-900"><i class="fas fa-puzzle-piece text-indigo-600 mr-2"></i>system_files/widgets/</h3>
            <p class="mt-2 text-sm text-slate-600">Installed widgets and framework libraries. Register widgets in <code>system_config.php</code>.</p>
        </div>
    </div>
</section>

<section>
    <h2 class="text-2xl font-bold text-slate-900">Create your first screen</h2>
    <p class="mt-3 text-slate-600">The CLI wires the route, view function and component. Then you compose widgets inside the component.</p>
    <div class="mt-4">
        <?php rn_code_block("php ozi screen about create\n# edit components/about.php\n# visit /about", 'Shell'); ?>
    </div>
</section>

<section>
    <h2 class="text-2xl font-bold text-slate-900">Widgets and device bridge</h2>
    <p class="mt-3 text-slate-600">Widgets are plain PHP functions that echo HTML. The OziDevice bridge exposes native capabilities to JavaScript on web, PWA and native wrappers.</p>
    <div class="mt-4">
        <?php rn_code_block("<?php\nozi_hero_modern(title: 'Hello', desc: 'Built with widgets');\n\$result = call_bk_request('sample', ['id' => 1]);\n?>\n\n<script>\nOziDevice.getBattery().then(console.log);\n</script>", 'PHP + JS'); ?>
    </div>
</section>

<?php rn_docs_page_end(); ?>
