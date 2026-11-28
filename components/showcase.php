<?php
require_once __DIR__ . '/comp_files/rn_site.php';

rn_docs_page_start('showcase', 'Community', 'Showcase', 'See the kinds of products you can build with oziScript: documentation sites, dashboards, PWAs, native wrappers and API-driven apps.');
?>

<section>
    <div class="grid gap-4 sm:grid-cols-2">
        <div class="rounded-2xl border border-slate-200 bg-white p-6">
            <div class="text-indigo-600 text-xl"><i class="fas fa-book-open"></i></div>
            <h3 class="mt-3 font-semibold text-slate-900">Documentation sites</h3>
            <p class="mt-2 text-sm text-slate-600">Build docs and marketing pages with shared PHP helpers, widgets and Tailwind utilities - like this site.</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-6">
            <div class="text-indigo-600 text-xl"><i class="fas fa-gauge-high"></i></div>
            <h3 class="mt-3 font-semibold text-slate-900">Dashboards</h3>
            <p class="mt-2 text-sm text-slate-600">Use the Base UI Kit shell or custom docs-style sidebars for admin panels and internal tools.</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-6">
            <div class="text-indigo-600 text-xl"><i class="fas fa-mobile-screen"></i></div>
            <h3 class="mt-3 font-semibold text-slate-900">PWA and native apps</h3>
            <p class="mt-2 text-sm text-slate-600">Ship the same oziScript codebase with PWA support, OziDevice bridge APIs, and Electron/Capacitor/Android builds.</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-6">
            <div class="text-indigo-600 text-xl"><i class="fas fa-plug"></i></div>
            <h3 class="mt-3 font-semibold text-slate-900">API-driven products</h3>
            <p class="mt-2 text-sm text-slate-600">Expose cores as <code>/api/*</code> JSON endpoints and reuse the same business logic from web and native clients.</p>
        </div>
    </div>
</section>

<section>
    <h2 class="text-2xl font-bold text-slate-900">Build yours</h2>
    <p class="mt-3 text-slate-600">Start from a screen, compose widgets, add a core for backend logic, and use the CLI to grow the app.</p>
    <a href="<?= rn_esc(linkTo('docs')) ?>" class="mt-4 inline-flex items-center rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white no-underline hover:bg-indigo-700">Get started</a>
</section>

<?php rn_docs_page_end(); ?>
