<?php

/**
 * Single source of truth for installable widgets/plugins.
 *
 * system_files/plugins/ and system_files/widgets/ are populated from this
 * repository. The CLI never hardcodes individual plugin URLs.
 */
function ozi_deps_source(): array
{
    return [
        'git'     => 'https://github.com/datruth14/oziDependencies.git',
        'api'     => 'https://api.github.com/repos/datruth14/oziDependencies',
        'raw'     => 'https://raw.githubusercontent.com/datruth14/oziDependencies',
        'branch'  => 'main',
        'plugins' => 'dependencies/plugins',
        'widgets' => 'dependencies/widgets',
    ];
}

/**
 * Small HTTP helper so the CLI works with or without the curl extension.
 *
 * @return array{body: string|false, status: int, error: string}
 */
function ozi_http_get(string $url, array $headers = []): array
{
    $headers = array_merge(['User-Agent' => 'oziScript-CLI'], $headers);

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_HTTPHEADER, array_map(
            static fn($key, $value) => "$key: $value",
            array_keys($headers),
            array_values($headers)
        ));
        $body   = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error  = curl_error($ch);
        curl_close($ch);

        return ['body' => $body, 'status' => $status, 'error' => $error];
    }

    $context = stream_context_create([
        'http' => [
            'method'        => 'GET',
            'timeout'       => 30,
            'ignore_errors' => true,
            'header'        => implode("\r\n", array_map(
                static fn($key, $value) => "$key: $value",
                array_keys($headers),
                array_values($headers)
            )),
        ],
    ]);

    $body   = @file_get_contents($url, false, $context);
    $status = 0;
    if (isset($http_response_header) && is_array($http_response_header)) {
        foreach ($http_response_header as $line) {
            if (preg_match('/^HTTP\/\S+\s+(\d{3})/', $line, $m) === 1) {
                $status = (int) $m[1];
            }
        }
    }

    return ['body' => $body, 'status' => $status, 'error' => $body === false ? 'Request failed' : ''];
}

/**
 * Fetch and decode JSON from the dependencies repository API.
 */
function ozi_fetch_json(string $url): ?array
{
    $response = ozi_http_get($url);
    if ($response['status'] < 200 || $response['status'] >= 300 || !is_string($response['body'])) {
        return null;
    }

    $data = json_decode($response['body'], true);

    return is_array($data) ? $data : null;
}

/**
 * Remove a directory and everything inside it.
 */
function ozi_delete_directory(string $dir): bool
{
    if (!is_dir($dir)) {
        return false;
    }

    $files = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );

    foreach ($files as $file) {
        $path = $file->getRealPath();
        if ($path === false) {
            continue;
        }
        $file->isFile() ? unlink($path) : rmdir($path);
    }

    return rmdir($dir);
}

/**
 * Copy a directory tree (used after cloning a plugin from oziDependencies).
 */
function ozi_copy_directory(string $source, string $destination): bool
{
    if (!is_dir($source)) {
        return false;
    }
    if (!is_dir($destination) && !mkdir($destination, 0755, true) && !is_dir($destination)) {
        return false;
    }

    $source = rtrim($source, DIRECTORY_SEPARATOR);
    $items  = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($source, RecursiveDirectoryIterator::SKIP_DOTS),
        RecursiveIteratorIterator::SELF_FIRST
    );

    foreach ($items as $item) {
        $relative = substr($item->getPathname(), strlen($source) + 1);
        $target   = $destination . DIRECTORY_SEPARATOR . $relative;

        if ($item->isDir()) {
            if (!is_dir($target) && !mkdir($target, 0755, true) && !is_dir($target)) {
                return false;
            }
        } elseif (!copy($item->getPathname(), $target)) {
            return false;
        }
    }

    return true;
}

/**
 * Clone just one plugin folder from the oziDependencies git repository.
 */
function ozi_clone_plugin(string $pluginName, string $localFolder): bool
{
    if (!function_exists('exec')) {
        return false;
    }

    $source = ozi_deps_source();
    $tmp    = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR)
        . DIRECTORY_SEPARATOR . 'ozi_plugin_' . bin2hex(random_bytes(8));
    $output = [];
    $code   = 0;

    $clone = 'git clone --depth 1 --branch ' . escapeshellarg($source['branch'])
        . ' --filter=blob:none --sparse ' . escapeshellarg($source['git'])
        . ' ' . escapeshellarg($tmp) . ' 2>&1';
    exec($clone, $output, $code);

    if ($code !== 0 || !is_dir($tmp)) {
        echo "  git clone failed: " . implode("\n", $output) . "\n";
        ozi_delete_directory($tmp);
        return false;
    }

    $output = [];
    $code   = 0;
    exec('git -C ' . escapeshellarg($tmp) . ' sparse-checkout set --no-cone '
        . escapeshellarg($source['plugins'] . '/' . $pluginName) . ' 2>&1', $output, $code);

    $pluginSource = $tmp . DIRECTORY_SEPARATOR . $source['plugins'] . DIRECTORY_SEPARATOR . $pluginName;
    $ok           = $code === 0 && is_dir($pluginSource) && ozi_copy_directory($pluginSource, $localFolder);

    if (!$ok) {
        echo "  Could not check out plugin '$pluginName': " . implode("\n", $output) . "\n";
    }

    ozi_delete_directory($tmp);

    return $ok;
}

//functions to handle widget installation and uninstallation
function installWidget($widgetName, $folder, $configFile)
{
    $githubUser = "datruth14";
    $repository = "oziDependencies";
    $branch = "main";
    $filePathOnGitHub = "dependencies/widgets/" . $widgetName . ".php";
    $url = "https://raw.githubusercontent.com/$githubUser/$repository/$branch/$filePathOnGitHub";

    // Validate widget name
    if (preg_match('/[^a-zA-Z0-9_\-]/', $widgetName)) {
        echo "Invalid widget name: $widgetName\n";
        return;
    }

    // Create folder if it doesn't exist
    if (!is_dir($folder)) {
        mkdir($folder, 0777, true);
        echo "Created folder: $folder\n";
    }

    // Download the widget
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    $fileContent = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode !== 200 || $fileContent === false) {
        echo "Failed to download the widget. HTTP Code: $httpCode\n";
        return;
    }

    // Save widget to file
    $fileName = $widgetName . ".php";
    $filePath = $folder . DIRECTORY_SEPARATOR . $fileName;
    if (file_put_contents($filePath, $fileContent) === false) {
        echo "Failed to save the widget to $filePath.\n";
        return;
    }
    echo "Widget $widgetName installed successfully.\n";

    // Record the file hash so future audits can detect tampering/drift.
    ozi_deps_record('widgets', $widgetName, hash_file('sha256', $filePath));

    // Update system_config.php
    updateConfigFile($configFile, $widgetName, $folder, 'add');
}

function removeWidget($widgetName, $folder, $configFile)
{
    $fileName = $widgetName . ".php";
    $filePath = $folder . DIRECTORY_SEPARATOR . $fileName;

    // Remove the widget file
    if (file_exists($filePath)) {
        unlink($filePath);
        ozi_deps_remove('widgets', $widgetName);
        echo "Widget $widgetName removed successfully.\n";
    } else {
        echo "Widget $widgetName does not exist in the folder.\n";
    }

    // Update system_config.php
    updateConfigFile($configFile, $widgetName, $folder, 'remove');
}

function updateConfigFile($configFile, $widgetName, $folder, $action)
{
    if (!file_exists($configFile)) {
        echo "Config file not found: $configFile.\n";
        return;
    }

    $configContent = file_get_contents($configFile);
    $fileName = $widgetName . ".php";
    $entry = "        require \"$folder/$fileName\",\n";

    if ($action === 'add') {
        if (strpos($configContent, $entry) !== false) {
            echo "Widget $widgetName is already included in the config file.\n";
            return;
        }

        // Locate the widgets array and add the entry
        $pattern = '/(\'widgets\'\s*=>\s*\[\s*\/\*\s*=======\s*GETTING\s*WIDGETS\s*FILES\s*\.\.\.\.\s*============\s*\*\/\s*)/i';
        if (preg_match($pattern, $configContent, $matches, PREG_OFFSET_CAPTURE)) {
            $insertPosition = $matches[0][1] + strlen($matches[0][0]);
            $widgetComment = "// Getting $widgetName widget\n";

            $newContent = substr($configContent, 0, $insertPosition)
                . $widgetComment
                . $entry
                . substr($configContent, $insertPosition);

            if (file_put_contents($configFile, $newContent) !== false) {
                echo "Widget $widgetName added to $configFile.\n";
            } else {
                echo "Failed to update $configFile.\n";
            }
        } else {
            echo "The widgets array was not found in $configFile.\n";
        }
    } elseif ($action === 'remove') {
        if (strpos($configContent, $entry) === false) {
            echo "Widget $widgetName is not in the config file.\n";
            return;
        }

        // Remove the entry from the config file
        $configContent = str_replace("// Getting $widgetName widget\n" . $entry, '', $configContent);

        if (file_put_contents($configFile, $configContent) !== false) {
            echo "Widget $widgetName removed from $configFile.\n";
        } else {
            echo "Failed to update $configFile.\n";
        }
    }
}

function listWidgets()
{
    $githubUser = "datruth14";
    $repository = "oziDependencies";
    $branch = "main";
    $apiUrl = "https://api.github.com/repos/$githubUser/$repository/contents/dependencies/widgets?ref=$branch";

    echo "Fetching available widgets from GitHub...\n";

    $ch = curl_init($apiUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'User-Agent: oziScript-CLI'
    ]);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode !== 200) {
        echo "Failed to fetch widgets. (HTTP $httpCode)\n";
        return;
    }

    $files = json_decode($response, true);
    if (!is_array($files)) {
        echo "Error parsing GitHub response.\n";
        return;
    }

    echo "\n📦 Available Ozi Widgets:\n";
    echo "--------------------------\n";
    foreach ($files as $file) {
        if ($file['type'] === 'file' && str_ends_with($file['name'], '.php')) {
            $name = str_replace('.php', '', $file['name']);
            echo " - $name\n";
        }
    }
    echo "--------------------------\n";
    echo "Use 'php ozi widget <name> install' to add one.\n";
}

function fetchWidgetFunctions($widgetName)
{
    $githubUser = "datruth14";
    $repository = "oziDependencies";
    $branch = "main";
    $url = "https://raw.githubusercontent.com/$githubUser/$repository/$branch/dependencies/widgets/$widgetName.php";

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    $content = curl_exec($ch);
    curl_close($ch);

    if (!$content) return [];

    // Match all functions that start with the widget name pattern or common conventions
    preg_match_all('/function\s+([a-zA-Z0-9_]+)\s*\(/', $content, $matches);
    return $matches[1] ?? [];
}

function searchWidgets($query)
{
    $githubUser = "datruth14";
    $repository = "oziDependencies";
    $branch = "main";
    $apiUrl = "https://api.github.com/repos/$githubUser/$repository/contents/dependencies/widgets?ref=$branch";

    if (empty($query)) {
        listWidgets();
        return;
    }

    $ch = curl_init($apiUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'User-Agent: oziScript-CLI'
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode !== 200) {
        echo "Failed to contact GitHub.\n";
        return;
    }

    $files = json_decode($response, true);
    $matches = [];
    foreach ($files as $file) {
        if (str_contains(strtolower($file['name']), strtolower($query))) {
            $matches[] = str_replace('.php', '', $file['name']);
        }
    }

    if (count($matches) > 0) {
        echo "\n🔍 Search results for '$query':\n";
        foreach ($matches as $match) {
            echo " 📦 Widget: $match\n";
            $functions = fetchWidgetFunctions($match);
            if (!empty($functions)) {
                echo "    Available Functions:\n";
                foreach ($functions as $fn) {
                    echo "    - $fn()\n";
                }
            }
            echo "\n";
        }
        echo "Use 'php ozi widget <name> install' to add a widget.\n";
    } else {
        echo "\n❌ No widgets found matching '$query'.\n";
    }
}
//functions to handle widget installation and uninstallation
//functions to handle widget installation and uninstallation
//functions to handle widget installation and uninstallation










//functions to handle plugin installation and uninstallation
//functions to handle plugin installation and uninstallation
//functions to handle plugin installation and uninstallation
function installPluginFolder($pluginName, $folder, $configFile)
{
    $pluginName = trim((string) $pluginName);
    if (!preg_match('/^[a-zA-Z0-9_\-]+$/', $pluginName)) {
        echo "Invalid plugin name: $pluginName\n";
        return;
    }

    $source       = ozi_deps_source();
    $pluginFolder = $folder . DIRECTORY_SEPARATOR . $pluginName;
    $apiUrl       = $source['api'] . '/contents/' . $source['plugins'] . '/'
        . $pluginName . '?ref=' . rawurlencode($source['branch']);

    if (is_dir($pluginFolder)) {
        echo "Plugin $pluginName is already installed at $pluginFolder\n";
        return;
    }

    echo "Fetching plugin '$pluginName' from {$source['git']}\n";
    echo "  Source path: {$source['plugins']}/$pluginName\n";

    if (!is_dir($folder)) {
        mkdir($folder, 0755, true);
    }

    // Preferred: one sparse git clone from the dependency repository.
    $downloaded = ozi_clone_plugin($pluginName, $pluginFolder);

    // Fallback for environments without git: walk the GitHub contents API.
    if (!$downloaded) {
        echo "  Falling back to the GitHub contents API (slower).\n";
        ozi_delete_directory($pluginFolder);
        $downloaded = downloadFolderRecursively($apiUrl, $pluginFolder);
    }

    if (!$downloaded) {
        echo "Plugin '$pluginName' could not be downloaded. Nothing was registered.\n";
        ozi_delete_directory($pluginFolder);
        return;
    }

    // A plugin must expose index.php; that is what system_config.php requires.
    if (!is_file($pluginFolder . DIRECTORY_SEPARATOR . 'index.php')) {
        echo "Plugin '$pluginName' has no index.php. Rolling back.\n";
        ozi_delete_directory($pluginFolder);
        return;
    }

    // Record a stable fingerprint so audits can verify integrity later.
    ozi_deps_record('plugins', $pluginName, ozi_hash_dir($pluginFolder));

    // Update system_config.php
    updatePluginConfigFile($configFile, $pluginName, $folder, 'add');

    echo "Plugin $pluginName installed successfully from {$source['git']}\n";
}

function removePluginFolder($pluginName, $folder, $configFile)
{
    $pluginFolder = $folder . DIRECTORY_SEPARATOR . $pluginName;

    // Remove the plugin folder
    if (is_dir($pluginFolder)) {
        ozi_delete_directory($pluginFolder);
        ozi_deps_remove('plugins', $pluginName);
        echo "Plugin $pluginName removed successfully.\n";
    } else {
        echo "Plugin $pluginName does not exist in the folder.\n";
    }

    // Update system_config.php
    updatePluginConfigFile($configFile, $pluginName, $folder, 'remove');
}

function downloadFolderRecursively($apiUrl, $localFolder)
{
    // Fetch directory contents from the oziDependencies GitHub API.
    $files = ozi_fetch_json($apiUrl);
    if ($files === null) {
        echo "Failed to fetch directory from oziDependencies: $apiUrl\n";
        return false;
    }

    if (!is_dir($localFolder)) {
        mkdir($localFolder, 0755, true);
    }

    foreach ($files as $file) {
        $name = basename((string) ($file['name'] ?? ''));
        if ($name === '' || $name === '.' || $name === '..') {
            continue;
        }

        if (($file['type'] ?? '') === 'file') {
            $fileUrl  = (string) ($file['download_url'] ?? '');
            $filePath = $localFolder . DIRECTORY_SEPARATOR . $name;

            $response = $fileUrl !== '' ? ozi_http_get($fileUrl) : ['body' => false, 'status' => 0, 'error' => 'No download URL'];
            if ($response['status'] < 200 || $response['status'] >= 300 || !is_string($response['body'])) {
                echo "Failed to download file: $fileUrl\n";
                return false;
            }

            file_put_contents($filePath, $response['body']);
            echo "  Saved $name\n";
        } elseif (($file['type'] ?? '') === 'dir') {
            $subfolderUrl   = (string) ($file['url'] ?? '');
            $subfolderLocal = $localFolder . DIRECTORY_SEPARATOR . $name;

            if ($subfolderUrl === '' || !downloadFolderRecursively($subfolderUrl, $subfolderLocal)) {
                return false;
            }
        }
    }

    return true;
}

function updatePluginConfigFile($configFile, $pluginName, $folder, $action)
{
    $entry   = "        require \"$folder/$pluginName/index.php\",\n";
    $comment = "        // Getting $pluginName plugin\n";

    if (!file_exists($configFile)) {
        echo "Config file not found: $configFile.\n";
        return;
    }

    $content = file_get_contents($configFile);
    if (!is_string($content)) {
        echo "Could not read $configFile.\n";
        return;
    }

    if ($action === 'add') {
        if (strpos($content, $entry) !== false) {
            echo "Plugin $pluginName is already included in $configFile.\n";
            return;
        }

        // Standard location: the plugins array shipped with the framework.
        $pattern = '/\'plugins\'\s*=>\s*\[\s*\/\*\s*=======\s*GETTING\s*PLUGIN\s*FILES\s*\.\.\.\.\s*============\s*\*\/\s*?/i';
        if (preg_match($pattern, $content, $matches, PREG_OFFSET_CAPTURE) === 1) {
            $position = $matches[0][1] + strlen($matches[0][0]);
            $content  = substr($content, 0, $position) . "\n" . $comment . $entry . substr($content, $position);
        } else {
            // Older apps may not have a plugins array yet.
            $marker = '/*=======  GETTING PLUGIN FILES ....  ============*/';
            $block  = "    'plugins' => [\n        $marker\n    ],\n";

            if (strpos($content, "'plugins' => [") === false) {
                $content = str_replace("    'widgets' => [", $block . "    'widgets' => [", $content);
            }

            $content = str_replace($marker . "\n", $marker . "\n" . $comment . $entry, $content);
        }

        if (file_put_contents($configFile, $content) !== false) {
            echo "Plugin $pluginName added to $configFile.\n";
        } else {
            echo "Failed to update $configFile.\n";
        }
        return;
    }

    if ($action === 'remove') {
        if (strpos($content, $entry) === false) {
            echo "Plugin $pluginName is not in the config file.\n";
            return;
        }

        $content = str_replace("\n" . $comment . $entry, '', $content);
        if (file_put_contents($configFile, $content) !== false) {
            echo "Plugin $pluginName removed from $configFile.\n";
        } else {
            echo "Failed to update $configFile.\n";
        }
    }
}
function listPlugins()
{
    $source = ozi_deps_source();
    $apiUrl = $source['api'] . '/contents/' . $source['plugins'] . '?ref=' . rawurlencode($source['branch']);

    echo "Fetching available plugins from {$source['git']} ...\n";

    $files = ozi_fetch_json($apiUrl);
    if ($files === null) {
        echo "Failed to fetch plugins from $apiUrl\n";
        return;
    }

    echo "\n🔌 Available Ozi Plugins:\n";
    echo "--------------------------\n";
    $found = false;
    foreach ($files as $file) {
        if (($file['type'] ?? '') === 'dir') {
            echo " - " . $file['name'] . "\n";
            $found = true;
        }
    }
    if (!$found) {
        echo " (none)\n";
    }
    echo "--------------------------\n";
    echo "Use 'php ozi plugin <name> install' to add one.\n";
}

function searchPlugins($query)
{
    if (empty($query)) {
        listPlugins();
        return;
    }

    $source = ozi_deps_source();
    $apiUrl = $source['api'] . '/contents/' . $source['plugins'] . '?ref=' . rawurlencode($source['branch']);

    $files = ozi_fetch_json($apiUrl);
    if ($files === null) {
        echo "Failed to fetch plugins from $apiUrl\n";
        return;
    }

    $matches = [];
    foreach ($files as $file) {
        if ($file['type'] === 'dir' && str_contains(strtolower($file['name']), strtolower($query))) {
            $matches[] = $file['name'];
        }
    }

    if (count($matches) > 0) {
        echo "\n🔍 Search results for '$query':\n";
        foreach ($matches as $match) {
            echo " - $match\n";
        }
    } else {
        echo "\n❌ No plugins found matching '$query'.\n";
    }
}







// Backend requests live in /cores. create_bk_request.php owns the registry;
// call_bk_request.php is the dispatcher and never needs to be edited by CLI.

function ozi_cli_bk_wrapper_name($request_name)
{
    if (function_exists('ozi_bk_request_wrapper_name')) {
        return ozi_bk_request_wrapper_name($request_name);
    }

    return 'bk_' . preg_replace('/[^a-zA-Z0-9]/', '_', $request_name);
}

function ozi_cli_bk_valid_name($request_name)
{
    return preg_match('/^[a-zA-Z0-9_\-]+$/', (string) $request_name) === 1;
}

/**
 * Create a core in cores/ and register it in create_bk_request.php.
 */
function create_bk_request($request_name)
{
    $request_name = trim((string) $request_name);
    if (!ozi_cli_bk_valid_name($request_name)) {
        echo "Invalid backend request name. Use letters, numbers, '_' or '-'.\n";
        return;
    }

    if (!is_dir('cores')) {
        mkdir('cores', 0755, true);
    }

    $registryFile = 'create_bk_request.php';
    if (!file_exists($registryFile)) {
        echo "Missing $registryFile. Restore it from the framework first.\n";
        return;
    }

    $registry = file_get_contents($registryFile);
    if (strpos($registry, 'function ozi_run_core(') === false) {
        echo "$registryFile is not the oziScript backend registry. Restore it first.\n";
        return;
    }

    $corePath = "cores/$request_name.php";
    $wrapper  = ozi_cli_bk_wrapper_name($request_name);

    if (strpos($registry, "function $wrapper(") !== false || function_exists($wrapper)) {
        echo "Backend request '$request_name' is already registered.\n";
        return;
    }

    if (!file_exists($corePath)) {
        $stub = "<?php\n\n"
            . "/**\n"
            . " * Backend core: $request_name\n"
            . " * Location: cores/$request_name.php\n"
            . " *\n"
            . " * Put your database / business logic here. Database helpers are\n"
            . " * auto-loaded, so just call ozi_db_*(). Caller parameters are\n"
            . " * available as normal variables (and as \$params).\n"
            . " * Return data to have it delivered as JSON, or call api_response().\n"
            . " */\n\n"
            . "// Direct file access is blocked (framework-loaded cores define this constant).\n"
            . "if (!defined('OZI_CORE_ALLOWED')) { http_response_code(403); exit('Direct access forbidden.'); }\n\n"
            . "// Restrict this core to a screen, e.g. ozi_core_require_screen('login');\n\n"
            . "return [\n"
            . "    'ok'     => true,\n"
            . "    'core'   => '$request_name',\n"
            . "    'params' => \$params ?? [],\n"
            . "];\n";

        file_put_contents($corePath, $stub);
        echo "Created core: $corePath\n";
    } else {
        echo "Core already exists, registering it: $corePath\n";
    }

    $block = "// ozi:bk_request:$request_name:start\n"
        . "function $wrapper(array \$params = [])\n"
        . "{\n"
        . "    //require \"cores/cores_files/db_config.php\";\n"
        . "    return ozi_run_core('$request_name', \$params);\n"
        . "}\n"
        . "ozi_register_bk_request('$request_name', '$wrapper');\n"
        . "// ozi:bk_request:$request_name:end";

    file_put_contents($registryFile, rtrim($registry) . "\n\n" . $block . "\n");

    echo "Backend request '$request_name' registered in $registryFile.\n";
    echo "Call it with: call_bk_request('$request_name') or /bk/$request_name\n";
}

/**
 * Remove the registration and its core from /cores.
 */
function delete_bk_request($request_name)
{
    $request_name = trim((string) $request_name);
    if (!ozi_cli_bk_valid_name($request_name)) {
        echo "Invalid backend request name.\n";
        return;
    }

    $registryFile = 'create_bk_request.php';
    if (file_exists($registryFile)) {
        $registry = file_get_contents($registryFile);
        $tag      = preg_quote($request_name, '/');
        $pattern  = '/\n?\/\/ ozi:bk_request:' . $tag . ':start.*?\/\/ ozi:bk_request:' . $tag . ':end\s*\n?/s';
        $updated  = preg_replace($pattern, "\n", $registry);

        if ($updated !== null && $updated !== $registry) {
            file_put_contents($registryFile, $updated);
            echo "Removed backend request '$request_name' from $registryFile.\n";
        } else {
            echo "Backend request '$request_name' was not registered in $registryFile.\n";
        }
    }

    $corePath = "cores/$request_name.php";
    if (file_exists($corePath)) {
        unlink($corePath);
        echo "Deleted core: $corePath\n";
    } else {
        echo "Core $corePath does not exist.\n";
    }

    echo "Backend request '$request_name' deleted successfully!\n";
}


//==========================================================================
//  CROSS-PLATFORM: INSTALL INTEGRITY MANIFEST + AUDIT
//==========================================================================

function ozi_deps_manifest_path() {
    return 'system_files' . DIRECTORY_SEPARATOR . 'deps.sha256.json';
}

function ozi_deps_read() {
    $p = ozi_deps_manifest_path();
    if (!file_exists($p)) {
        return ['widgets' => [], 'plugins' => []];
    }
    $d = json_decode(file_get_contents($p), true);
    return (is_array($d)) ? $d : ['widgets' => [], 'plugins' => []];
}

function ozi_deps_save($deps) {
    file_put_contents(ozi_deps_manifest_path(), json_encode($deps, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
}

function ozi_deps_record($type, $name, $hash) {
    $deps = ozi_deps_read();
    $deps[$type][$name] = $hash;
    ozi_deps_save($deps);
}

function ozi_deps_remove($type, $name) {
    $deps = ozi_deps_read();
    unset($deps[$type][$name]);
    ozi_deps_save($deps);
}

// Stable fingerprint for a folder: sorted per-file md5s combined.
function ozi_hash_dir($dir) {
    $files = [];
    $it = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS)
    );
    foreach ($it as $f) {
        if ($f->isFile()) {
            $files[] = $f->getPathname();
        }
    }
    sort($files);
    $acc = '';
    foreach ($files as $f) {
        $acc .= md5_file($f) . ':' . basename($f) . ';';
    }
    return md5($acc);
}

/**
 * Verify the integrity of every installed widget and plugin against the
 * manifest, and report files that exist but were never registered.
 */
function ozi_audit() {
    $issues = 0;
    $deps = ozi_deps_read();

    $scopes = [
        'widgets' => ['dir' => 'system_files/widgets', 'file' => 'system_files/widgets/%s.php'],
        'plugins' => ['dir' => 'system_files/plugins',  'file' => 'system_files/plugins/%s'],
    ];

    foreach ($deps as $type => $items) {
        if (!isset($scopes[$type])) {
            continue;
        }
        foreach ($items as $name => $expected) {
            $path = sprintf($scopes[$type]['file'], $name);
            if (!file_exists($path)) {
                echo "MISSING: $type '$name' at $path\n";
                $issues++;
                continue;
            }
            $actual = ($type === 'widgets') ? hash_file('sha256', $path) : ozi_hash_dir($path);
            if ($actual !== $expected) {
                echo "MODIFIED: $type '$name' does not match installed hash\n";
                $issues++;
            }
        }
    }

    // Drift: files on disk that are not in the manifest.
    foreach ($scopes as $type => $scope) {
        if (!is_dir($scope['dir'])) {
            continue;
        }
        $entries = scandir($scope['dir']);
        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $key = ($type === 'widgets') ? pathinfo($entry, PATHINFO_FILENAME) : $entry;
            if (!isset($deps[$type][$key])) {
                echo "UNREGISTERED: $type '$entry' is on disk but not in the manifest\n";
                $issues++;
            }
        }
    }

    if ($issues === 0) {
        echo "Audit passed: all installed dependencies are intact.\n";
    } else {
        echo "Audit found $issues issue(s). Review with 'php ozi audit'.\n";
        echo "To re-add missing entries run: php ozi widget <name> install (won't overwrite existing files).\n";
    }
    return $issues === 0;
}


//==========================================================================
//  CROSS-PLATFORM: JSON API ENDPOINT MANAGEMENT
//==========================================================================

/**
 * Ensure the pieces needed for the /api namespace exist:
 *   cores/api, screens/api, view.php api() and the api.php library registration.
 */
function ensure_api_routing() {
    if (!is_dir('cores/api')) {
        mkdir('cores/api', 0755, true);
        echo "Created folder: cores/api\n";
    }

    if (!file_exists('screens/api')) {
        file_put_contents('screens/api', "<?php api(); ?>");
        echo "Created route: screens/api\n";
    }

    if (file_exists('view.php') && strpos(file_get_contents('view.php'), 'function api()') === false) {
        file_put_contents('view.php', "\nfunction api() {\n    ApiDispatch();\n}\n\n", FILE_APPEND);
        echo "Registered api() in view.php\n";
    }

    if (file_exists('system_config.php') && strpos(file_get_contents('system_config.php'), 'libraries/api.php') === false) {
        $config = file_get_contents('system_config.php');
        $needle = 'require "system_files/libraries/router.php",';
        if (strpos($config, $needle) !== false) {
            $config = str_replace(
                $needle,
                $needle . "\n        //calling the JSON API Layer\n" . '        require "system_files/libraries/api.php",',
                $config
            );
            file_put_contents('system_config.php', $config);
            echo "Registered api.php in system_config.php\n";
        }
    }
}

function create_api($name) {
    $name = preg_replace('/[^a-zA-Z0-9_\-]/', '', $name);
    if ($name === '') {
        echo "Invalid API endpoint name.\n";
        return;
    }

    ensure_api_routing();

    // API endpoints are backend cores, never framework files.
    if (!is_dir('cores/api')) {
        mkdir('cores/api', 0755, true);
    }

    $file = "cores/api/$name.php";
    if (file_exists($file)) {
        echo "API endpoint '$name' already exists at $file\n";
        return;
    }

    $stub = "<?php\n\n"
        . "/*\n"
        . " * API endpoint core: $name\n"
        . " * Location: cores/api/$name.php\n"
        . " * URL: /api/$name\n"
        . " */\n\n"
        . "api_require_method('GET', 'POST');\n\n"
        . "\$input = api_input();\n\n"
        . "api_response([\n"
        . "    'status'   => 'ok',\n"
        . "    'endpoint' => '$name',\n"
        . "    'data'     => \$input,\n"
        . "]);\n";

    file_put_contents($file, $stub);
    echo "API endpoint '$name' created at $file\n";
    echo "Test it at /api/$name\n";
}

function delete_api($name) {
    $name = preg_replace('/[^a-zA-Z0-9_\-]/', '', $name);
    $files = ["cores/api/$name.php", "system_files/api/$name.php"]; // legacy fallback
    $deleted = false;

    foreach ($files as $file) {
        if (file_exists($file)) {
            unlink($file);
            echo "API endpoint '$name' deleted from $file\n";
            $deleted = true;
        }
    }

    if (!$deleted) {
        echo "API endpoint '$name' does not exist.\n";
    }
}


//==========================================================================
//  CROSS-PLATFORM: NATIVE BUILD TOOLING
//==========================================================================

/**
 * Generate a self-contained Android (WebView + JS bridge) project under
 * native/android using the App Configuration. No npm required.
 */
function generate_android_wrapper($url) {
    $pkg        = ozi_app_config('package_id', 'com.ozi.myapp');
    $appName    = ozi_app_config('name', 'oziScript App');
    $version    = ozi_app_config('version', '1.0.0');
    $versionCode = (int) ozi_app_config('version_code', 1);
    $allowHttp  = ozi_app_config('allow_http', true) ? 'true' : 'false';
    $pkgPath    = str_replace('.', '/', $pkg);
    $root       = 'native/android';

    if (is_dir($root)) {
        echo "Android project already exists at $root. Remove it first to regenerate.\n";
        return false;
    }

    $dirs = [
        "$root/app/src/main/res/values",
        "$root/app/src/main/java/$pkgPath",
        "$root/gradle/wrapper",
    ];
    foreach ($dirs as $d) {
        mkdir($d, 0777, true);
    }

    // ---- settings.gradle ----
    file_put_contents("$root/settings.gradle", <<<G1
pluginManagement {
    repositories {
        google()
        mavenCentral()
        gradlePluginPortal()
    }
}
dependencyResolutionManagement {
    repositoriesMode.set(RepositoriesMode.FAIL_ON_PROJECT_REPOS)
    repositories {
        google()
        mavenCentral()
    }
}
rootProject.name = "oziApp"
include ':app'
G1);

    // ---- root build.gradle ----
    file_put_contents("$root/build.gradle", <<<G2
plugins {
    id 'com.android.application' version '8.2.2' apply false
}
G2);

    // ---- gradle.properties ----
    file_put_contents("$root/gradle.properties", "org.gradle.jvmargs=-Xmx2048m\nandroid.useAndroidX=true\n");

    // ---- wrapper properties (version pinned for Gradle 8.x) ----
    file_put_contents("$root/gradle/wrapper/gradle-wrapper.properties",
        "distributionBase=GRADLE_USER_HOME\ndistributionPath=wrapper/dists\n" .
        "distributionUrl=https\\://services.gradle.org/distributions/gradle-8.4-bin.zip\n" .
        "zipStoreBase=GRADLE_USER_HOME\nzipStorePath=wrapper/dists\n");

    // ---- app/build.gradle ----
    file_put_contents("$root/app/build.gradle", <<<G3
plugins {
    id 'com.android.application'
}

android {
    namespace '$pkg'
    compileSdk 34

    defaultConfig {
        applicationId "$pkg"
        minSdk 21
        targetSdk 34
        versionCode $versionCode
        versionName "$version"
    }

    buildTypes {
        release {
            minifyEnabled false
        }
    }

    compileOptions {
        sourceCompatibility JavaVersion.VERSION_1_8
        targetCompatibility JavaVersion.VERSION_1_8
    }
}

dependencies {}
G3);

    // ---- proguard ----
    file_put_contents("$root/app/proguard-rules.pro", "# OziScript generated app\n");

    // ---- strings.xml ----
    file_put_contents("$root/app/src/main/res/values/strings.xml", <<<G4
<resources>
    <string name="app_name">$appName</string>
</resources>
G4);

    // ---- styles.xml (platform theme, no appcompat needed) ----
    file_put_contents("$root/app/src/main/res/values/styles.xml", <<<G5
<resources>
    <style name="OziTheme" parent="android:Theme.Material.Light.NoActionBar"/>
</resources>
G5);

    // ---- AndroidManifest.xml ----
    $networkConfig = '';
    if (ozi_app_config('allow_http', true)) {
        $networkConfig = '<networkSecurityConfig android:resource="@xml/network_security_config"/>';
    }
    if (!is_dir("$root/app/src/main/res/xml")) {
        mkdir("$root/app/src/main/res/xml", 0777, true);
    }
    file_put_contents("$root/app/src/main/res/xml/network_security_config.xml", <<<G6
<network-security-config>
    <base-config cleartextTrafficPermitted="true"/>
</network-security-config>
G6);

    file_put_contents("$root/app/src/main/AndroidManifest.xml", <<<G7
<?xml version="1.0" encoding="utf-8"?>
<manifest xmlns:android="http://schemas.android.com/apk/res/android">

    <uses-permission android:name="android.permission.INTERNET"/>
    <uses-permission android:name="android.permission.VIBRATE"/>
    <uses-permission android:name="android.permission.ACCESS_NETWORK_STATE"/>

    <application
        android:label="@string/app_name"
        android:theme="@style/OziTheme"
        android:usesCleartextTraffic="$allowHttp"
        $networkConfig>

        <activity
            android:name=".MainActivity"
            android:exported="true"
            android:configChanges="orientation|screenSize|keyboardHidden">
            <intent-filter>
                <action android:name="android.intent.action.MAIN"/>
                <category android:name="android.intent.category.LAUNCHER"/>
            </intent-filter>
        </activity>
    </application>
</manifest>
G7);

    // ---- MainActivity.java ----
    file_put_contents("$root/app/src/main/java/$pkgPath/MainActivity.java", <<<G8
package $pkg;

import android.annotation.SuppressLint;
import android.app.Activity;
import android.content.Context;
import android.content.Intent;
import android.content.SharedPreferences;
import android.net.ConnectivityManager;
import android.net.NetworkInfo;
import android.net.Uri;
import android.os.BatteryManager;
import android.os.Build;
import android.os.Bundle;
import android.os.VibrationEffect;
import android.os.Vibrator;
import android.view.View;
import android.view.WindowManager;
import android.webkit.JavascriptInterface;
import android.webkit.WebSettings;
import android.webkit.WebView;
import android.webkit.WebViewClient;
import android.widget.Toast;

import org.json.JSONObject;

public class MainActivity extends Activity {

    public static final String APP_URL = "$url";
    private WebView webView;

    @SuppressLint("SetJavaScriptEnabled")
    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);

        getWindow().addFlags(WindowManager.LayoutParams.FLAG_KEEP_SCREEN_ON);

        webView = new WebView(this);
        WebSettings settings = webView.getSettings();
        settings.setJavaScriptEnabled(true);
        settings.setDomStorageEnabled(true);
        settings.setAllowFileAccess(true);
        settings.setLoadWithOverviewMode(true);
        settings.setUseWideViewPort(true);
        settings.setBuiltInZoomControls(false);
        settings.setSupportZoom(false);

        webView.setWebViewClient(new WebViewClient());
        webView.addJavascriptInterface(new OziNativeBridge(), "OziNative");

        setContentView(webView);
        webView.loadUrl(APP_URL);
    }

    @Override
    public void onBackPressed() {
        if (webView != null && webView.canGoBack()) {
            webView.goBack();
        } else {
            super.onBackPressed();
        }
    }

    private class OziNativeBridge {

        @JavascriptInterface
        public String getBaseUrl() {
            return APP_URL;
        }

        @JavascriptInterface
        public String isOnline() {
            ConnectivityManager cm = (ConnectivityManager) getSystemService(Context.CONNECTIVITY_SERVICE);
            if (cm == null) return "false";
            NetworkInfo ni = cm.getActiveNetworkInfo();
            return (ni != null && ni.isConnected()) ? "true" : "false";
        }

        private SharedPreferences prefs() {
            return getSharedPreferences("ozi_prefs", Context.MODE_PRIVATE);
        }

        @JavascriptInterface
        public String getItem(String key) {
            return prefs().getString(key, null);
        }

        @JavascriptInterface
        public void setItem(String key, String value) {
            prefs().edit().putString(key, value).apply();
        }

        @JavascriptInterface
        public void removeItem(String key) {
            prefs().edit().remove(key).apply();
        }

        @JavascriptInterface
        public void vibrate(long durationMs) {
            Vibrator v = (Vibrator) getSystemService(Context.VIBRATOR_SERVICE);
            if (v == null || !v.hasVibrator()) return;
            if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O) {
                v.vibrate(VibrationEffect.createOneShot(durationMs, VibrationEffect.DEFAULT_AMPLITUDE));
            } else {
                v.vibrate(durationMs);
            }
        }

        @JavascriptInterface
        public void toast(String message) {
            runOnUiThread(new Runnable() {
                @Override
                public void run() {
                    Toast.makeText(MainActivity.this, message, Toast.LENGTH_SHORT).show();
                }
            });
        }

        @JavascriptInterface
        public String getBattery() {
            try {
                BatteryManager bm = (BatteryManager) getSystemService(Context.BATTERY_SERVICE);
                if (bm == null) return null;
                JSONObject o = new JSONObject();
                o.put("level", bm.getIntProperty(BatteryManager.BATTERY_PROPERTY_CAPACITY));
                o.put("charging", bm.isCharging());
                return o.toString();
            } catch (Exception e) {
                return null;
            }
        }

        @JavascriptInterface
        public void openExternal(String url) {
            try {
                Intent i = new Intent(Intent.ACTION_VIEW, Uri.parse(url));
                startActivity(i);
            } catch (Exception ignored) {}
        }

        @JavascriptInterface
        public void share(String json) {
            try {
                JSONObject o = new JSONObject(json == null ? "{}" : json);
                String text = o.optString("text", "");
                String url = o.optString("url", "");
                Intent send = new Intent(Intent.ACTION_SEND);
                send.setType("text/plain");
                send.putExtra(Intent.EXTRA_TEXT, (text + " " + url).trim());
                startActivity(Intent.createChooser(send, o.optString("title", "Share")));
            } catch (Exception ignored) {}
        }

        @JavascriptInterface
        public void back() {
            runOnUiThread(new Runnable() {
                @Override
                public void run() {
                    onBackPressed();
                }
            });
        }
    }
}
G8);

    echo "Android project generated at $root\n";
    echo "  URL:        $url\n";
    echo "  Package:    $pkg\n";
    echo "  Version:    $version ($versionCode)\n\n";
    echo "Build steps:\n";
    echo "  1. Install Android Studio + SDK 34, or set ANDROID_HOME.\n";
    echo "  2. cd native/android\n";
    echo "  3. gradle wrapper && ./gradlew assembleDebug   (or open in Android Studio)\n";
    echo "  4. APK at: native/android/app/build/outputs/apk/debug/app-debug.apk\n";
    return true;
}

/**
 * Scaffold a Capacitor project (best for iOS/Android/web native tooling).
 */
function scaffold_capacitor($url, $platform) {
    if (!is_dir('native/capacitor')) {
        mkdir('native/capacitor', 0777, true);
    }

    $appName = ozi_app_config('name', 'oziScript App');
    $pkg = ozi_app_config('package_id', 'com.ozi.myapp');

    file_put_contents('native/capacitor/package.json', json_encode([
        'name' => strtolower(str_replace(' ', '_', ozi_app_config('short_name', 'oziApp'))),
        'version' => ozi_app_config('version', '1.0.0'),
        'private' => true,
        'scripts' => ['sync' => 'npx cap sync ' . $platform],
        'dependencies' => [
            '@capacitor/core' => '^5.7.0',
            '@capacitor/app'  => '^5.0.0',
            '@capacitor/app-launcher' => '^5.0.0',
            '@capacitor/haptics' => '^5.0.0',
            '@capacitor/status-bar' => '^5.0.0',
        ],
        'devDependencies' => [
            '@capacitor/cli' => '^5.7.0',
            '@capacitor/' . $platform => '^5.7.0',
        ],
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

    file_put_contents('native/capacitor/capacitor.config.json', json_encode([
        'appId' => $pkg,
        'appName' => $appName,
        'webDir' => '../../' . 'assets',
        'server' => ['url' => $url, 'cleartext' => ozi_app_config('allow_http', true)],
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

    echo "Capacitor scaffold generated at native/capacitor\n";
    echo "Build steps ($platform):\n";
    echo "  cd native/capacitor\n";
    echo "  npm install\n";
    echo "  npx cap add $platform\n";
    echo "  npx cap sync $platform\n";
    if ($platform === 'ios') {
        echo "  npx cap open ios        (requires macOS + Xcode)\n";
    } else {
        echo "  npx cap open android    (requires Android Studio)\n";
    }
    return true;
}


//function to create_bk_request and delete
//function to create_bk_request and delete
//function to create_bk_request and delete
