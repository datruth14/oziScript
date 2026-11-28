<?php
require_once __DIR__ . '/comp_files/rn_site.php';
require_once __DIR__ . '/comp_files/updates.php';

$release = ozi_release_snapshot();
rn_docs_page_start('releases', 'Reference', 'Releases', 'Track oziScript releases, CI status and production readiness. This page shares the same release snapshot used by /updates.');
?>

<section>
    <div class="grid gap-4 sm:grid-cols-2">
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">Current release</div>
            <div class="mt-2 text-xl font-bold text-slate-900"><?= rn_esc($release['date']) ?></div>
            <p class="mt-1 text-sm text-slate-600">Commit <a href="<?= rn_esc($release['links']['commit']) ?>" target="_blank" rel="noopener noreferrer" class="text-indigo-600 hover:text-indigo-800"><?= rn_esc($release['commit']) ?></a></p>
        </div>
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-5">
            <div class="text-xs font-semibold uppercase tracking-wider text-emerald-700">CI status</div>
            <div class="mt-2 text-xl font-bold text-emerald-800">Green</div>
            <p class="mt-1 text-sm text-emerald-700"><?= rn_esc($release['coverage']) ?> coverage, <?= (int)$release['tests'] ?> tests / <?= (int)$release['assertions'] ?> assertions.</p>
        </div>
    </div>
</section>

<section>
    <h2 class="text-2xl font-bold text-slate-900">Release highlights</h2>
    <div class="mt-4 space-y-4">
        <?php foreach ($release['changes'] as $change): ?>
            <article class="rounded-2xl border border-slate-200 bg-white p-5">
                <div class="text-xs font-bold uppercase tracking-wider text-indigo-600"><?= rn_esc($change['label']) ?></div>
                <h3 class="mt-1 font-semibold text-slate-900"><?= rn_esc($change['title']) ?></h3>
                <p class="mt-2 text-sm text-slate-600"><?= rn_esc($change['body']) ?></p>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<section>
    <h2 class="text-2xl font-bold text-slate-900">More details</h2>
    <p class="mt-3 text-slate-600">See the full updates page for the complete changelog layout and release verification notes.</p>
    <a href="<?= rn_esc(linkTo('updates')) ?>" class="mt-4 inline-flex items-center rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white no-underline hover:bg-indigo-700">Open /updates</a>
</section>

<?php rn_docs_page_end(); ?>
