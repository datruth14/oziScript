<?php
/**
 * oziScript framework website homepage.
 * React Native.dev-inspired landing page assembled with real oziDependency widgets.
 */

require_once __DIR__ . '/comp_files/rn_site.php';
require_once __DIR__ . '/comp_files/updates.php';

$release = ozi_release_snapshot();
$github = 'https://github.com/datruth14/oziScript';

// Dependency navbar (oziDependency widget: navBarStyle2 + navBar2).
navBarStyle2($bgColor = '#20232a', $textColor = '#ffffff', $sideBarBg = '#111827');
navBar2(
    $logo = 'oziScript',
    $navContents = [
        'Docs' => linkTo('docs'),
        'Components' => linkTo('components'),
        'APIs' => linkTo('apis'),
        'Architecture' => linkTo('architecture'),
        'Releases' => linkTo('releases'),
        'Community' => linkTo('community'),
        'GitHub' => $github,
    ]
);
?>

<div style="height:72px" aria-hidden="true"></div>

<?php
// Dependency hero (heroSection49 links are hardcoded to "#", so heroSection1 is used).
heroSection1(
    $title = 'oziScript',
    $subTitle = 'Learn once, build anywhere. Create web, PWA and native apps with PHP widgets and cores.',
    $btnIcon = 'fas fa-rocket',
    $btnText = 'Get started',
    $btnLink = linkTo('docs'),
    $heroImage = 'assets/media/images/icons/android-chrome-192x192.png',
    $bg = 'linear-gradient(135deg, #f8fafc 0%, #eef2ff 45%, #ffffff 100%)',
    $titleColor = '#0f172a',
    $subTitleColor = '#334155',
    $btnTextColor = '#ffffff',
    $btnColor = '#4f46e5',
    $btnOnPressColor = '#4338ca',
    $btnTextOnpressColor = '#ffffff'
);
?>

<section class="bg-slate-950 px-4 py-20 text-white">
    <div class="mx-auto grid max-w-6xl items-center gap-10 lg:grid-cols-2">
        <div class="min-w-0">
            <p class="text-sm font-bold uppercase tracking-wider text-indigo-300">Learn once, build anywhere</p>
            <h2 class="mt-3 text-3xl font-extrabold tracking-tight sm:text-4xl">Write PHP. Ship web, PWA and native experiences.</h2>
            <p class="mt-4 text-lg leading-relaxed text-slate-300">oziScript keeps UI in components, business logic in cores, and platform features behind the OziDevice bridge. Build with familiar PHP functions, then run the same app on web, PWA, Electron, Capacitor and native targets.</p>
            <div class="mt-6 flex flex-wrap gap-3">
                <a href="<?= rn_esc(linkTo('docs')) ?>" class="inline-flex items-center rounded-xl bg-indigo-500 px-5 py-3 text-sm font-semibold text-white no-underline transition hover:bg-indigo-400">Read the docs</a>
                <a href="<?= rn_esc(linkTo('components')) ?>" class="inline-flex items-center rounded-xl border border-slate-700 px-5 py-3 text-sm font-semibold text-slate-100 no-underline transition hover:bg-slate-900">Explore components</a>
            </div>
        </div>
        <div class="min-w-0 w-full max-w-full">
            <?php rn_code_tabs([
                [
                    'label' => 'index.php',
                    'language' => 'PHP + oziDependency widgets',
                    'code' => "<?php\n// components/home.php\nozi_nav_simple(\n    brand: 'oziScript',\n    links: ['Docs' => linkTo('docs')]\n);\n\ncardItemStyle('#ffffff', '#0f172a');\ncardItem(\$imgUrl, 'Widget powered', 'Compose the UI in plain PHP.');\n\nfab(\n    direction: 'right',\n    icon: 'github',\n    href: 'https://github.com/datruth14/oziScript'\n);",
                ],
                [
                    'label' => 'app.js',
                    'language' => 'OziDevice bridge',
                    'code' => "// app.js — one device API everywhere\nconst status = await call_bk_request('status');\nconst battery = await OziDevice.getBattery();\n\nconsole.log(status.ok);      // true\nconsole.log(battery.level);  // 0.86",
                ],
            ], 'Hello World'); ?>
        </div>
    </div>
</section>

<section class="bg-white px-4 py-20">
    <div class="mx-auto max-w-6xl">
        <div class="max-w-3xl">
            <p class="text-sm font-bold uppercase tracking-wider text-indigo-600">Why oziScript</p>
            <h2 class="mt-3 text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl">A framework shaped like the web you already know</h2>
            <p class="mt-4 text-lg text-slate-600">Compose pages from PHP widgets, keep logic in cores, and ship the same codebase as a website, PWA, or native wrapper.</p>
        </div>
        <div class="mt-10">
            <?php cardItemStyle($bgcolor = '#ffffff', $color = '#0f172a'); ?>
            <div class="row g-4">
                <?php
                cardItem('https://images.unsplash.com/photo-1461749280684-dccba630e2f6?auto=format&fit=crop&w=900&q=80', 'Written in PHP, rendered everywhere', 'Build screens with plain PHP functions and widgets. The same component model powers web pages, PWA shells, and native wrappers.', '0');
                cardItem('https://images.unsplash.com/photo-1518770660439-4636190af475?auto=format&fit=crop&w=900&q=80', 'Native development for everyone', 'OziDevice gives one JavaScript bridge for battery, vibration, clipboard, share, storage, notifications and more across platforms.', '0');
                cardItem('https://images.unsplash.com/photo-1515879218367-8466d910aaa4?auto=format&fit=crop&w=900&q=80', 'Get a head start with the ozi CLI', 'Scaffold screens, APIs, cores, widgets and builds with the ozi CLI. Serve locally, audit dependencies, and ship with confidence.', '0');
                cardItem('https://images.unsplash.com/photo-1522071820081-009f0129c71c?auto=format&fit=crop&w=900&q=80', 'Widget powered. Community driven', 'Install reusable widgets from oziDependencies, compose them like Lego blocks, and keep your app consistent with shared UI helpers.', '0');
                ?>
            </div>
        </div>
    </div>
</section>

<section class="border-y border-slate-200 bg-slate-50 px-4 py-20">
    <div class="mx-auto grid max-w-6xl gap-8 lg:grid-cols-2">
        <div class="rounded-3xl border border-slate-200 bg-white p-8 shadow-sm">
            <p class="text-sm font-bold uppercase tracking-wider text-indigo-600">Written in PHP, rendered everywhere</p>
            <h3 class="mt-3 text-2xl font-bold text-slate-900">Components for UI, cores for logic</h3>
            <p class="mt-4 text-slate-600 leading-relaxed">Routes resolve to screens, screens load view functions, and components render widgets. Backend work stays in <code>cores/</code>, where you can return JSON for <code>/bk/*</code> or <code>/api/*</code> requests.</p>
            <ul class="mt-6 space-y-3 text-sm text-slate-700">
                <li><i class="fas fa-check text-emerald-500 mr-2"></i>Pretty URLs with <code>linkTo()</code></li>
                <li><i class="fas fa-check text-emerald-500 mr-2"></i>Screen-scoped cores and JSON APIs</li>
                <li><i class="fas fa-check text-emerald-500 mr-2"></i>Tailwind-styled Base UI Kit and installable widgets</li>
            </ul>
        </div>
        <div class="rounded-3xl border border-slate-200 bg-white p-8 shadow-sm">
            <p class="text-sm font-bold uppercase tracking-wider text-indigo-600">Native development for everyone</p>
            <h3 class="mt-3 text-2xl font-bold text-slate-900">One bridge, many platforms</h3>
            <p class="mt-4 text-slate-600 leading-relaxed">Use the same frontend calls in web and native wrappers. oziScript ships a device bridge and build commands for Android, iOS, Electron and Capacitor targets.</p>
            <?php rn_code_block("OziDevice.toast('Saved');\nOziDevice.vibrate(200);\nOziDevice.share({ title: 'oziScript', url: 'https://example.com' });", 'JS'); ?>
        </div>
        <div class="rounded-3xl border border-slate-200 bg-white p-8 shadow-sm">
            <p class="text-sm font-bold uppercase tracking-wider text-indigo-600">Get a head start with the ozi CLI</p>
            <h3 class="mt-3 text-2xl font-bold text-slate-900">Scaffold fast, ship safely</h3>
            <p class="mt-4 text-slate-600 leading-relaxed">The CLI manages screens, widgets, plugins, APIs, backend requests and builds. It keeps the project structure predictable so teams can grow without losing the simple workflow.</p>
            <?php rn_code_block("php ozi screen docs create\nphp ozi api ping create\nphp ozi widget hero_section install\nphp ozi build check", 'CLI'); ?>
        </div>
        <div class="rounded-3xl border border-slate-200 bg-white p-8 shadow-sm">
            <p class="text-sm font-bold uppercase tracking-wider text-indigo-600">Widget powered. Community driven</p>
            <h3 class="mt-3 text-2xl font-bold text-slate-900">Reuse real UI building blocks</h3>
            <p class="mt-4 text-slate-600 leading-relaxed">This homepage uses real oziDependency widgets: <code>heroSection1()</code>, <code>navBarStyle2()+navBar2()</code>, <code>cardItemStyle()+cardItem()</code>, and <code>fab()</code>. You can install and compose more from the oziDependencies catalog.</p>
            <div class="mt-6 flex flex-wrap gap-3">
                <a href="<?= rn_esc(linkTo('components')) ?>" class="inline-flex items-center rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white no-underline hover:bg-indigo-700">Browse widget catalog</a>
                <a href="<?= rn_esc($github) ?>" target="_blank" rel="noopener noreferrer" class="inline-flex items-center rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-700 no-underline hover:bg-slate-50"><i class="fab fa-github mr-2"></i>GitHub</a>
            </div>
        </div>
    </div>
</section>

<section class="bg-white px-4 py-20">
    <div class="mx-auto max-w-6xl">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-sm font-bold uppercase tracking-wider text-indigo-600">Current release</p>
                <h2 class="mt-3 text-3xl font-extrabold tracking-tight text-slate-900">Stable, tested, and ready to build</h2>
                <p class="mt-4 max-w-2xl text-slate-600">Release facts from the live snapshot: <?= rn_esc($release['date']) ?>, commit <?= rn_esc($release['commit']) ?>, CI green, <?= rn_esc($release['coverage']) ?> coverage, <?= (int) $release['tests'] ?> tests/<?= (int) $release['assertions'] ?> assertions, one <code>database.sql</code>, CSRF on.</p>
            </div>
            <a href="<?= rn_esc(linkTo('updates')) ?>" class="inline-flex items-center rounded-xl bg-indigo-600 px-5 py-3 text-sm font-semibold text-white no-underline hover:bg-indigo-700">View updates</a>
        </div>
        <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-5">
                <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">Release</div>
                <div class="mt-2 text-lg font-bold text-slate-900"><?= rn_esc($release['date']) ?></div>
                <div class="text-sm text-slate-600"><?= rn_esc($release['commit']) ?></div>
            </div>
            <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-5">
                <div class="text-xs font-semibold uppercase tracking-wider text-emerald-700">CI</div>
                <div class="mt-2 text-lg font-bold text-emerald-800">Green</div>
                <div class="text-sm text-emerald-700">All checks passing</div>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-5">
                <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">Quality</div>
                <div class="mt-2 text-lg font-bold text-slate-900"><?= rn_esc($release['coverage']) ?></div>
                <div class="text-sm text-slate-600"><?= (int) $release['tests'] ?> tests / <?= (int) $release['assertions'] ?> assertions</div>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-5">
                <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">Defaults</div>
                <div class="mt-2 text-lg font-bold text-slate-900">One database.sql</div>
                <div class="text-sm text-slate-600">CSRF on</div>
            </div>
        </div>
    </div>
</section>

<?php
// Dependency floating action button (oziDependency widget: fab).
fab($direction = 'right', $bgColor = '#4f46e5', $color = 'white', $icon = 'rocket', $href = linkTo('docs'), $onClick = '');

rn_footer();
