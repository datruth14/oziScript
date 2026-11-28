<?php
require_once __DIR__ . '/comp_files/rn_site.php';

rn_docs_page_start('components', 'Reference', 'Components & widgets', 'oziScript UI is built from PHP widget functions. This catalog highlights the Base UI Kit and the installed oziDependency widgets used by this site.');
?>

<section>
    <h2 class="text-2xl font-bold text-slate-900">Installed oziDependency widgets</h2>
    <p class="mt-3 text-slate-600">These widgets are installed in <code>system_files/widgets/</code> and registered in <code>system_config.php</code>.</p>
    <div class="mt-4 overflow-hidden rounded-2xl border border-slate-200 bg-white">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-left text-slate-600">
                <tr><th class="px-4 py-3">File</th><th class="px-4 py-3">Functions</th><th class="px-4 py-3">Used for</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-200 text-slate-700">
                <tr><td class="px-4 py-3"><code>hero_section.php</code></td><td class="px-4 py-3"><code>heroSection1()..heroSection50()</code></td><td class="px-4 py-3">Hero sections; homepage uses <code>heroSection1()</code>.</td></tr>
                <tr><td class="px-4 py-3"><code>navbar.php</code></td><td class="px-4 py-3"><code>navBarStyle2()</code>, <code>navBar2()</code></td><td class="px-4 py-3">Dependency navbar; homepage uses navBar2 with pretty URLs.</td></tr>
                <tr><td class="px-4 py-3"><code>cardItems.php</code></td><td class="px-4 py-3"><code>cardItemStyle()</code>, <code>cardItem()</code></td><td class="px-4 py-3">Feature cards; homepage uses a card grid.</td></tr>
                <tr><td class="px-4 py-3"><code>fab.php</code></td><td class="px-4 py-3"><code>fab()</code></td><td class="px-4 py-3">Floating action button; homepage uses a Get Started FAB.</td></tr>
            </tbody>
        </table>
    </div>
</section>

<section>
    <h2 class="text-2xl font-bold text-slate-900">Live cardItem demo</h2>
    <p class="mt-3 text-slate-600">The <code>cardItemStyle()</code> and <code>cardItem()</code> widgets render Bootstrap cards. Below is a live example using installed widget functions.</p>
    <div class="mt-4">
        <?php cardItemStyle($bgcolor = '#ffffff', $color = '#0f172a'); ?>
        <div class="row g-3">
            <?php
            cardItem('https://images.unsplash.com/photo-1555066931-4365d14bab8c?auto=format&fit=crop&w=800&q=80', 'Widget card', 'cardItem() renders a Bootstrap card column with image, title and description.', '0');
            cardItem('https://images.unsplash.com/photo-1517694712202-14dd9538aa97?auto=format&fit=crop&w=800&q=80', 'Composable UI', 'Use widgets in components to keep UI reusable and consistent.', '0');
            ?>
        </div>
    </div>
    <div class="mt-4">
        <?php rn_code_block("<?php\ncardItemStyle('#ffffff', '#0f172a');\necho '<div class=\"row g-3\">';\ncardItem($imgUrl, 'Title', 'Description', '0');\necho '</div>'; ", 'PHP'); ?>
    </div>
</section>

<section>
    <h2 class="text-2xl font-bold text-slate-900">Hero and navbar widgets</h2>
    <p class="mt-3 text-slate-600">The homepage uses <code>heroSection1()</code> for a dependency hero with usable CTA links, and <code>navBarStyle2()+navBar2()</code> for the dependency navbar. <code>heroSection49()</code> is also installed; its demo buttons are static in the upstream widget.</p>
    <div class="mt-4">
        <?php rn_code_block("<?php\nnavBarStyle2('#20232a', '#ffffff', '#111827');\nnavBar2('oziScript', [\n  'Docs' => linkTo('docs'),\n  'Components' => linkTo('components'),\n  'GitHub' => 'https://github.com/datruth14/oziScript'\n]);\n\nheroSection1(\n  'oziScript',\n  'Learn once, build anywhere.',\n  'fas fa-rocket',\n  'Get started',\n  linkTo('docs')\n);\n", 'PHP'); ?>
    </div>
</section>

<section>
    <h2 class="text-2xl font-bold text-slate-900">Floating action button</h2>
    <p class="mt-3 text-slate-600">The <code>fab()</code> widget creates a fixed floating action button. The homepage uses it as a Get Started shortcut.</p>
    <div class="mt-4">
        <?php rn_code_block("<?php\nfab('right', '#4f46e5', 'white', 'rocket', linkTo('docs'), '');\n", 'PHP'); ?>
    </div>
</section>

<section>
    <h2 class="text-2xl font-bold text-slate-900">Base UI Kit</h2>
    <p class="mt-3 text-slate-600">oziScript also ships Base UI Kit widgets in <code>system_files/libraries/base_ui_kit.php</code>, including <code>ozi_hero_modern()</code>, <code>ozi_nav_simple()</code>, <code>ozi_footer_clean()</code>, and the app shell sidebar helpers.</p>
</section>

<?php rn_docs_page_end(); ?>
