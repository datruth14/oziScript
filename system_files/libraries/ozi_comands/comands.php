<?php

//all functions needed to do the lifting::::::::::::::::
require "functions.php";

if (!function_exists('ozi_build_check_tool')) {
    function ozi_build_check_tool(string $command): bool
    {
        $found = PHP_OS_FAMILY === 'Windows'
            ? shell_exec('where ' . escapeshellarg($command) . ' 2>NUL')
            : shell_exec('command -v ' . escapeshellarg($command) . ' 2>/dev/null');

        return is_string($found) && trim($found) !== '';
    }
}

if (!function_exists('ozi_build_check_device')) {
    /**
     * Best-effort physical-device check. Returns null when no automatic check
     * is available; the manual checklist is always printed by ozi_build_check().
     */
    function ozi_build_check_device(string $platform, string $deviceId): ?bool
    {
        if ($deviceId === '') {
            return null;
        }

        if (in_array($platform, ['apk', 'android'], true) && ozi_build_check_tool('adb')) {
            $output = (string) shell_exec('adb devices 2>/dev/null');
            foreach (preg_split('/\R/', $output) ?: [] as $line) {
                if (!preg_match('/^(\S+)\s+device$/', trim($line), $matches)) {
                    continue;
                }
                if ($matches[1] === $deviceId) {
                    // adb emulators use emulator-<port>; require a physical device.
                    return !str_starts_with($deviceId, 'emulator-');
                }
            }

            return false;
        }

        if ($platform === 'ios' && ozi_build_check_tool('xcrun')) {
            $output = (string) shell_exec('xcrun xctrace list devices 2>&1');
            return str_contains($output, $deviceId);
        }

        return null;
    }
}

if (!function_exists('ozi_build_check')) {
    /**
     * Pre-flight checks for native builds plus the mandatory real-device
     * validation checklist. Never claims a build is release-ready on its own.
     */
    function ozi_build_check(string $platform = 'all', string $deviceId = ''): int
    {
        $platform = strtolower($platform);
        $config   = function_exists('ozi_app_config') ? ozi_app_config() : [];
        $failures = 0;

        echo "OziScript native build check\n";
        echo "app:        " . ($config['name'] ?? 'unknown') . "\n";
        echo "version:    " . ($config['version'] ?? 'unknown')
            . ' (' . ($config['version_code'] ?? '?') . ")\n";
        echo "package:    " . ($config['package_id'] ?? 'unknown') . "\n";
        echo "server URL: " . ($config['server_url'] ?? 'unknown') . "\n\n";

        if (empty($config['package_id']) || empty($config['version'])) {
            echo "FAIL app identity is incomplete; check system_files/config/app.php.\n";
            $failures++;
        }

        $serverUrl = (string) ($config['server_url'] ?? '');
        if ($serverUrl === '' || filter_var($serverUrl, FILTER_VALIDATE_URL) === false) {
            echo "FAIL server_url must be an absolute URL.\n";
            $failures++;
        } elseif (str_starts_with($serverUrl, 'http://') && ($config['allow_http'] ?? true) === false) {
            echo "FAIL server_url uses http but allow_http is false.\n";
            $failures++;
        }

        $toolsets = [
            'apk'     => ['java', 'javac', 'adb'],
            'android' => ['node', 'npm', 'adb'],
            'ios'     => ['xcodebuild', 'pod', 'xcrun'],
            'mac'     => ['node', 'npm'],
            'windows' => ['node', 'npm'],
            'linux'   => ['node', 'npm'],
        ];

        $targets = $platform === 'all' ? array_keys($toolsets) : [$platform];
        foreach ($targets as $target) {
            if (!isset($toolsets[$target])) {
                echo "FAIL unsupported build target '$target'.\n";
                $failures++;
                continue;
            }

            echo "[$target]\n";
            foreach ($toolsets[$target] as $tool) {
                $ok = ozi_build_check_tool($tool);
                echo '  ' . ($ok ? 'OK   ' : 'MISS ') . $tool . "\n";
                if (!$ok) {
                    $failures++;
                }
            }

            if ($target === 'ios' && PHP_OS_FAMILY !== 'Darwin') {
                echo "  MISS iOS builds require macOS with Xcode.\n";
                $failures++;
            }

            $device = ozi_build_check_device($target, $deviceId);
            if ($device === true) {
                echo "  OK   physical device $deviceId detected\n";
            } elseif ($device === false) {
                echo "  FAIL physical device $deviceId was not found (emulators do not count).\n";
                $failures++;
            } else {
                echo "  NOTE automatic physical-device detection unavailable; complete the checklist below.\n";
            }
        }

        echo "\nReal-device validation checklist (required before release):\n";
        echo "  [ ] Install the build on a physical phone/tablet/desktop, not only an emulator.\n";
        echo "  [ ] Confirm the app loads the configured server_url over HTTPS.\n";
        echo "  [ ] Exercise login/roles, CSRF-protected writes and rate-limit responses.\n";
        echo "  [ ] Exercise every OziDevice bridge feature your app uses.\n";
        echo "  [ ] Test offline/PWA fallback, then restore connectivity and sync data.\n";
        echo "  [ ] Check logs for structured errors and confirm no secrets in responses.\n\n";

        echo $failures === 0
            ? "Tool checks passed. Device checklist still requires human sign-off.\n"
            : "$failures build check(s) failed. Fix them before packaging.\n";

        return $failures === 0 ? 0 : 1;
    }
}

$commands = [
    // Starting a new server, default is port 3000.
    // serve.php gives the built-in server the same pretty-URL rewriting that
    // .htaccess provides on Apache.
    'serve' => function ($port = "3000") {
        if (php_sapi_name() !== 'cli') {
            echo "This script can only be run from the command line.\n";
            return;
        }
        if (!preg_match('/^[0-9]+$/', (string) $port)) {
            echo "Invalid port: $port\n";
            return;
        }

        $router  = dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'serve.php';
        $command = escapeshellarg(PHP_BINARY) . ' -S '
            . escapeshellarg('localhost') . ':' . escapeshellarg((string) $port)
            . ' ' . escapeshellarg($router);

        passthru($command, $status);
    },

    //comand line config for widget installation
    'widget' => function () {
        global $argv;

        if (php_sapi_name() !== 'cli') {
            echo "This script can only be run from the command line.\n";
            return;
        }

        $args = $argv;

        if (count($args) < 3 || $args[1] !== 'widget') {
            echo "Usage:\n";
            echo "  php ozi widget list\n";
            echo "  php ozi widget search <query>\n";
            echo "  php ozi widget <widgetName> install\n";
            echo "  php ozi widget <widgetName> remove\n";
            return;
        }

        $actionOrName = $args[2];
        $folder = "system_files/widgets";
        $configFile = 'system_config.php';

        if (strtolower($actionOrName) === 'list') {
            listWidgets();
        } elseif (strtolower($actionOrName) === 'search') {
            $query = $args[3] ?? '';
            searchWidgets($query);
        } else {
            $widgetName = $actionOrName;
            $action = strtolower($args[3] ?? '');

            if ($action === 'install') {
                installWidget($widgetName, $folder, $configFile);
            } elseif ($action === 'remove') {
                removeWidget($widgetName, $folder, $configFile);
            } else {
                echo "Invalid action. Use 'install' or 'remove'.\n";
            }
        }
    },

    //comand line config for plugin installation
    'plugin' => function () {
        global $argv;

        if (php_sapi_name() !== 'cli') {
            echo "This script can only be run from the command line.\n";
            return;
        }

        $args = $argv;

        if (count($args) < 3 || $args[1] !== 'plugin') {
            echo "Usage:\n";
            echo "  php ozi plugin list\n";
            echo "  php ozi plugin search <query>\n";
            echo "  php ozi plugin <pluginName> install\n";
            echo "  php ozi plugin <pluginName> remove\n";
            return;
        }

        $actionOrName = $args[2];
        $folder = "system_files/plugins";
        $configFile = 'system_config.php';

        if (strtolower($actionOrName) === 'list') {
            listPlugins();
        } elseif (strtolower($actionOrName) === 'search') {
            $query = $args[3] ?? '';
            searchPlugins($query);
        } else {
            $pluginName = $actionOrName;
            $action = strtolower($args[3] ?? '');

            if ($action === 'install') {
                installPluginFolder($pluginName, $folder, $configFile);
            } elseif ($action === 'remove') {
                removePluginFolder($pluginName, $folder, $configFile);
            } else {
                echo "Invalid action. Use 'install' or 'remove'.\n";
            }
        }
    },

    //comand line config for screens creation
    'screen' => function () {
        global $argv;

        if (php_sapi_name() !== 'cli') {
            echo "This script can only be run from the command line.\n";
            return;
        }

        $args = $argv;

        if (count($args) < 4 || $args[1] !== 'screen') {
            echo "Usage:\n";
            echo "  php ozi screen <screenName> create\n";
            echo "  php ozi screen <screenName> delete\n";
            return;
        }

        $screenName = $args[2];
        $action = strtolower($args[3]); // 'create' or 'delete'
    
        $viewFile = 'view.php';
        $componentsFolder = 'components';
        $screensFolder = 'screens';
        if ($action === 'create') {
            // Ensure function name is valid (PHP functions can't start with numbers)
            $functionName = preg_match('/^[0-9]/', $screenName) ? "screen_$screenName" : $screenName;

            // Step 1: Append the function to view.php with spacing
            $functionContent = "function $functionName() {\n    require \"$componentsFolder/$screenName.php\";\n}\n\n\n";

            if (!file_exists($viewFile)) {
                echo "The file $viewFile does not exist. Creating it...\n";
                file_put_contents($viewFile, "<?php\n\n" . $functionContent);
            } else {
                $viewContent = file_get_contents($viewFile);
                if (strpos($viewContent, "function $functionName()") !== false) {
                    echo "The function $functionName already exists in $viewFile.\n";
                } else {
                    file_put_contents($viewFile, $functionContent, FILE_APPEND);
                    echo "Function $functionName added to $viewFile with appropriate spacing.\n";
                }
            }

            // Step 2: Create components file
            $componentFile = "$componentsFolder/$screenName.php";
            if (!is_dir($componentsFolder)) {
                mkdir($componentsFolder, 0777, true);
                echo "Created folder: $componentsFolder\n";
            }

            if (!file_exists($componentFile)) {
                file_put_contents($componentFile, "<?php\n// This is the $screenName component.\n");
                echo "Created component file: $componentFile\n";
            } else {
                echo "Component file $componentFile already exists.\n";
            }

            // Step 3: Create screens file (without an extension)
            if (!is_dir($screensFolder)) {
                mkdir($screensFolder, 0777, true);
                echo "Created folder: $screensFolder\n";
            }

            $screenFile = "$screensFolder/$screenName"; // File without extension
            if (!file_exists($screenFile)) {
                file_put_contents($screenFile, "<?php $functionName(); // calling $screenName component ?>");
                echo "Created screen file: $screenFile (no extension)\n";
            } else {
                echo "Screen file $screenFile already exists.\n";
            }
        } elseif ($action === 'delete') {
            // Step 1: Remove the function from view.php
            if (file_exists($viewFile)) {
                $viewContent = file_get_contents($viewFile);
                $functionPattern = "/function $screenName\(\) \{[^\}]+\}\n\n\n/s";

                if (preg_match($functionPattern, $viewContent)) {
                    $updatedViewContent = preg_replace($functionPattern, '', $viewContent);
                    file_put_contents($viewFile, $updatedViewContent);
                    echo "Function $screenName removed from $viewFile.\n";
                } else {
                    echo "The function $screenName was not found in $viewFile.\n";
                }
            } else {
                echo "The file $viewFile does not exist.\n";
            }

            // Step 2: Remove components file
            $componentFile = "$componentsFolder/$screenName.php";
            if (file_exists($componentFile)) {
                unlink($componentFile);
                echo "Deleted component file: $componentFile\n";
            } else {
                echo "Component file $componentFile does not exist.\n";
            }

            // Step 3: Remove screens file (without an extension)
            $screenFile = "$screensFolder/$screenName";
            if (file_exists($screenFile)) {
                unlink($screenFile);
                echo "Deleted screen file: $screenFile (no extension)\n";
            } else {
                echo "Screen file $screenFile does not exist.\n";
            }
        } else {
            echo "Invalid action. Use 'create' or 'delete'.\n";
        }
    },


    // Command-line config for backend requests
    'create_bk_request' => function () {
        global $argv;
        if (!isset($argv[2])) {
            echo "Usage: php ozi create_bk_request <request_name>\n";
            return;
        }
        create_bk_request($argv[2]);
    },


    // Command-line config for backend requests delete
    'delete_bk_request' => function () {
        global $argv;
        if (!isset($argv[2])) {
            echo "Usage: php ozi delete_bk_request <request_name>\n";
            return;
        }
        delete_bk_request($argv[2]);
    },

    // Database maintenance: php ozi db migrate | rollback | status
    'db' => function ($action = null, $version = null) {
        global $argv;

        if (php_sapi_name() !== 'cli') {
            echo "This script can only be run from the command line.\n";
            return;
        }

        $action = strtolower((string) $action);

        if (!in_array($action, ['migrate', 'rollback', 'status'], true)) {
            echo "Usage:\n";
            echo "  php ozi db migrate\n";
            echo "  php ozi db rollback <version>\n";
            echo "  php ozi db status\n";
            return;
        }

        $directory = dirname(__DIR__, 3) . DIRECTORY_SEPARATOR
            . 'system_files' . DIRECTORY_SEPARATOR . 'migrations';

        try {
            if ($action === 'migrate') {
                $migrations = function_exists('ozi_db_migration_files')
                    ? ozi_db_migration_files($directory)
                    : [];

                foreach (ozi_db_migrate($migrations) as $result) {
                    echo "{$result['version']}: {$result['status']}\n";
                }
                echo "Baseline schema is in database.sql.\n";
                return;
            }

            if ($action === 'rollback') {
                if (empty($version)) {
                    echo "Usage: php ozi db rollback <version>\n";
                    return;
                }

                $ok = ozi_db_rollback((string) $version, $directory);
                echo $ok ? "Rolled back $version.\n" : "Version $version was not applied.\n";
                return;
            }

            $info = ozi_db_info();
            echo "driver: " . $info['driver'] . "\n";
            echo "mode:   " . $info['mode'] . "\n";
            if (!empty($info['file'])) {
                echo "file:   " . $info['file'] . "\n";
            }
            echo "tables: " . implode(', ', $info['tables']) . "\n";
        } catch (Throwable $e) {
            echo "Database error: " . $e->getMessage() . "\n";
            exit(1);
        }
    },

    //comand line to build/package apps
    'build' => function () {
        global $argv;

        if (php_sapi_name() !== 'cli') {
            echo "This script can only be run from the command line.\n";
            return;
        }

        $args = $argv;

        if (count($args) < 3 || $args[1] !== 'build') {
            echo "Usage:\n";
            echo "  php ozi build check [platform] [device-id]\n";
            echo "  php ozi build apk [url]\n";
            echo "  php ozi build ios [url]\n";
            echo "  php ozi build android [url] (via Capacitor)\n";
            echo "  php ozi build mac [url]\n";
            echo "  php ozi build windows [url]\n";
            echo "  php ozi build linux [url]\n";
            return;
        }

        $platform = strtolower($args[2]);

        if ($platform === 'check') {
            exit(ozi_build_check($args[3] ?? 'all', $args[4] ?? ''));
        }

        if (!in_array($platform, ['apk', 'ios', 'android', 'mac', 'windows', 'linux'])) {
            echo "Unsupported platform: $platform\n";
            echo "Supported platforms: apk, ios, android, mac, windows, linux.\n";
            return;
        }

        if (count($args) < 4) {
            echo "Error: Please provide a URL for the build.\n";
            echo "Example: php ozi build $platform https://websitename.com\n";
            return;
        }

        $url = $args[3];

        // Function to ensure required tools are installed
        $ensureTools = function ($commands) {
            foreach ($commands as $command => $installCommand) {
                if (!shell_exec("command -v $command")) {
                    echo "Tool '$command' is missing. Installing...\n";
                    shell_exec($installCommand);
                    if (!shell_exec("command -v $command")) {
                        echo "Failed to install '$command'. Please install it manually.\n";
                        exit(1);
                    }
                    echo "Tool '$command' installed successfully.\n";
                }
            }
        };

        // Function to initialize Electron project
        $initializeElectronProject = function () use ($url) {
            if (!file_exists('package.json')) {
                echo "Initializing Electron project...\n";

                $packageJson = [
                    'name' => 'myapp',
                    'version' => '1.0.0',
                    'main' => 'main.js',
                    'dependencies' => [],
                    'devDependencies' => [
                        'electron' => '^23.1.1',
                        'electron-packager' => '^17.1.1'
                    ]
                ];

                file_put_contents('package.json', json_encode($packageJson, JSON_PRETTY_PRINT));

                // Create a basic Electron main process file
                $mainJs = <<<JS
            const { app, BrowserWindow } = require('electron');

            function createWindow() {
                const win = new BrowserWindow({
                    width: 800,
                    height: 600,
                    webPreferences: {
                        nodeIntegration: true
                    }
                });

                win.loadURL('$url');
            }

            app.on('ready', createWindow);
            JS;
                file_put_contents('main.js', $mainJs);

                echo "Installing dependencies...\n";
                shell_exec("npm install");
            }
        };

        switch ($platform) {
            case 'apk':
                generate_android_wrapper($url);
                break;

            case 'ios':
                scaffold_capacitor($url, 'ios');
                break;

            case 'android':
                scaffold_capacitor($url, 'android');
                break;

            case 'mac':
            case 'windows':
            case 'linux':
                $ensureTools([
                    'npm' => 'sudo apt install npm -y || brew install npm',
                    'electron-packager' => 'npm install -g electron-packager'
                ]);
                $initializeElectronProject();

                echo "Building for $platform...\n";
                $command = "electron-packager . MyApp --platform=$platform";
                shell_exec($command);

                $outputDir = "./MyApp-$platform";
                if (is_dir($outputDir)) {
                    echo ucfirst($platform) . " app built successfully in '$outputDir'.\n";
                } else {
                    echo "Error: Failed to build for $platform. Check logs for details.\n";
                }
                break;

            default:
                echo "Error: Platform $platform is not supported.\n";
                break;
        }
    },


    // Command-line tool for JSON API endpoint management
    'api' => function () {
        global $argv;

        if (php_sapi_name() !== 'cli') {
            echo "This script can only be run from the command line.\n";
            return;
        }

        $args = $argv;

        if (count($args) < 3 || $args[1] !== 'api') {
            echo "Usage:\n";
            echo "  php ozi api <endpointName> create\n";
            echo "  php ozi api <endpointName> delete\n";
            return;
        }

        $endpoint = $args[2];
        $action = strtolower($args[3] ?? '');

        if (!preg_match('/^[a-zA-Z0-9_\-]+$/', $endpoint)) {
            echo "Invalid endpoint name. Use letters, numbers, '_' or '-'.\n";
            return;
        }

        if ($action === 'create') {
            create_api($endpoint);
        } elseif ($action === 'delete') {
            delete_api($endpoint);
        } else {
            echo "Invalid action. Use 'create' or 'delete'.\n";
        }
    },


    // Command-line tool for dependency integrity auditing
    'audit' => function () {
        if (php_sapi_name() !== 'cli') {
            echo "This script can only be run from the command line.\n";
            return;
        }
        ozi_audit();
    },



];
