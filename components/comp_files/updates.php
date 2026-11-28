<?php
/**
 * Display data for the oziScript website release panels.
 *
 * This is UI content only: no database access or business logic belongs here.
 * Update this one file to refresh both the homepage summary and /updates page.
 */

if (!function_exists('ozi_update_esc')) {
    function ozi_update_esc(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('ozi_release_snapshot')) {
    function ozi_release_snapshot(): array
    {
        return [
            'date' => '28 Nov 2026',
            'commit' => '1b3ab36',
            'coverage' => '91.06%',
            'tests' => 33,
            'assertions' => 96,
            'links' => [
                'repository' => 'https://github.com/datruth14/oziScript',
                'workflow' => 'https://github.com/datruth14/oziScript/actions/workflows/ci.yml',
                'commit' => 'https://github.com/datruth14/oziScript/commit/1b3ab36',
                'compare' => 'https://github.com/datruth14/oziScript/compare/88d9760...1b3ab36',
                'release_notes' => 'https://github.com/datruth14/oziScript/blob/master/docs/release-checklist.md',
                'device_validation' => 'https://github.com/datruth14/oziScript/blob/master/docs/native-build-validation.md',
            ],
            'changes' => [
                [
                    'icon' => 'fas fa-puzzle-piece',
                    'label' => 'Website',
                    'title' => 'Docs-style site, powered by widgets',
                    'body' => 'The framework site and Vercel docs portal now use a React Native.dev-style shell with real oziDependency widgets in PHP and matching React ports for deployment.',
                    'href' => 'https://github.com/datruth14/ozi_script_website',
                    'link' => 'See the website repository',
                ],
                [
                    'icon' => 'fas fa-layer-group',
                    'label' => 'Architecture',
                    'title' => 'Large-app services are here',
                    'body' => 'PSR-4 Ozi\\ autoloading, a service container and helpers like ozi_service() and ozi_auth() keep big apps organized. Existing ozi_db_*() calls still work unchanged.',
                    'href' => 'https://github.com/datruth14/oziScript#6-services-auth-and-security',
                    'link' => 'Read the service guide',
                ],
                [
                    'icon' => 'fas fa-shield-halved',
                    'label' => 'Security',
                    'title' => 'Protection is built in',
                    'body' => 'Auth and roles, CSRF tokens, per-IP rate limits, structured JSON error envelopes and cache-backed sessions are first-class helpers for /bk/* and /api/*.',
                    'href' => 'https://github.com/datruth14/oziScript#6-services-auth-and-security',
                    'link' => 'See security helpers',
                ],
                [
                    'icon' => 'fas fa-database',
                    'label' => 'Data',
                    'title' => 'One database, safer writes',
                    'body' => 'database.sql remains the only shipped database. MySQL config lives in one file with .env overrides, while transactions and reversible migrations cover post-launch changes.',
                    'href' => 'https://github.com/datruth14/oziScript#7-database-one-file-databasesql',
                    'link' => 'Read the database guide',
                ],
                [
                    'icon' => 'fas fa-flask',
                    'label' => 'Testing',
                    'title' => 'Proof on every push',
                    'body' => '33 PHPUnit tests and 96 assertions run against in-memory SQLite in CI. Coverage is 91.06% with an 80% gate, so regressions fail the build before deployment.',
                    'href' => 'https://github.com/datruth14/oziScript#11-tests-and-ci',
                    'link' => 'View CI workflow',
                ],
                [
                    'icon' => 'fas fa-clipboard-check',
                    'label' => 'Release',
                    'title' => 'A clear path to production',
                    'body' => 'php ozi build check runs the native pre-flight, and the release checklist records the exact commit, CI, security and physical-device sign-off required before tagging.',
                    'href' => 'https://github.com/datruth14/oziScript/blob/master/docs/release-checklist.md',
                    'link' => 'Open release checklist',
                ],
            ],
        ];
    }
}
