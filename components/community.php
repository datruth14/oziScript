<?php
require_once __DIR__ . '/comp_files/rn_site.php';

rn_docs_page_start('community', 'Community', 'Community', 'oziScript grows through builders sharing widgets, cores, feedback and real-world apps. Join the conversation and help shape the framework.');
?>

<section>
    <h2 class="text-2xl font-bold text-slate-900">Get involved</h2>
    <div class="mt-4 grid gap-4 sm:grid-cols-2">
        <a href="https://github.com/datruth14/oziScript" target="_blank" rel="noopener noreferrer" class="rounded-2xl border border-slate-200 bg-white p-5 no-underline hover:border-indigo-300 hover:shadow-sm">
            <h3 class="font-semibold text-slate-900"><i class="fab fa-github mr-2"></i>GitHub repository</h3>
            <p class="mt-2 text-sm text-slate-600">Report issues, follow releases, and contribute to the oziScript core.</p>
        </a>
        <a href="https://github.com/datruth14/oziDependencies" target="_blank" rel="noopener noreferrer" class="rounded-2xl border border-slate-200 bg-white p-5 no-underline hover:border-indigo-300 hover:shadow-sm">
            <h3 class="font-semibold text-slate-900"><i class="fas fa-puzzle-piece mr-2"></i>oziDependencies</h3>
            <p class="mt-2 text-sm text-slate-600">Discover and share widgets and plugins that extend oziScript apps.</p>
        </a>
    </div>
</section>

<section>
    <h2 class="text-2xl font-bold text-slate-900">How to contribute</h2>
    <p class="mt-3 text-slate-600">Start with the contributing guide, pick an issue, or propose a widget/plugin improvement. Keep changes focused and include tests when behavior changes.</p>
    <a href="<?= rn_esc(linkTo('contributing')) ?>" class="mt-4 inline-flex items-center rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white no-underline hover:bg-indigo-700">Read contributing guide</a>
</section>

<?php rn_docs_page_end(); ?>
