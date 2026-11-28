<?php
require_once __DIR__ . '/comp_files/rn_site.php';

rn_docs_page_start('apis', 'Reference', 'APIs & backend requests', 'oziScript exposes backend logic through named cores, /bk/* requests, and JSON /api/* endpoints. The same core logic can power web UI and native clients.');
?>

<section>
    <h2 class="text-2xl font-bold text-slate-900">Named backend requests</h2>
    <p class="mt-3 text-slate-600">Create a core with the CLI, then call it from PHP or through the <code>/bk/&lt;name&gt;</code> URL namespace.</p>
    <div class="mt-4">
        <?php rn_code_block("php ozi create_bk_request saveOrder\n\n// cores/saveOrder.php\nreturn ['saved' => true, 'id' => \$id ?? null];\n\n// PHP\n\$data = call_bk_request('saveOrder', ['id' => 12]);\n\n// HTTP\n/bk/saveOrder/id/12", 'PHP / HTTP'); ?>
    </div>
</section>

<section>
    <h2 class="text-2xl font-bold text-slate-900">JSON API endpoints</h2>
    <p class="mt-3 text-slate-600">API cores live in <code>cores/api/</code> and are served at <code>/api/&lt;name&gt;</code>. They return raw JSON without the HTML shell.</p>
    <div class="mt-4">
        <?php rn_code_block("php ozi api ping create\n\n// cores/api/ping.php\napi_require_method('GET', 'POST');\napi_response(['status' => 'ok', 'name' => ozi_app_config('name')]);", 'PHP'); ?>
    </div>
</section>

<section>
    <h2 class="text-2xl font-bold text-slate-900">Security and reliability</h2>
    <div class="mt-4 grid gap-4 sm:grid-cols-2">
        <div class="rounded-2xl border border-slate-200 bg-white p-5"><h3 class="font-semibold text-slate-900">CSRF protection</h3><p class="mt-2 text-sm text-slate-600">CSRF is enabled by default for <code>/bk/*</code> and <code>/api/*</code> POST requests.</p></div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5"><h3 class="font-semibold text-slate-900">Rate limiting</h3><p class="mt-2 text-sm text-slate-600">Per-IP rate limits protect endpoints. Configure limits in <code>system_files/config/app.php</code>.</p></div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5"><h3 class="font-semibold text-slate-900">Auth and roles</h3><p class="mt-2 text-sm text-slate-600">Use <code>ozi_auth()</code> for login, roles and permission checks in service-oriented apps.</p></div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5"><h3 class="font-semibold text-slate-900">Structured responses</h3><p class="mt-2 text-sm text-slate-600">API helpers provide JSON envelopes and request IDs for operational debugging.</p></div>
    </div>
</section>

<?php rn_docs_page_end(); ?>
