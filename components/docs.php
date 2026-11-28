<?php
require_once __DIR__ . '/comp_files/rn_site.php';

rn_docs_page_start('docs', 'Getting started', 'Learn oziScript', 'Build web, PWA and native apps by composing PHP widgets for UI and keeping business logic in cores.');
?>

<section>
    <h2 class="text-2xl font-bold text-slate-900">Installation</h2>
    <p class="mt-3 text-slate-600">Install oziScript with Composer, then serve the app locally with the built-in CLI server.</p>
    <div class="mt-4">
        <?php rn_code_block("composer create-project ozi/ozi_script projectName\ncd projectName\nphp ozi serve", 'Shell'); ?>
    </div>
</section>

<section>
    <h2 class="text-2xl font-bold text-slate-900">Project structure</h2>
    <div class="mt-4 grid gap-4 sm:grid-cols-2">
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <h3 class="font-semibold text-slate-900"><i class="fas fa-folder-open text-indigo-600 mr-2"></i>components/</h3>
            <p class="mt-2 text-sm text-slate-600">UI only. Assemble widgets and markup. No database or business logic.</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <h3 class="font-semibold text-slate-900"><i class="fas fa-server text-indigo-600 mr-2"></i>cores/</h3>
            <p class="mt-2 text-sm text-slate-600">Backend logic and data access. Cores can be called via <code>call_bk_request()</code> or exposed as <code>/bk/*</code> and <code>/api/*</code>.</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <h3 class="font-semibold text-slate-900"><i class="fas fa-route text-indigo-600 mr-2"></i>screens/</h3>
            <p class="mt-2 text-sm text-slate-600">Top-level routes. Each screen file maps a URL to a view function.</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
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
