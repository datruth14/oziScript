<?php
/**
 * ============================================================================
 *  DASHBOARD  -  components/dashboard.php   (route: /dashboard)
 * ============================================================================
 *  Just page content - the sidebar shell around it is the app-wide layout.
 *
 *  WHERE THE SIDEBAR COMES FROM
 *  ----------------------------
 *    ui_config.php wraps every screen in ozi_sidebar_start() / ozi_sidebar_end()
 *    when the "sidebar" key in system_files/config/app.php has enabled: true.
 *    Brand + nav links live in that config, so one place drives all menus.
 *
 *  So a screen never prints navigation - it prints content like this:
 *    sections, widgets, cards ... anything you need.
 * ============================================================================
 */
?>

<div class="ozi-fade-up">
    <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">
        <i class="fas fa-gauge-high text-indigo-600 mr-2"></i>Dashboard
    </h1>
    <p class="mt-2 text-slate-500">
        The app-wide shell: a dark sidebar on the left, your content here. My own
        nav comes from <code>system_files/config/app.php</code> - and so does the
        sidebar on every other screen.
    </p>

    <!-- Stat cards (plain markup - no widget required) -->
    <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center gap-3">
                <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-indigo-100 text-indigo-600"><i class="fas fa-bolt"></i></div>
                <div>
                    <p class="text-sm text-slate-500">Screens</p>
                    <p class="text-2xl font-extrabold text-slate-900">4</p>
                </div>
            </div>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center gap-3">
                <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-100 text-emerald-600"><i class="fas fa-cubes"></i></div>
                <div>
                    <p class="text-sm text-slate-500">Widgets</p>
                    <p class="text-2xl font-extrabold text-slate-900">3</p>
                </div>
            </div>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center gap-3">
                <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-sky-100 text-sky-600"><i class="fas fa-mobile-alt"></i></div>
                <div>
                    <p class="text-sm text-slate-500">Platform</p>
                    <p class="text-2xl font-extrabold text-slate-900" id="dash-platform">...</p>
                </div>
            </div>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center gap-3">
                <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-amber-100 text-amber-600"><i class="fas fa-layer-group"></i></div>
                <div>
                    <p class="text-sm text-slate-500">Version</p>
                    <p class="text-2xl font-extrabold text-slate-900"><?= htmlspecialchars(ozi_app_config('version')) ?></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Anatomy snippet -->
    <div class="mt-8 rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <h2 class="text-lg font-bold text-slate-900"><i class="fas fa-code text-indigo-600 mr-2"></i>Where the shell is configured</h2>
        <pre class="mt-4 rounded-xl bg-slate-900 p-4 text-xs leading-relaxed text-slate-100 overflow-x-auto"><code>// system_files/config/app.php  ->  a single source of navigation
'sidebar' =&gt; [
    'enabled' =&gt; true,
    'brand'   =&gt; 'My App',
    'links'   =&gt; [
        "Dashboard" =&gt; linkTo("dashboard"),
        "Home"      =&gt; linkTo("homepage"),
    ],
],</code></pre>
        <p class="mt-4 text-sm text-slate-500">
            Set <code>enabled</code> to <code>false</code> and screens render bare again.
            Screen files (<code>screens/dashboard</code>) never deal with the shell - they just
            load a view function, which loads a component like this one.
        </p>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    if (window.OziDevice) {
        OziDevice.getInfo().then(function (info) {
            var el = document.getElementById('dash-platform');
            if (el) el.textContent = info.platform;
        });
    }
});
</script>