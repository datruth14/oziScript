<?php
if (php_sapi_name() === 'cli')
    return;

// Backend request short-circuit: /bk/<request>/<key>/<value> (or
// ?bk_request=<request>) runs a core from /cores and returns JSON only.
$bkTarget = function_exists('ozi_bk_request_target') ? ozi_bk_request_target() : ['name' => '', 'params' => []];
if ($bkTarget['name'] !== '') {
    $_GET = array_merge($_GET, $bkTarget['params']);
    ozi_bk_dispatch($bkTarget['name'], $bkTarget['params']);
    exit;
}

// Raw JSON API short-circuit: requests to the API namespace render no HTML shell.
$apiNs   = ozi_app_config('api_namespace', 'api');
$reqUri  = $_SERVER['REQUEST_URI'] ?? '/';
$baseDir = dirname($_SERVER['SCRIPT_NAME'] ?? '/');
$path    = ($baseDir !== '/' && strpos($reqUri, $baseDir) === 0)
    ? substr($reqUri, strlen($baseDir))
    : $reqUri;
$path = trim(explode('?', $path)[0], '/');
$segments = explode('/', $path);
$firstSeg  = $segments[0] ?? '';
$isApiRoute = ($firstSeg === $apiNs) || isset($_GET['s']) && sanitize_screen_name((string)$_GET['s']) === $apiNs;

if ($isApiRoute) {
    if ($firstSeg === $apiNs) {
        $rest = array_slice($segments, 1);
        $parsed = [];
        for ($i = 0; $i < count($rest); $i += 2) {
            if (!isset($rest[$i])) continue;
            if (isset($rest[$i + 1])) {
                $parsed[$rest[$i]] = $rest[$i + 1];
            } elseif ($i === 0) {
                $parsed['endpoint'] = $rest[$i];
            }
        }
        $_GET = array_merge($_GET, $parsed);
    }
    ApiDispatch();
    exit;
}
?>
<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="theme-color" content="#4f46e5">
    <meta name="description" content="oziScript is a large-app ready PHP framework for PWAs and hybrid apps: widgets, PSR-4 services, built-in security, tests and CI.">
    <meta name="keyword" content="oziScript, PHP framework, PWA, hybrid apps, widgets, PSR-4, CSRF, SQLite, MySQL">
    <meta name="viewport" content="width=device-width, initial-scale=1, minimum-scale=1">

    <!--Calling IOS Media Dependency -->
    <?php iosMedia() ?>

    <!-- Main App Manifest Config -->
    <link rel="manifest" href="/manifest.json">

    <!-- Device Bridge bootstrap: exposes app config to Javascript -->
    <?php DeviceBridge(); ?>

    <!--Calling CSS Dependency -->
    <!--Calling CSS Dependency -->
    <!--Calling CSS Dependency -->
    <!--Calling CSS Dependency -->
    <!--Calling CSS Dependency -->
    <?php CssDependency(); ?>
</head>

<body>
    <!-- App Entry Point -->
    <!-- App Entry Point -->
    <!-- App Entry Point -->

    <div id="content">
        <?php
        // App shell: when enabled in app config, every screen renders inside a
        // sidebar layout (Base UI Kit). Screens stay plain markup either way.
        $shell = ozi_app_config('sidebar', []);
        if (!empty($shell['enabled'])) {
            ozi_sidebar_start($shell['brand'] ?? 'oziScript', $shell['links'] ?? []);
        }
        ScreenRouter();
        if (!empty($shell['enabled'])) {
            ozi_sidebar_end();
        }
        ?>
    </div>





    <!-- Calling Javascript Dependency -->
    <!-- Calling Javascript Dependency -->
    <!-- Calling Javascript Dependency -->
    <!-- Calling Javascript Dependency -->
    <!-- Calling Javascript Dependency -->
    <?php JavascriptDependency(); ?>

    <!-- Device Bridge runtime: defines the OziDevice global -->
    <?php DeviceBridgeScript(); ?>
</body>

</html>