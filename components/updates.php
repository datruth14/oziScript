<?php
/**
 * RELEASE UPDATES  -  components/updates.php   (route: /updates)
 *
 * Pure UI. The release facts live in comp_files/updates.php so the homepage
 * summary and this full changelog can never drift apart.
 */

require_once __DIR__ . '/comp_files/updates.php';
$release = ozi_release_snapshot();

ozi_hero_modern(
    title: "What's new in oziScript",
    desc: "The latest framework build is large-app ready without changing the simple widget workflow. Here is the release snapshot and everything that shipped to make it production-ready.",
    cta: "Back to the tour",
    img: "assets/media/images/icons/favicon-32x32.png",
    ctaUrl: linkTo("homepage"),
    docsUrl: "https://github.com/datruth14/oziScript#readme"
);
?>

<section class="border-y border-slate-200 bg-slate-50">
    <div class="mx-auto max-w-6xl px-4 py-14">
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <a href="<?= ozi_update_esc($release['links']['commit']) ?>" target="_blank" rel="noopener noreferrer" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Release snapshot</span>
                <strong class="mt-2 block text-xl font-extrabold text-slate-900"><?= ozi_update_esc($release['date']) ?></strong>
                <span class="mt-1 block text-xs text-indigo-600"><?= ozi_update_esc($release['commit']) ?></span>
            </a>
            <a href="<?= ozi_update_esc($release['links']['workflow']) ?>" target="_blank" rel="noopener noreferrer" class="rounded-2xl border border-emerald-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">CI on that commit</span>
                <strong class="mt-2 block text-xl font-extrabold text-emerald-600">All checks passed</strong>
                <span class="mt-1 block text-xs text-slate-500">Push-triggered workflow</span>
            </a>
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Test coverage</span>
                <strong class="mt-2 block text-xl font-extrabold text-indigo-600"><?= ozi_update_esc($release['coverage']) ?></strong>
                <span class="mt-1 block text-xs text-slate-500"><?= (int) $release['tests'] ?> tests &middot; <?= (int) $release['assertions'] ?> assertions</span>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Compatibility</span>
                <strong class="mt-2 block text-xl font-extrabold text-slate-900">No rewrite needed</strong>
                <span class="mt-1 block text-xs text-slate-500">ozi_db_*() shims still load</span>
            </div>
        </div>
    </div>
</section>

<section class="mx-auto max-w-6xl px-4 py-16">
    <div class="max-w-2xl">
        <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Changelog</span>
        <h2 class="mt-2 text-3xl font-extrabold tracking-tight text-slate-900">Everything in this build</h2>
        <p class="mt-3 text-slate-500">
            These changes are live on the GitHub-connected deployment. Follow a link to see the
            exact code and usage notes in the repository.
        </p>
    </div>

    <div class="mt-10 grid gap-6 md:grid-cols-2">
        <?php foreach ($release['changes'] as $index => $change): ?>
            <article class="flex flex-col rounded-3xl border border-slate-200/80 bg-white p-6 shadow-md shadow-slate-900/5 transition hover:-translate-y-1 hover:shadow-xl sm:p-7">
                <div class="flex items-center gap-3">
                    <span class="inline-flex h-11 w-11 items-center justify-center rounded-2xl bg-gradient-to-br from-sky-500 to-indigo-600 text-white shadow-sm">
                        <i class="<?= ozi_update_esc($change['icon']) ?>"></i>
                    </span>
                    <div>
                        <span class="block text-xs font-bold uppercase tracking-wider text-indigo-600"><?= ozi_update_esc($change['label']) ?></span>
                        <span class="block text-xs text-slate-400">Update <?= ozi_update_esc(str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT)) ?></span>
                    </div>
                </div>

                <h3 class="mt-5 text-xl font-bold text-slate-900"><?= ozi_update_esc($change['title']) ?></h3>
                <p class="mt-2 flex-1 text-sm leading-relaxed text-slate-500"><?= ozi_update_esc($change['body']) ?></p>

                <a href="<?= ozi_update_esc($change['href']) ?>" target="_blank" rel="noopener noreferrer" class="mt-5 inline-flex items-center gap-2 self-start text-sm font-semibold text-indigo-600 transition hover:text-indigo-800">
                    <?= ozi_update_esc($change['link']) ?> <i class="fas fa-arrow-up-right-from-square text-xs"></i>
                </a>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<section class="mx-auto max-w-6xl px-4 pb-20">
    <div class="grid gap-6 lg:grid-cols-2">
        <div class="rounded-3xl border border-emerald-200 bg-emerald-50/70 p-7 sm:p-9">
            <h3 class="text-xl font-bold text-emerald-900"><i class="fas fa-circle-check mr-2"></i>Verified automatically</h3>
            <ul class="mt-5 space-y-3 text-sm text-emerald-900/80">
                <li><i class="fas fa-check mr-2 text-emerald-600"></i>PHP lint and helper smoke tests on every push</li>
                <li><i class="fas fa-check mr-2 text-emerald-600"></i>PHPUnit against in-memory SQLite in CI</li>
                <li><i class="fas fa-check mr-2 text-emerald-600"></i>80% coverage gate and HTTP route smoke test</li>
                <li><i class="fas fa-check mr-2 text-emerald-600"></i>CSRF rejection and rate-limit checks</li>
            </ul>
            <a href="<?= ozi_update_esc($release['links']['workflow']) ?>" target="_blank" rel="noopener noreferrer" class="mt-6 inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-700">
                Open CI workflow <i class="fas fa-arrow-right"></i>
            </a>
        </div>

        <div class="rounded-3xl border border-amber-200 bg-amber-50/70 p-7 sm:p-9">
            <h3 class="text-xl font-bold text-amber-900"><i class="fas fa-clipboard-check mr-2"></i>Still a human release gate</h3>
            <p class="mt-4 text-sm leading-relaxed text-amber-900/80">
                Native builds get a tools/config pre-flight automatically, but physical-device
                sign-off cannot be automated. Check the release checklist before tagging a
                production release.
            </p>
            <div class="mt-6 flex flex-wrap gap-3">
                <a href="<?= ozi_update_esc($release['links']['release_notes']) ?>" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 rounded-xl bg-amber-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-amber-700">
                    Release checklist <i class="fas fa-arrow-right"></i>
                </a>
                <a href="<?= ozi_update_esc($release['links']['device_validation']) ?>" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 rounded-xl border border-amber-300 bg-white px-5 py-2.5 text-sm font-semibold text-amber-800 transition hover:bg-amber-100">
                    Device validation
                </a>
            </div>
        </div>
    </div>

    <div class="mt-12 flex flex-wrap items-center justify-center gap-3 text-center">
        <a href="<?= ozi_update_esc(linkTo('homepage')) ?>" class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-6 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700">
            <i class="fas fa-arrow-left"></i> Back to the framework tour
        </a>
        <a href="<?= ozi_update_esc($release['links']['repository']) ?>" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-6 py-3 text-sm font-semibold text-slate-700 transition hover:border-slate-300 hover:bg-slate-50">
            <i class="fab fa-github"></i> View on GitHub
        </a>
    </div>
</section>
