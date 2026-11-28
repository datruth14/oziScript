<?php
require_once __DIR__ . '/comp_files/rn_site.php';

rn_docs_page_start('components', 'Reference', 'Widget demo', 'Widgets are plain PHP functions that render UI. This page shows installed oziDependency widgets and the Base UI Kit inside the new docs-style site shell.');
?>

<section>
    <h2 class="text-2xl font-bold text-slate-900">Installed dependency widgets</h2>
    <p class="mt-3 text-slate-600">The homepage and catalog use real widgets from <code>system_files/widgets/</code>.</p>
    <div class="mt-4">
        <?php cardItemStyle($bgcolor = '#ffffff', $color = '#0f172a'); ?>
        <div class="row g-3">
            <?php
            cardItem('https://images.unsplash.com/photo-1461749280684-dccba630e2f6?auto=format&fit=crop&w=800&q=80', 'heroSection1()', 'Dependency hero used on the homepage for a usable CTA.', '0');
            cardItem('https://images.unsplash.com/photo-1522542550221-31fd19575a2d?auto=format&fit=crop&w=800&q=80', 'navBarStyle2()+navBar2()', 'Dependency navbar used on the homepage with pretty URLs.', '0');
            cardItem('https://images.unsplash.com/photo-1515879218367-8466d910aaa4?auto=format&fit=crop&w=800&q=80', 'cardItemStyle()+cardItem()', 'Bootstrap card grid used for feature catalogs.', '0');
            cardItem('https://images.unsplash.com/photo-1518770660439-4636190af475?auto=format&fit=crop&w=800&q=80', 'fab()', 'Floating action button used for quick Get Started access.', '0');
            ?>
        </div>
    </div>
</section>

<section>
    <h2 class="text-2xl font-bold text-slate-900">Base UI Kit</h2>
    <p class="mt-3 text-slate-600">The framework also includes <code>ozi_hero_modern()</code>, <code>ozi_nav_simple()</code>, <code>ozi_footer_clean()</code>, and sidebar shell helpers. The site shell now uses custom docs helpers for a React Native.dev-style layout.</p>
    <div class="mt-4">
        <?php rn_code_block("<?php\nozi_hero_modern(\n  title: 'Build with oziScript',\n  desc: 'Widgets make UI composable.'\n);\n", 'PHP'); ?>
    </div>
</section>

<?php rn_docs_page_end(); ?>
