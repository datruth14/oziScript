<?php
/**
 * Ozi Script Base UI Kit
 * Modern, dependency-free widgets built with Tailwind CSS.
 * No Bootstrap here - classes are pure Tailwind utilities.
 */

/**
 * Modern Navigation Bar
 * Sticky, translucent with blur. Mobile menu is driven by vanilla JS.
 */
function ozi_nav_simple($brand = "oziScript", $links = ['Home' => '/', 'About' => '/about']) {
    $menu = '';
    foreach ($links as $label => $url) {
        $menu .= '<a href="' . $url . '" class="rounded-lg px-3 py-2 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900">' . $label . '</a>';
    }
    echo '
    <nav class="sticky top-0 z-50 border-b border-slate-200/80 bg-white/85 backdrop-blur-md">
        <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-3">
            <a href="/" class="flex items-center gap-2 text-lg font-extrabold tracking-tight text-slate-900">' . $brand . '</a>

            <button type="button" id="ozi-nav-toggle" aria-label="Toggle menu" class="inline-flex h-10 w-10 items-center justify-center rounded-lg text-slate-700 transition hover:bg-slate-100 sm:hidden">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>

            <div id="ozi-nav-menu" class="hidden sm:block">
                <div class="flex flex-col gap-1 pt-3 sm:flex-row sm:items-center sm:pt-0">' . $menu . '</div>
            </div>
        </div>
    </nav>
    <script>
    (function () {
        var trigger = document.getElementById("ozi-nav-toggle");
        var menu = document.getElementById("ozi-nav-menu");
        if (!trigger || !menu) return;
        trigger.addEventListener("click", function () { menu.classList.toggle("hidden"); });
        window.addEventListener("resize", function () {
            if (window.innerWidth >= 640) menu.classList.remove("hidden");
        });
    })();
    </script>';
}

/**
 * Modern Hero Section
 * Flutter-landing inspired: clean white backdrop, soft blue light, gradient
 * headline, CTA buttons and a phone/app mockup built in pure CSS. The $img
 * (your app icon or screenshot) is rendered inside the mockup's screen.
 */
function ozi_hero_modern($title = "Build Hybrid Apps Effortlessly", $desc = "The first framework designed for creators who hate complex coding. Use simple functions to build beautiful experiences.", $cta = "Get Started", $img = "assets/media/images/icons/android-chrome-192x192.png", $ctaUrl = null, $docsUrl = null) {
    $appName  = htmlspecialchars((string)ozi_app_config('name', 'oziScript'));
    $ctaLabel = htmlspecialchars((string) $cta, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $ctaHref  = $ctaUrl === null ? null : htmlspecialchars((string) $ctaUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $docsHref = $docsUrl === null ? null : htmlspecialchars((string) $docsUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

    // Optional URLs turn the stock buttons into real links without changing
    // the calling convention of existing apps.
    $primaryAction = $ctaHref === null
        ? '<button type="button" class="rounded-xl bg-gradient-to-r from-sky-600 via-blue-600 to-indigo-600 px-7 py-3 text-sm font-semibold text-white shadow-lg shadow-blue-600/25 transition hover:brightness-110">' . $ctaLabel . '</button>'
        : '<a href="' . $ctaHref . '" class="inline-flex items-center rounded-xl bg-gradient-to-r from-sky-600 via-blue-600 to-indigo-600 px-7 py-3 text-sm font-semibold text-white shadow-lg shadow-blue-600/25 transition hover:brightness-110">' . $ctaLabel . '</a>';

    $secondaryAction = $docsHref === null
        ? '<button type="button" class="rounded-xl border border-slate-200 bg-white px-7 py-3 text-sm font-semibold text-slate-700 shadow-sm transition hover:border-slate-300 hover:shadow-md">Documentation</button>'
        : '<a href="' . $docsHref . '" target="_blank" rel="noopener noreferrer" class="inline-flex items-center rounded-xl border border-slate-200 bg-white px-7 py-3 text-sm font-semibold text-slate-700 shadow-sm transition hover:border-slate-300 hover:shadow-md">Documentation</a>';

    echo '
    <section class="relative overflow-hidden bg-white">
        <div aria-hidden="true" class="pointer-events-none absolute -top-24 right-0 h-96 w-96 rounded-full bg-gradient-to-br from-sky-200/50 to-indigo-100/60 blur-3xl"></div>
        <div aria-hidden="true" class="pointer-events-none absolute -bottom-32 -left-24 h-80 w-80 rounded-full bg-gradient-to-br from-indigo-100/60 to-transparent blur-3xl"></div>

        <div class="relative mx-auto grid max-w-6xl items-center gap-14 px-4 py-20 sm:py-24 md:grid-cols-2">
            <div class="ozi-fade-up text-center md:text-left">
                <span class="mb-5 inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white px-3 py-1 text-xs font-semibold text-slate-500 shadow-sm">
                    <span class="flex h-2 w-2"><span class="absolute inline-flex h-2 w-2 animate-ping rounded-full bg-sky-400 opacity-75"></span><span class="relative inline-flex h-2 w-2 rounded-full bg-sky-500"></span></span>
                    ' . $appName . '
                </span>
                <h1 class="mb-5 text-4xl font-extrabold leading-tight tracking-tight sm:text-5xl">
                    <span class="bg-gradient-to-r from-sky-600 via-blue-600 to-indigo-600 bg-clip-text text-transparent">' . $title . '</span>
                </h1>
                <p class="mb-8 text-lg leading-relaxed text-slate-600">' . $desc . '</p>
                <div class="flex flex-wrap justify-center gap-3 md:justify-start">' . $primaryAction . $secondaryAction . '</div>
            </div>

            <div class="ozi-fade-up relative hidden md:block">
                <div class="relative mx-auto w-72">
                    <div class="rounded-[2.5rem] border-[10px] border-slate-900 bg-slate-900 shadow-2xl shadow-slate-900/25">
                        <div class="overflow-hidden rounded-[1.75rem] bg-white">
                            <div class="flex items-center justify-between bg-gradient-to-r from-sky-600 to-indigo-600 px-5 py-3.5 text-white">
                                <i class="fas fa-bolt text-xs"></i>
                                <span class="text-xs font-semibold">' . $appName . '</span>
                                <i class="fas fa-bell text-xs"></i>
                            </div>
                            <div class="space-y-3 p-4">
                                <div class="rounded-2xl bg-gradient-to-br from-sky-500 to-indigo-600 p-4 text-white">
                                    <p class="text-[10px] font-semibold uppercase tracking-wider opacity-80">Welcome back</p>
                                    <p class="mt-1 text-sm font-bold">Your dashboard is ready</p>
                                </div>
                                <div class="rounded-2xl bg-slate-50 p-3 ring-1 ring-slate-100">
                                    <img src="' . $img . '" alt="app icon" class="h-8 w-8 rounded-xl">
                                    <p class="mt-2 text-xs font-semibold text-slate-800">' . $appName . '</p>
                                    <div class="mt-2 h-1.5 w-3/4 rounded-full bg-slate-200"><div class="h-1.5 w-2/3 rounded-full bg-gradient-to-r from-sky-500 to-indigo-500"></div></div>
                                </div>
                                <div class="flex items-center gap-3 rounded-2xl bg-white p-3 ring-1 ring-slate-100">
                                    <div class="h-9 w-9 rounded-xl bg-gradient-to-br from-sky-400 to-indigo-500"></div>
                                    <div class="flex-1 space-y-1.5">
                                        <div class="h-2 w-3/4 rounded-full bg-slate-200"></div>
                                        <div class="h-2 w-1/2 rounded-full bg-slate-100"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="absolute -right-4 top-16 w-40 rounded-2xl bg-white p-4 text-center shadow-xl shadow-slate-900/10 ring-1 ring-slate-100">
                    <p class="text-xs font-medium text-slate-400">Screens</p>
                    <p class="text-2xl font-extrabold text-slate-900">4</p>
                    <div class="mt-2 h-1.5 rounded-full bg-slate-100"><div class="h-1.5 w-4/5 rounded-full bg-gradient-to-r from-sky-500 to-indigo-500"></div></div>
                </div>
            </div>
        </div>
    </section>';
}

/**
 * Clean Professional Footer
 */
function ozi_footer_clean($copyright = "oziScript Framework") {
    echo '
    <footer class="border-t border-slate-200 bg-white">
        <div class="mx-auto flex max-w-6xl flex-col items-center justify-between gap-4 px-4 py-8 sm:flex-row">
            <p class="text-sm text-slate-500">&copy; ' . date("Y") . ' ' . $copyright . '</p>

            <a href="/" title="Home">
                <img src="assets/media/images/icons/favicon-32x32.png" alt="logo" class="h-8 w-8">
            </a>

            <ul class="flex items-center gap-5 text-sm text-slate-500">
                <li><a href="#" class="transition hover:text-slate-900">Privacy</a></li>
                <li><a href="#" class="transition hover:text-slate-900">Terms</a></li>
                <li><a href="#" class="transition hover:text-slate-900">Contact</a></li>
            </ul>
        </div>
    </footer>';
}

/**
 * Sidebar App Shell - OPENS the layout.
 *
 * A dark fixed sidebar (collapses to a drawer on mobile) next to a fluid
 * content area, tuned for dashboards / app screens. Pair it with
 * ozi_sidebar_end() which closes the layout and wires the drawer JS.
 *
 *  ------- BUILT-IN APP SHELL --------------------------------------------
 *  When the "sidebar" key in system_files/config/app.php has enabled: true,
 *  ui_config.php wraps EVERY screen in this layout automatically, so screens
 *  only ever print content. Brand + links come from that config.
 *
 *  You can still call these two functions directly inside a component to
 *  build a manual / nested layout, e.g.:
 *
 *   ozi_sidebar_start(
 *       brand: "My App",
 *       links: ["Dashboard" => linkTo("dashboard"), "Home" => linkTo("homepage")],
 *       active: "Dashboard"            // optional; defaults to URL matching
 *   );
 *   // ... your page content ...
 *   ozi_sidebar_end();
 *
 * @param string $brand Brand shown at the top of the sidebar.
 * @param array  $links Ordered label => URL pairs for the nav.
 * @param string $active Optional override for the active nav item; accepts
 *                       the link's label or URL. Defaults to auto-matching
 *                       the current request URL.
 */
function ozi_sidebar_start($brand = "oziScript", $links = [], $active = '') {
    $currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);

    $nav = '';
    foreach ($links as $label => $url) {
        if ($active !== '') {
            $isActive = ($active === $label || $active === $url);
        } else {
            $isActive = ($url === $currentPath);
        }
        $linkClass = $isActive
            ? 'bg-indigo-600 text-white'
            : 'text-slate-400 hover:bg-slate-800 hover:text-white';
        $nav .= '<a href="' . $url . '" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition ' . $linkClass . '">' . $label . '</a>';
    }

    echo '
    <div class="flex min-h-screen bg-slate-100">
        <aside id="ozi-sidebar" class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col bg-slate-900 text-slate-300 transition-transform duration-200 lg:translate-x-0">
            <div class="flex items-center justify-between border-b border-slate-800 px-5 py-4">
                <a href="/" class="font-extrabold tracking-tight text-white">' . $brand . '</a>
                <button type="button" id="ozi-sidebar-close" aria-label="Close menu" class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-800 hover:text-white lg:hidden">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4">' . $nav . '</nav>

            <div class="border-t border-slate-800 px-5 py-3 text-xs text-slate-500">
                ' . $brand . ' &middot; v' . ozi_app_config('version') . '
            </div>
        </aside>

        <div id="ozi-sidebar-backdrop" class="fixed inset-0 z-30 hidden bg-slate-900/50 lg:hidden"></div>

        <main class="relative z-0 min-w-0 flex-1 lg:pl-64">
            <div class="sticky top-0 z-20 flex items-center gap-3 border-b border-slate-200 bg-white/80 px-4 py-3 backdrop-blur lg:hidden">
                <button type="button" id="ozi-sidebar-toggle" aria-label="Open menu" class="inline-flex h-10 w-10 items-center justify-center rounded-lg text-slate-700 transition hover:bg-slate-100">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
                <span class="font-semibold text-slate-900">' . $brand . '</span>
            </div>

            <div class="mx-auto max-w-5xl px-4 py-8">';
}

/**
 * Sidebar App Shell - CLOSES the layout (see ozi_sidebar_start()).
 */
function ozi_sidebar_end() {
    echo '
            </div>
        </main>
    </div>
    <script>
    (function () {
        var sidebar  = document.getElementById("ozi-sidebar");
        var toggle   = document.getElementById("ozi-sidebar-toggle");
        var close    = document.getElementById("ozi-sidebar-close");
        var backdrop = document.getElementById("ozi-sidebar-backdrop");

        function openSidebar() {
            if (!sidebar || !backdrop) return;
            sidebar.classList.remove("-translate-x-full");
            backdrop.classList.remove("hidden");
        }
        function closeSidebar() {
            if (!sidebar || !backdrop) return;
            sidebar.classList.add("-translate-x-full");
            backdrop.classList.add("hidden");
        }

        if (toggle)   toggle.addEventListener("click", openSidebar);
        if (close)    close.addEventListener("click", closeSidebar);
        if (backdrop) backdrop.addEventListener("click", closeSidebar);
        document.addEventListener("keydown", function (event) {
            if (event.key === "Escape") closeSidebar();
        });
        window.addEventListener("resize", function () {
            if (window.innerWidth >= 1024 && sidebar && backdrop) {
                sidebar.classList.remove("-translate-x-full");
                backdrop.classList.add("hidden");
            }
        });
    })();
    </script>';
}
