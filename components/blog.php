<?php
require_once __DIR__ . '/comp_files/rn_site.php';
require_once __DIR__ . '/comp_files/updates.php';
$release = ozi_release_snapshot();

rn_docs_page_start('blog', 'Community', 'Blog', 'News, release notes and practical guides from the oziScript project. Follow the latest framework improvements and implementation patterns.');
?>

<section class="space-y-4">
    <article class="rounded-2xl border border-slate-200 bg-white p-6">
        <p class="text-xs font-bold uppercase tracking-wider text-indigo-600">Release</p>
        <h2 class="mt-2 text-xl font-bold text-slate-900">oziScript gets a React Native.dev-style docs site</h2>
        <p class="mt-2 text-sm text-slate-500"><?= rn_esc($release['date']) ?> · Commit <?= rn_esc($release['commit']) ?></p>
        <p class="mt-3 text-slate-600">The framework website now uses real oziDependency widgets and a docs-style shell with shared navigation, sidebar, footer and code blocks. It highlights the current release: CI green, <?= rn_esc($release['coverage']) ?> coverage, <?= (int)$release['tests'] ?> tests/<?= (int)$release['assertions'] ?> assertions, one database.sql, and CSRF on.</p>
        <a href="<?= rn_esc(linkTo('updates')) ?>" class="mt-4 inline-flex text-sm font-semibold text-indigo-600 no-underline hover:text-indigo-800">Read updates <i class="fas fa-arrow-right ml-1"></i></a>
    </article>

    <article class="rounded-2xl border border-slate-200 bg-white p-6">
        <p class="text-xs font-bold uppercase tracking-wider text-indigo-600">Guide</p>
        <h2 class="mt-2 text-xl font-bold text-slate-900">Compose UI with widgets, keep logic in cores</h2>
        <p class="mt-3 text-slate-600">oziScript's core pattern keeps screens thin, components visual, and cores responsible for backend behavior. This makes it easy to scale from simple pages to API-driven apps without rewriting the project structure.</p>
        <a href="<?= rn_esc(linkTo('architecture')) ?>" class="mt-4 inline-flex text-sm font-semibold text-indigo-600 no-underline hover:text-indigo-800">Read architecture <i class="fas fa-arrow-right ml-1"></i></a>
    </article>
</section>

<?php rn_docs_page_end(); ?>
