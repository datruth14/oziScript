<?php
require_once __DIR__ . '/comp_files/rn_site.php';
require_once __DIR__ . '/comp_files/updates.php';

$release = ozi_release_snapshot();
rn_top_nav('releases');
?>

<section class="bg-white px-4 py-16 sm:px-6 lg:px-8">
    <div class="mx-auto max-w-7xl">
        <div class="max-w-3xl">
            <p class="text-sm font-bold uppercase tracking-wider text-indigo-600">Updates</p>
            <h1 class="mt-2 text-4xl font-extrabold tracking-tight text-slate-900 sm:text-5xl">What's new in oziScript</h1>
            <p class="mt-4 text-lg text-slate-600">The latest framework build is large-app ready without changing the simple widget workflow. This page shares the same release snapshot used across the site.</p>
        </div>

        <div class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-5">
                <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">Release snapshot</div>
                <div class="mt-2 text-xl font-bold text-slate-900"><?= rn_esc($release['date']) ?></div>
                <div class="text-sm text-indigo-600"><?= rn_esc($release['commit']) ?></div>
            </div>
            <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-5">
                <div class="text-xs font-semibold uppercase tracking-wider text-emerald-700">CI</div>
                <div class="mt-2 text-xl font-bold text-emerald-800">Green</div>
                <div class="text-sm text-emerald-700">All checks passed</div>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-5">
                <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">Coverage</div>
                <div class="mt-2 text-xl font-bold text-slate-900"><?= rn_esc($release['coverage']) ?></div>
                <div class="text-sm text-slate-600"><?= (int)$release['tests'] ?> tests / <?= (int)$release['assertions'] ?> assertions</div>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-5">
                <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">Defaults</div>
                <div class="mt-2 text-xl font-bold text-slate-900">1 database.sql</div>
                <div class="text-sm text-slate-600">CSRF on</div>
            </div>
        </div>

        <div class="mt-12 grid gap-6 lg:grid-cols-3">
            <div class="lg:col-span-2 space-y-5">
                <?php foreach ($release['changes'] as $index => $change): ?>
                    <article class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
                        <div class="flex items-center gap-3">
                            <span class="inline-flex h-11 w-11 items-center justify-center rounded-2xl bg-indigo-600 text-white"><i class="<?= rn_esc($change['icon']) ?>"></i></span>
                            <div>
                                <div class="text-xs font-bold uppercase tracking-wider text-indigo-600"><?= rn_esc($change['label']) ?></div>
                                <div class="text-xs text-slate-400">Update <?= rn_esc(str_pad((string)($index + 1), 2, '0', STR_PAD_LEFT)) ?></div>
                            </div>
                        </div>
                        <h2 class="mt-4 text-xl font-bold text-slate-900"><?= rn_esc($change['title']) ?></h2>
                        <p class="mt-2 text-slate-600"><?= rn_esc($change['body']) ?></p>
                        <a href="<?= rn_esc($change['href']) ?>" target="_blank" rel="noopener noreferrer" class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-indigo-600 no-underline hover:text-indigo-800"><?= rn_esc($change['link']) ?> <i class="fas fa-arrow-up-right-from-square text-xs"></i></a>
                    </article>
                <?php endforeach; ?>
            </div>
            <aside class="space-y-5">
                <div class="rounded-3xl border border-emerald-200 bg-emerald-50 p-6">
                    <h3 class="font-bold text-emerald-900"><i class="fas fa-circle-check mr-2"></i>Verified automatically</h3>
                    <ul class="mt-4 space-y-2 text-sm text-emerald-900/80">
                        <li>PHP lint and smoke tests on every push</li>
                        <li>PHPUnit on in-memory SQLite in CI</li>
                        <li>80% coverage gate and route smoke test</li>
                        <li>CSRF rejection and rate-limit checks</li>
                    </ul>
                </div>
                <div class="rounded-3xl border border-slate-200 bg-white p-6">
                    <h3 class="font-bold text-slate-900">Release links</h3>
                    <div class="mt-4 flex flex-col gap-2 text-sm">
                        <a href="<?= rn_esc($release['links']['workflow']) ?>" target="_blank" rel="noopener noreferrer" class="text-indigo-600 no-underline hover:text-indigo-800">CI workflow</a>
                        <a href="<?= rn_esc($release['links']['compare']) ?>" target="_blank" rel="noopener noreferrer" class="text-indigo-600 no-underline hover:text-indigo-800">Compare commits</a>
                        <a href="<?= rn_esc($release['links']['release_notes']) ?>" target="_blank" rel="noopener noreferrer" class="text-indigo-600 no-underline hover:text-indigo-800">Release checklist</a>
                        <a href="<?= rn_esc($release['links']['repository']) ?>" target="_blank" rel="noopener noreferrer" class="text-indigo-600 no-underline hover:text-indigo-800">Repository</a>
                    </div>
                </div>
            </aside>
        </div>
    </div>
</section>

<?php rn_footer(); ?>
