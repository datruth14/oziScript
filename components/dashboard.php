<?php
require_once __DIR__ . '/comp_files/rn_site.php';
require_once __DIR__ . '/comp_files/updates.php';
$release = ozi_release_snapshot();

rn_docs_page_start('docs', 'App', 'Dashboard', 'A sample app screen inside the new oziScript docs-style shell. The old global dark sidebar is disabled; pages now provide their own navigation.');
?>

<section class="grid gap-4 sm:grid-cols-2">
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="text-sm text-slate-500">Platform</div>
        <div class="mt-2 text-2xl font-bold text-slate-900" id="dash-platform">web</div>
        <p class="mt-1 text-sm text-slate-500">Detected via OziDevice.</p>
    </div>
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="text-sm text-slate-500">Framework version</div>
        <div class="mt-2 text-2xl font-bold text-slate-900"><?= rn_esc(ozi_app_config('version', '1.0.0')) ?></div>
        <p class="mt-1 text-sm text-slate-500">From app config.</p>
    </div>
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="text-sm text-slate-500">Current release</div>
        <div class="mt-2 text-2xl font-bold text-slate-900"><?= rn_esc($release['commit']) ?></div>
        <p class="mt-1 text-sm text-slate-500"><?= rn_esc($release['date']) ?>, CI green.</p>
    </div>
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="text-sm text-slate-500">Quality gate</div>
        <div class="mt-2 text-2xl font-bold text-slate-900"><?= rn_esc($release['coverage']) ?></div>
        <p class="mt-1 text-sm text-slate-500"><?= (int)$release['tests'] ?> tests / <?= (int)$release['assertions'] ?> assertions.</p>
    </div>
</section>

<section>
    <h2 class="text-2xl font-bold text-slate-900">Where the shell comes from</h2>
    <p class="mt-3 text-slate-600">The global sidebar in <code>system_files/config/app.php</code> is disabled. This page uses the shared <code>rn_top_nav()</code>, <code>rn_docs_sidebar()</code> and <code>rn_footer()</code> helpers from <code>components/comp_files/rn_site.php</code>.</p>
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
    if (window.OziDevice) {
        OziDevice.getInfo().then(function (info) {
            var el = document.getElementById('dash-platform');
            if (el && info && info.platform) el.textContent = info.platform;
        });
    }
});
</script>

<?php rn_docs_page_end(); ?>
