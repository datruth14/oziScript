<?php
/**
 * Shared UI helpers for the oziScript React Native.dev-style website.
 * Pure display helpers only - no business logic, no database access.
 */

if (!function_exists('rn_esc')) {
    function rn_esc(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('rn_current_screen')) {
    function rn_current_screen(): string
    {
        $screen = (string) ($GLOBALS['ozi_current_screen'] ?? '');
        if ($screen !== '') {
            return sanitize_screen_name($screen);
        }
        $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $trimmed = trim($uri, '/');
        if ($trimmed === '') {
            return 'homepage';
        }
        $parts = explode('/', $trimmed);
        return sanitize_screen_name((string) ($parts[0] ?? 'homepage'));
    }
}

if (!function_exists('rn_top_nav')) {
    function rn_top_nav(string $active = ''): void
    {
        $active = $active !== '' ? $active : rn_current_screen();
        $links = [
            'Docs' => linkTo('docs'),
            'Components' => linkTo('components'),
            'APIs' => linkTo('apis'),
            'Architecture' => linkTo('architecture'),
            'Releases' => linkTo('releases'),
            'Contributing' => linkTo('contributing'),
            'Community' => linkTo('community'),
            'Showcase' => linkTo('showcase'),
            'Blog' => linkTo('blog'),
        ];
        $github = 'https://github.com/datruth14/oziScript';
        ?>
        <header class="sticky top-0 z-50 border-b border-slate-200 bg-white/95 backdrop-blur supports-[backdrop-filter]:bg-white/90">
            <div class="mx-auto flex max-w-7xl items-center gap-4 px-4 py-3 sm:px-6 lg:px-8">
                <a href="<?= rn_esc(linkTo('homepage')) ?>" class="flex items-center gap-2 text-slate-900 no-underline">
                    <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-indigo-600 text-white shadow-sm">
                        <i class="fas fa-bolt"></i>
                    </span>
                    <span class="text-lg font-extrabold tracking-tight">ozi<span class="text-indigo-600">Script</span></span>
                </a>

                <nav class="hidden items-center gap-1 lg:flex" aria-label="Primary">
                    <?php foreach ($links as $label => $url):
                        $key = strtolower($label);
                        $isActive = $active === $key || $active === sanitize_screen_name($key);
                        $classes = $isActive
                            ? 'bg-indigo-50 text-indigo-700'
                            : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900';
                        ?>
                        <a href="<?= rn_esc($url) ?>" class="rounded-lg px-3 py-2 text-sm font-semibold no-underline transition <?= $classes ?>"><?= rn_esc($label) ?></a>
                    <?php endforeach; ?>
                    <a href="<?= rn_esc($github) ?>" target="_blank" rel="noopener noreferrer" class="rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 no-underline transition hover:bg-slate-100 hover:text-slate-900">
                        <i class="fab fa-github mr-1"></i>GitHub
                    </a>
                </nav>

                <div class="ml-auto hidden items-center gap-3 md:flex">
                    <label class="relative block">
                        <span class="sr-only">Search docs</span>
                        <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400"><i class="fas fa-magnifying-glass text-sm"></i></span>
                        <input type="search" placeholder="Search docs" class="w-56 rounded-xl border border-slate-200 bg-slate-50 py-2 pl-9 pr-3 text-sm text-slate-700 outline-none transition focus:border-indigo-400 focus:bg-white focus:ring-2 focus:ring-indigo-100" />
                    </label>
                    <a href="<?= rn_esc(linkTo('docs')) ?>" class="inline-flex items-center rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white no-underline shadow-sm transition hover:bg-indigo-700">Get started</a>
                </div>

                <button type="button" id="rn-mobile-nav-toggle" class="ml-auto inline-flex h-10 w-10 items-center justify-center rounded-lg border border-slate-200 text-slate-700 lg:hidden" aria-label="Open menu">
                    <i class="fas fa-bars"></i>
                </button>
            </div>

            <div id="rn-mobile-nav" class="hidden border-t border-slate-200 bg-white px-4 py-4 lg:hidden">
                <div class="flex flex-col gap-1">
                    <?php foreach ($links as $label => $url):
                        $key = strtolower($label);
                        $isActive = $active === $key || $active === sanitize_screen_name($key);
                        $classes = $isActive ? 'bg-indigo-50 text-indigo-700' : 'text-slate-700 hover:bg-slate-100';
                        ?>
                        <a href="<?= rn_esc($url) ?>" class="rounded-lg px-3 py-2 text-sm font-semibold no-underline <?= $classes ?>"><?= rn_esc($label) ?></a>
                    <?php endforeach; ?>
                    <a href="<?= rn_esc($github) ?>" target="_blank" rel="noopener noreferrer" class="rounded-lg px-3 py-2 text-sm font-semibold text-slate-700 no-underline hover:bg-slate-100"><i class="fab fa-github mr-2"></i>GitHub</a>
                </div>
                <div class="mt-3">
                    <input type="search" placeholder="Search docs" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm outline-none focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100" />
                </div>
            </div>
        </header>
        <script>
        (function(){
            var btn = document.getElementById('rn-mobile-nav-toggle');
            var menu = document.getElementById('rn-mobile-nav');
            if(!btn || !menu) return;
            btn.addEventListener('click', function(){ menu.classList.toggle('hidden'); });
        })();
        </script>
        <?php
    }
}

if (!function_exists('rn_docs_sidebar')) {
    function rn_docs_sidebar(string $active = ''): void
    {
        $active = $active !== '' ? $active : rn_current_screen();
        $sections = [
            'Getting started' => [
                ['label' => 'Introduction', 'href' => linkTo('docs'), 'key' => 'docs'],
                ['label' => 'Installation', 'href' => linkTo('docs') . '#installation', 'key' => 'installation'],
                ['label' => 'Architecture', 'href' => linkTo('architecture'), 'key' => 'architecture'],
                ['label' => 'Contributing', 'href' => linkTo('contributing'), 'key' => 'contributing'],
            ],
            'Reference' => [
                ['label' => 'Components', 'href' => linkTo('components'), 'key' => 'components'],
                ['label' => 'APIs', 'href' => linkTo('apis'), 'key' => 'apis'],
                ['label' => 'Releases', 'href' => linkTo('releases'), 'key' => 'releases'],
                ['label' => 'Updates', 'href' => linkTo('updates'), 'key' => 'updates'],
            ],
            'Community' => [
                ['label' => 'Community', 'href' => linkTo('community'), 'key' => 'community'],
                ['label' => 'Showcase', 'href' => linkTo('showcase'), 'key' => 'showcase'],
                ['label' => 'Blog', 'href' => linkTo('blog'), 'key' => 'blog'],
            ],
        ];
        ?>
        <aside class="hidden w-64 shrink-0 lg:block">
            <div class="sticky top-24 pr-4">
                <nav aria-label="Docs sidebar" class="space-y-6">
                    <?php foreach ($sections as $heading => $items): ?>
                        <div>
                            <h3 class="px-3 text-xs font-bold uppercase tracking-wider text-slate-400"><?= rn_esc($heading) ?></h3>
                            <div class="mt-2 space-y-1">
                                <?php foreach ($items as $item):
                                    $isActive = $active === $item['key'];
                                    $classes = $isActive
                                        ? 'bg-indigo-50 text-indigo-700 font-semibold'
                                        : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900';
                                    ?>
                                    <a href="<?= rn_esc($item['href']) ?>" class="block rounded-lg px-3 py-2 text-sm no-underline transition <?= $classes ?>">
                                        <?= rn_esc($item['label']) ?>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </nav>
            </div>
        </aside>
        <?php
    }
}

if (!function_exists('rn_code_block')) {
    function rn_code_block(string $code, string $label = 'PHP'): void
    {
        ?>
        <div class="overflow-hidden rounded-2xl border border-slate-800 bg-slate-950 shadow-sm">
            <div class="flex items-center justify-between border-b border-slate-800 px-4 py-2 text-xs text-slate-400">
                <span class="font-semibold uppercase tracking-wider"><?= rn_esc($label) ?></span>
                <span class="inline-flex items-center gap-1"><span class="h-2.5 w-2.5 rounded-full bg-red-400"></span><span class="h-2.5 w-2.5 rounded-full bg-amber-400"></span><span class="h-2.5 w-2.5 rounded-full bg-emerald-400"></span></span>
            </div>
            <pre class="overflow-x-auto p-4 text-sm leading-relaxed text-slate-100"><code><?= rn_esc($code) ?></code></pre>
        </div>
        <?php
    }
}

if (!function_exists('rn_code_tabs')) {
    /**
     * Render an interactive, mobile-safe code card.
     *
     * @param array<int, array{label?: string, code?: string, language?: string}> $files
     */
    function rn_code_tabs(array $files, string $title = 'Example'): void
    {
        static $instance = 0;
        static $scriptPrinted = false;

        $instance++;
        $rootId = 'ozi-code-tabs-' . $instance;
        $files = array_values($files);

        if ($files === []) {
            rn_code_block('', $title);
            return;
        }
        ?>
        <div id="<?= rn_esc($rootId) ?>" class="w-full min-w-0 max-w-full overflow-hidden rounded-2xl border border-slate-800 bg-slate-950 shadow-sm" data-ozi-code-tabs>
            <div class="flex items-center justify-between gap-2 border-b border-slate-800 bg-slate-900 px-3 py-2">
                <div class="flex min-w-0 flex-1 items-center gap-1 overflow-x-auto ozi-scrollbar">
                    <span class="mr-2 hidden text-[11px] font-semibold uppercase tracking-wider text-slate-400 sm:inline"><?= rn_esc($title) ?></span>
                    <div class="flex min-w-0 flex-1" role="tablist" aria-label="<?= rn_esc($title) ?> code tabs">
                        <?php foreach ($files as $index => $file): ?>
                            <button
                                type="button"
                                role="tab"
                                aria-selected="<?= $index === 0 ? 'true' : 'false' ?>"
                                aria-controls="<?= rn_esc($rootId . '-panel-' . $index) ?>"
                                data-ozi-code-tab="<?= $index ?>"
                                class="whitespace-nowrap rounded-md px-3 py-1.5 text-xs font-semibold transition <?= $index === 0 ? 'bg-slate-800 text-white' : 'text-slate-400 hover:text-slate-200' ?>"
                            ><?= rn_esc($file['label'] ?? ('File ' . ($index + 1))) ?></button>
                        <?php endforeach; ?>
                    </div>
                </div>
                <span class="ml-2 inline-flex flex-none items-center gap-1" aria-hidden="true">
                    <span class="h-2.5 w-2.5 rounded-full bg-red-400"></span>
                    <span class="h-2.5 w-2.5 rounded-full bg-amber-400"></span>
                    <span class="h-2.5 w-2.5 rounded-full bg-emerald-400"></span>
                </span>
            </div>

            <?php foreach ($files as $index => $file): ?>
                <div
                    id="<?= rn_esc($rootId . '-panel-' . $index) ?>"
                    role="tabpanel"
                    data-ozi-code-panel="<?= $index ?>"
                    <?= $index === 0 ? '' : 'hidden' ?>
                >
                    <pre class="ozi-scrollbar max-w-full overflow-x-auto p-4 text-sm leading-relaxed text-slate-100"><code><?= rn_esc($file['code'] ?? '') ?></code></pre>
                    <?php if (!empty($file['language'])): ?>
                        <div class="border-t border-slate-800 px-4 py-2 text-[10px] font-semibold uppercase tracking-wider text-slate-400">
                            <?= rn_esc($file['language']) ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
        <?php if (!$scriptPrinted): ?>
            <?php $scriptPrinted = true; ?>
            <script>
                (function () {
                    if (window.__oziCodeTabsReady) return;
                    window.__oziCodeTabsReady = true;

                    document.addEventListener('click', function (event) {
                        if (!(event.target instanceof Element)) return;
                        var tab = event.target.closest('[data-ozi-code-tab]');
                        if (!tab) return;

                        var root = tab.closest('[data-ozi-code-tabs]');
                        if (!root) return;

                        var selected = tab.getAttribute('data-ozi-code-tab');

                        root.querySelectorAll('[data-ozi-code-tab]').forEach(function (button) {
                            var active = button === tab;
                            button.classList.toggle('bg-slate-800', active);
                            button.classList.toggle('text-white', active);
                            button.classList.toggle('text-slate-400', !active);
                            button.setAttribute('aria-selected', active ? 'true' : 'false');
                        });

                        root.querySelectorAll('[data-ozi-code-panel]').forEach(function (panel) {
                            panel.hidden = panel.getAttribute('data-ozi-code-panel') !== selected;
                        });
                    });
                })();
            </script>
        <?php endif; ?>
        <?php
    }
}

if (!function_exists('rn_footer')) {
    function rn_footer(): void
    {
        $year = date('Y');
        ?>
        <footer class="border-t border-slate-200 bg-slate-50">
            <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
                <div class="grid gap-8 sm:grid-cols-2 lg:grid-cols-5">
                    <div class="lg:col-span-1">
                        <a href="<?= rn_esc(linkTo('homepage')) ?>" class="flex items-center gap-2 text-slate-900 no-underline">
                            <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-indigo-600 text-white"><i class="fas fa-bolt"></i></span>
                            <span class="text-lg font-extrabold">oziScript</span>
                        </a>
                        <p class="mt-4 text-sm leading-relaxed text-slate-500">Learn once, build anywhere. Create web, PWA and native apps with PHP widgets and cores.</p>
                    </div>
                    <div>
                        <h4 class="text-sm font-bold uppercase tracking-wider text-slate-900">Develop</h4>
                        <ul class="mt-4 space-y-2 text-sm text-slate-600">
                            <li><a href="<?= rn_esc(linkTo('docs')) ?>" class="no-underline hover:text-indigo-600">Docs</a></li>
                            <li><a href="<?= rn_esc(linkTo('components')) ?>" class="no-underline hover:text-indigo-600">Components</a></li>
                            <li><a href="<?= rn_esc(linkTo('apis')) ?>" class="no-underline hover:text-indigo-600">APIs</a></li>
                            <li><a href="<?= rn_esc(linkTo('architecture')) ?>" class="no-underline hover:text-indigo-600">Architecture</a></li>
                        </ul>
                    </div>
                    <div>
                        <h4 class="text-sm font-bold uppercase tracking-wider text-slate-900">Participate</h4>
                        <ul class="mt-4 space-y-2 text-sm text-slate-600">
                            <li><a href="<?= rn_esc(linkTo('community')) ?>" class="no-underline hover:text-indigo-600">Community</a></li>
                            <li><a href="<?= rn_esc(linkTo('contributing')) ?>" class="no-underline hover:text-indigo-600">Contributing</a></li>
                            <li><a href="<?= rn_esc(linkTo('releases')) ?>" class="no-underline hover:text-indigo-600">Releases</a></li>
                            <li><a href="<?= rn_esc(linkTo('updates')) ?>" class="no-underline hover:text-indigo-600">Updates</a></li>
                        </ul>
                    </div>
                    <div>
                        <h4 class="text-sm font-bold uppercase tracking-wider text-slate-900">Find us</h4>
                        <ul class="mt-4 space-y-2 text-sm text-slate-600">
                            <li><a href="https://github.com/datruth14/oziScript" target="_blank" rel="noopener noreferrer" class="no-underline hover:text-indigo-600"><i class="fab fa-github mr-2"></i>GitHub</a></li>
                            <li><a href="https://github.com/datruth14/oziDependencies" target="_blank" rel="noopener noreferrer" class="no-underline hover:text-indigo-600"><i class="fas fa-puzzle-piece mr-2"></i>oziDependencies</a></li>
                        </ul>
                    </div>
                    <div>
                        <h4 class="text-sm font-bold uppercase tracking-wider text-slate-900">Explore More</h4>
                        <ul class="mt-4 space-y-2 text-sm text-slate-600">
                            <li><a href="<?= rn_esc(linkTo('showcase')) ?>" class="no-underline hover:text-indigo-600">Showcase</a></li>
                            <li><a href="<?= rn_esc(linkTo('blog')) ?>" class="no-underline hover:text-indigo-600">Blog</a></li>
                            <li><a href="<?= rn_esc(linkTo('widget')) ?>" class="no-underline hover:text-indigo-600">Widget demo</a></li>
                            <li><a href="<?= rn_esc(linkTo('dashboard')) ?>" class="no-underline hover:text-indigo-600">Dashboard</a></li>
                        </ul>
                    </div>
                </div>
                <div class="mt-10 flex flex-col items-center justify-between gap-3 border-t border-slate-200 pt-6 text-sm text-slate-500 sm:flex-row">
                    <p>&copy; <?= rn_esc($year) ?> oziScript. Built with PHP widgets and cores.</p>
                    <p>Learn once, build anywhere.</p>
                </div>
            </div>
        </footer>
        <?php
    }
}

if (!function_exists('rn_docs_page_start')) {
    function rn_docs_page_start(string $active, string $eyebrow, string $title, string $description): void
    {
        rn_top_nav($active);
        ?>
        <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
            <div class="flex gap-10">
                <?php rn_docs_sidebar($active); ?>
                <main class="min-w-0 flex-1">
                    <div class="max-w-3xl">
                        <p class="text-sm font-bold uppercase tracking-wider text-indigo-600"><?= rn_esc($eyebrow) ?></p>
                        <h1 class="mt-2 text-4xl font-extrabold tracking-tight text-slate-900 sm:text-5xl"><?= rn_esc($title) ?></h1>
                        <p class="mt-4 text-lg leading-relaxed text-slate-600"><?= rn_esc($description) ?></p>
                    </div>
                    <div class="mt-10 max-w-3xl space-y-10">
        <?php
    }
}

if (!function_exists('rn_docs_page_end')) {
    function rn_docs_page_end(): void
    {
        ?>
                    </div>
                </main>
            </div>
        </div>
        <?php
        rn_footer();
    }
}
