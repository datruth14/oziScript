<?php
require_once __DIR__ . '/comp_files/rn_site.php';

rn_docs_page_start('architecture', 'Getting started', 'Architecture', 'oziScript separates routing, UI composition, backend logic, and platform capabilities so small projects stay simple and large apps stay organized.');
?>

<section>
    <h2 class="text-2xl font-bold text-slate-900">Request flow</h2>
    <p class="mt-3 text-slate-600">A URL resolves to a screen, the screen calls a view function, and the view loads a component. Components assemble widgets; cores handle backend work.</p>
    <div class="mt-4">
        <?php rn_code_block("Browser /docs\n  -> index.php boots system_config.php\n  -> ui_config.php renders shell\n  -> ScreenRouter() resolves screens/docs\n  -> docs() view loads components/docs.php\n  -> component renders widgets and helpers", 'Flow'); ?>
    </div>
</section>

<section>
    <h2 class="text-2xl font-bold text-slate-900">Key layers</h2>
    <div class="mt-4 space-y-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-5"><h3 class="font-semibold text-slate-900">Screens</h3><p class="mt-2 text-sm text-slate-600">Top-level route files in <code>screens/</code>. Keep them tiny - they should only call a view function.</p></div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5"><h3 class="font-semibold text-slate-900">Components</h3><p class="mt-2 text-sm text-slate-600">UI files in <code>components/</code>. They compose widgets, include display helpers, and print markup.</p></div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5"><h3 class="font-semibold text-slate-900">Cores</h3><p class="mt-2 text-sm text-slate-600">Backend files in <code>cores/</code>. They contain business logic, database access, and can return JSON.</p></div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5"><h3 class="font-semibold text-slate-900">System libraries</h3><p class="mt-2 text-sm text-slate-600">Framework config, router, API layer, device bridge, DB helpers, auth, CSRF, logging and UI kits live under <code>system_files/</code>.</p></div>
    </div>
</section>

<section>
    <h2 class="text-2xl font-bold text-slate-900">Platform bridge</h2>
    <p class="mt-3 text-slate-600">The OziDevice JavaScript API provides a common interface for web, PWA, Electron, Capacitor and native Android wrappers. Build targets are configured from <code>system_files/config/app.php</code>.</p>
</section>

<?php rn_docs_page_end(); ?>
