<?php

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
    $githubUser = "datruth14";
    $repository = "oziDependencies";
    $branch = "main";
    $apiUrl = "https://api.github.com/repos/$githubUser/$repository/contents/dependencies/plugins/$pluginName?ref=$branch";

    echo "Fetching plugin folder from GitHub API: $apiUrl\n";

    // Recursively download the folder and its contents
    downloadFolderRecursively($apiUrl, $folder . DIRECTORY_SEPARATOR . $pluginName);

    // Record a stable fingerprint so audits can verify integrity later.
    ozi_deps_record('plugins', $pluginName, ozi_hash_dir($folder . DIRECTORY_SEPARATOR . $pluginName));

    // Update system_config.php
    updatePluginConfigFile($configFile, $pluginName, $folder, 'add');
}

function removePluginFolder($pluginName, $folder, $configFile)
{
    $pluginFolder = $folder . DIRECTORY_SEPARATOR . $pluginName;

    // Remove the plugin folder
    if (is_dir($pluginFolder)) {
        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($pluginFolder, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($files as $file) {
            $file->isFile() ? unlink($file->getRealPath()) : rmdir($file->getRealPath());
        }

        rmdir($pluginFolder);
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
    // Fetch directory contents from GitHub API
    $ch = curl_init($apiUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_USERAGENT, 'PHP');
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode !== 200) {
        echo "Failed to fetch directory from GitHub. HTTP Code: $httpCode\n";
        return;
    }

    $files = json_decode($response, true);

    if (!is_array($files)) {
        echo "Invalid response from GitHub API.\n";
        return;
    }

    // Ensure local folder exists
    if (!is_dir($localFolder)) {
        mkdir($localFolder, 0777, true);
        echo "Created folder: $localFolder\n";
    }

    foreach ($files as $file) {
        if ($file['type'] === 'file') {
            $fileUrl = $file['download_url'];
            $fileName = $localFolder . DIRECTORY_SEPARATOR . $file['name'];

            echo "Downloading file: $fileUrl\n";

            $fileContent = file_get_contents($fileUrl);
            if ($fileContent === false) {
                echo "Failed to download file: $fileUrl\n";
                continue;
            }

            file_put_contents($fileName, $fileContent);
            echo "Saved file: $fileName\n";
        } elseif ($file['type'] === 'dir') {
            $subfolderUrl = $file['url'];
            $subfolderLocal = $localFolder . DIRECTORY_SEPARATOR . $file['name'];
            downloadFolderRecursively($subfolderUrl, $subfolderLocal);
        }
    }
}

function updatePluginConfigFile($configFile, $pluginName, $folder, $action)
{
    $entry = "        require \"$folder/$pluginName/index.php\",\n";
    $comment = "// Getting $pluginName plugin\n";

    if (!file_exists($configFile)) {
        echo "Config file not found: $configFile.\n";
        return;
    }

    $configContent = file_get_contents($configFile);

    if ($action === 'add') {
        // Check if 'plugins' array exists and if not, create it
        $pattern = '/\'plugins\'\s*=>\s*\[\s*\/\*\s*=======\s*GETTING\s*PLUGIN\s*FILES\s*\.\.\.\.\s*============\s*\*\/\s*/i';
        if (preg_match($pattern, $configContent, $matches, PREG_OFFSET_CAPTURE)) {
            $insertPosition = $matches[0][1] + strlen($matches[0][0]);
            $newContent = substr($configContent, 0, $insertPosition)
                . $comment
                . $entry
                . substr($configContent, $insertPosition);

            if (file_put_contents($configFile, $newContent) !== false) {
                echo "Plugin $pluginName added to $configFile.\n";
            } else {
                echo "Failed to update $configFile.\n";
            }
        } else {
            echo "'plugins' array not found. Creating it...\n";
            // Add 'plugins' array if not present
            $configContent = str_replace(
                "'widgets' => [",
                "'widgets' => [\n    'plugins' => [\n        /*=======  GETTING PLUGIN FILES ....  ============*/\n    ],",
                $configContent
            );

            // Now add the plugin entry
            $configContent = str_replace(
                "'plugins' => [",
                "'plugins' => [\n    /*=======  GETTING PLUGIN FILES ....  ============*/\n    $comment$entry",
                $configContent
            );

            if (file_put_contents($configFile, $configContent) !== false) {
                echo "Plugin $pluginName added to $configFile.\n";
            } else {
                echo "Failed to update $configFile.\n";
            }
        }
    } elseif ($action === 'remove') {
        if (strpos($configContent, $entry) === false) {
            echo "Plugin $pluginName is not in the config file.\n";
            return;
        }

        $configContent = str_replace($comment . $entry, '', $configContent);

        if (file_put_contents($configFile, $configContent) !== false) {
            echo "Plugin $pluginName removed from $configFile.\n";
        } else {
            echo "Failed to update $configFile.\n";
        }
    }
}
function listPlugins()
{
    $githubUser = "datruth14";
    $repository = "oziDependencies";
    $branch = "main";
    $apiUrl = "https://api.github.com/repos/$githubUser/$repository/contents/dependencies/plugins?ref=$branch";

    echo "Fetching available plugins from GitHub...\n";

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
        echo "Failed to fetch plugins. (HTTP $httpCode)\n";
        return;
    }

    $files = json_decode($response, true);
    if (!is_array($files)) {
        echo "Error parsing GitHub response.\n";
        return;
    }

    echo "\n🔌 Available Ozi Plugins:\n";
    echo "--------------------------\n";
    foreach ($files as $file) {
        if ($file['type'] === 'dir') {
            echo " - " . $file['name'] . "\n";
        }
    }
    echo "--------------------------\n";
    echo "Use 'php ozi plugin <name> install' to add one.\n";
}

function searchPlugins($query)
{
    $githubUser = "datruth14";
    $repository = "oziDependencies";
    $branch = "main";
    $apiUrl = "https://api.github.com/repos/$githubUser/$repository/contents/dependencies/plugins?ref=$branch";

    if (empty($query)) {
        listPlugins();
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







//function to create_bk_request and delete
//function to create_bk_request and delete
//function to create_bk_request and delete
// Function to create a backend request

function create_bk_request($request_name)
{
    $bk_request_file = 'create_bk_request.php';
    $call_bk_request_file = 'call_bk_request.php';
    $core_path = "cores/$request_name.php";

    // Step 1: Modify create_bk_request.php
    if (!file_exists($bk_request_file)) {
        file_put_contents($bk_request_file, "<?php\n");
    }

    $bk_request_content = file_get_contents($bk_request_file);
    if (strpos($bk_request_content, "function $request_name(") !== false) {
        echo "Error: Function '$request_name' already exists in $bk_request_file.\n";
        return;
    }

    $function_code = "\n// Creating $request_name\n";
    $function_code .= "function $request_name()\n{\n";
    $function_code .= "    //require \"system_files/libraries/db_config.php\";\n"; // ✅ Only added here
    $function_code .= "    require \"cores/$request_name.php\";\n";
    $function_code .= "}\n";

    file_put_contents($bk_request_file, $function_code, FILE_APPEND);

    // Step 2: Modify call_bk_request.php
    if (!file_exists($call_bk_request_file)) {
        file_put_contents($call_bk_request_file, "<?php\n");
    }

    $call_content = file_get_contents($call_bk_request_file);
    if (strpos($call_content, "$request_name();") === false) {
        $call_content .= "\n// Calling $request_name component\n$request_name();\n";
        file_put_contents($call_bk_request_file, $call_content);
    }

    // Step 3: Create an empty core file if it doesn't exist
    if (!file_exists($core_path)) {
        file_put_contents($core_path, "<?php\n");
    }

    echo "Backend request '$request_name' created successfully!\n";
}


// Function to delete a backend request
function delete_bk_request($request_name)
{
    $bk_request_file = 'create_bk_request.php';
    $call_bk_request_file = 'call_bk_request.php';
    $core_path = "cores/$request_name.php";

    // Step 1: Remove function from create_bk_request.php
    if (file_exists($bk_request_file)) {
        $bk_request_content = file_get_contents($bk_request_file);

        // Remove the entire function block
        $pattern = "/\n\/\/ Creating $request_name\nfunction $request_name\(\)\n\{\n.*?\n\}\n/s";
        $bk_request_content = preg_replace($pattern, "", $bk_request_content);

        file_put_contents($bk_request_file, $bk_request_content);
    }

    // Step 2: Remove function call from call_bk_request.php
    if (file_exists($call_bk_request_file)) {
        $call_bk_request_content = file_get_contents($call_bk_request_file);
        $pattern = "/\n\/\/ Calling $request_name component\n$request_name\(\);\n/s";
        $call_bk_request_content = preg_replace($pattern, "", $call_bk_request_content);

        file_put_contents($call_bk_request_file, $call_bk_request_content);
    }

    // Step 3: Delete core file
    if (file_exists($core_path)) {
        unlink($core_path);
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
 *   screens/api, view.php api() and the api.php library registration.
 */
function ensure_api_routing() {
    if (!is_dir('system_files/api')) {
        mkdir('system_files/api', 0777, true);
        echo "Created folder: system_files/api\n";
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

    $file = "system_files/api/$name.php";
    if (file_exists($file)) {
        echo "API endpoint '$name' already exists at $file\n";
        return;
    }

    $stub = "<?php\n\n"
        . "/*\n"
        . " * API endpoint: $name\n"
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
    $file = "system_files/api/$name.php";
    if (file_exists($file)) {
        unlink($file);
        echo "API endpoint '$name' deleted.\n";
    } else {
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
