<?php
/**
 * ============================================================================
 *  WIDGETS DEMO  -  components/widget.php   (route: /widget)
 * ============================================================================
 *  A widget is just a PHP function (from a library or an installed package)
 *  that echoes ready-made HTML for you. You assemble pages by calling them.
 *
 *  1) The framework ships a small Base UI Kit:      system_files/libraries/base_ui_kit.php
 *     (ozi_nav_simple, ozi_hero_modern, ozi_footer_clean) - styled with Tailwind.
 *  2) Hundreds more widgets are installable from the oziDependencies repo:
 *
 *        php ozi widget list                        # see what exists
 *        php ozi widget <name> install              # download + auto-register
 *        php ozi widget <name> remove               # uninstall
 *
 *  3) Widgets may take arguments; use named args so intent is obvious:
 *        ozi_hero_modern(title: "Hi", desc: "World");
 *
 *  Below you will see the whole set of stock widgets + a custom section.
 *  The custom HTML is exactly how YOU would build a reusable widget:
 *  wrap markup in a function, put it in components/comp_files/, then call it.
 * ============================================================================
 */

// The app shell (sidebar) around this page is configured in app config,
// so this screen starts with content directly.

// Stock widget - hero
ozi_hero_modern(
    title: "Assemble from widgets",
    desc: "This whole screen is built from <code>ozi_hero_modern()</code>, custom sections, and stock widgets. No design system of your own needed.",
    cta: "Browse widgets",
    img: "assets/media/images/icons/favicon-32x32.png"
);
?>
<div class="mx-auto max-w-6xl px-4 py-16">
    <div class="grid gap-6 md:grid-cols-2">
        <div class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-md shadow-slate-900/5 sm:p-8 transition hover:-translate-y-1 hover:shadow-xl">
            <h5 class="text-xl font-bold text-slate-900"><i class="fas fa-star text-indigo-600 mr-2"></i>Stock widgets</h5>
            <p class="mt-2 mb-4 text-sm text-slate-500">Called directly; no install needed.</p>
            <pre class="rounded-xl bg-slate-900 p-3 text-xs text-slate-100 overflow-x-auto"><code>&lt;?php
ozi_nav_simple(brand: "My Brand", links: []);
ozi_hero_modern(title: "Hi", desc: "World");
ozi_footer_clean(copyright: "My App");
?&gt;</code></pre>
        </div>

        <div class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-md shadow-slate-900/5 sm:p-8 transition hover:-translate-y-1 hover:shadow-xl">
            <h5 class="text-xl font-bold text-slate-900"><i class="fas fa-download text-indigo-600 mr-2"></i>Installable widgets</h5>
            <p class="mt-2 mb-4 text-sm text-slate-500">Fetched from the marketplace, saved to <code>system_files/widgets/</code> and auto-registered in <code>system_config.php</code>.</p>
            <pre class="rounded-xl bg-slate-900 p-3 text-xs text-slate-100 overflow-x-auto"><code>php ozi widget list
php ozi widget fab install     # then call fab();
php ozi audit                  # verify what is installed</code></pre>
        </div>
    </div>
</div>

<?php
// Custom section written with plain Tailwind (this is allowed too).
// Turn this block into a function to reuse it on other screens.
?>
<div class="mx-auto max-w-6xl px-4 pb-16">
    <div class="rounded-3xl bg-gradient-to-r from-sky-500 via-blue-600 to-indigo-600 p-10 text-center text-white shadow-lg sm:p-16">
        <h2 class="text-2xl font-extrabold tracking-tight sm:text-3xl"><i class="fas fa-paint-brush mr-2"></i>Your markup works too</h2>
        <p class="mx-auto mt-3 max-w-xl text-white/85">Widgets are a shortcut - not a cage. You can drop any HTML, CSS or JS into a component.</p>
        <a href="<?= linkTo("homepage") ?>" class="mt-6 inline-flex rounded-xl bg-white px-6 py-3 text-sm font-semibold text-indigo-600 shadow transition hover:bg-indigo-50">Back to the tour</a>
        <a href="<?= linkTo("dashboard") ?>" class="mt-6 ms-3 inline-flex rounded-xl bg-white/15 px-6 py-3 text-sm font-semibold text-white ring-1 ring-white/40 transition hover:bg-white/25">Visit Dashboard</a>
    </div>
</div>