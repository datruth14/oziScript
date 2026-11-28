<?php
require_once __DIR__ . '/comp_files/rn_site.php';

rn_docs_page_start('contributing', 'Community', 'Contributing', 'Contribute to oziScript by improving the framework, docs, widgets, tests and developer experience. Keep changes small, clear and tested.');
?>

<section>
    <h2 class="text-2xl font-bold text-slate-900">Development workflow</h2>
    <div class="mt-4">
        <?php rn_code_block("git clone https://github.com/datruth14/oziScript.git\ncd oziScript\nphp ozi serve\n\n# run tests\nexport PATH=/tmp/opencode/php/bin:\$PATH\nphp tests/run.php\nbash tests/smoke.sh 3041", 'Shell'); ?>
    </div>
</section>

<section>
    <h2 class="text-2xl font-bold text-slate-900">Contribution guidelines</h2>
    <ul class="mt-4 space-y-3 text-slate-600">
        <li class="flex gap-3"><i class="fas fa-check-circle text-indigo-600 mt-1"></i><span>Keep UI in <code>components/</code>, backend logic in <code>cores/</code>, and framework internals in <code>system_files/</code>.</span></li>
        <li class="flex gap-3"><i class="fas fa-check-circle text-indigo-600 mt-1"></i><span>Preserve existing behavior and add tests for changed behavior.</span></li>
        <li class="flex gap-3"><i class="fas fa-check-circle text-indigo-600 mt-1"></i><span>Run <code>php -l</code> on changed PHP files, including extensionless screens.</span></li>
        <li class="flex gap-3"><i class="fas fa-check-circle text-indigo-600 mt-1"></i><span>Do not commit generated secrets, vendor artifacts, or unrelated local changes.</span></li>
    </ul>
</section>

<section>
    <h2 class="text-2xl font-bold text-slate-900">Useful commands</h2>
    <div class="mt-4">
        <?php rn_code_block("php ozi screen mypage create\nphp ozi api status create\nphp ozi create_bk_request saveOrder\nphp ozi widget list\nphp ozi audit", 'CLI'); ?>
    </div>
</section>

<?php rn_docs_page_end(); ?>
