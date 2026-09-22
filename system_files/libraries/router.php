<?php

/**
 * Resolve a single pretty-URL segment to a safe route name.
 * Only letters, numbers, underscore and dash survive; dots, slashes and
 * control characters are stripped so "screens/../../" can never escape.
 */
function sanitize_screen_name(string $name): string
{
    if (str_contains($name, "\0")) {
        return '';
    }
    return preg_replace('/[^a-zA-Z0-9_\-]/', '', $name);
}

function ScreenRouter()
{
  // Support for Pretty URLs
  $requestUri = $_SERVER['REQUEST_URI'];
  $baseDir = dirname($_SERVER['SCRIPT_NAME']);

  // Remove baseDir from the start of the requestUri
  if ($baseDir !== "/" && strpos($requestUri, $baseDir) === 0) {
    $path = substr($requestUri, strlen($baseDir));
  } else {
    $path = $requestUri;
  }

  $path = trim(explode('?', $path)[0], '/');
  $urlParts = explode('/', $path);

  // If path is empty, default to homepage or use ?s= query param
  if (empty($path)) {
    if (isset($_GET['s'])) {
      $screenName = $_GET['s'];
    } else {
      homepage();
      return;
    }
  } else {
    $screenName = array_shift($urlParts);
    // Populate $_GET with remaining path parts as key/value pairs
    for ($i = 0; $i < count($urlParts); $i += 2) {
      if (isset($urlParts[$i]) && isset($urlParts[$i + 1])) {
        $_GET[$urlParts[$i]] = $urlParts[$i + 1];
      }
    }
  }

  // Sanitize the target and resolve it against real Screens entries only.
  $screen = sanitize_screen_name((string)$screenName);

  if (!empty($screen) && preg_match('/^[a-zA-Z0-9_\-]+$/', $screen) === 1) {
    $candidate = __DIR__ . "/../../screens/" . $screen;
    $screensRoot = realpath(__DIR__ . "/../../screens");
    $resolved = realpath($candidate);

    if ($screensRoot !== false && $resolved !== false &&
        str_starts_with($resolved, $screensRoot . DIRECTORY_SEPARATOR) &&
        is_file($resolved)) {
      require $resolved;
      return;
    }
  }

  http_response_code(404);
  if (file_exists("screens/404")) {
    require "screens/404";
  } else {
    echo '
      <div style="min-height: 100vh;" class="page-wrap d-flex flex-row align-items-center">
        <div class="container">
          <div class="row justify-content-center">
            <div class="col-md-12 text-center">
              <span class="display-1 d-block">404</span>
              <div class="mb-4 lead">The page you are looking for was not found.</div>
              <a href="./" class="btn btn-link">Back to Home</a>
            </div>
          </div>
        </div>';
  }
}
