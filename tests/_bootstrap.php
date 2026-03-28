<?php

declare(strict_types=1);

/**
 * Codeception bootstrap file.
 *
 * For unit tests this file only needs to set up the autoloader.
 * For integration tests a full Craft CMS bootstrap is required — see the
 * DDEV/local environment setup section in README.md.
 *
 * When running inside a full Craft project (e.g. via DDEV), set the
 * CRAFT_TESTS_PATH environment variable to point to the Craft project root.
 */

$craftProjectRoot = getenv('CRAFT_TESTS_PATH') ?: __DIR__ . '/../vendor/craftcms/craft';

// Attempt to bootstrap Craft when a full project root is available
if (is_file($craftProjectRoot . '/bootstrap.php')) {
    define('CRAFT_BASE_PATH', $craftProjectRoot);
    define('CRAFT_VENDOR_PATH', $craftProjectRoot . '/vendor');

    require_once $craftProjectRoot . '/vendor/autoload.php';

    // Craft application bootstrap (web or console — use console for tests)
    define('CRAFT_ENVIRONMENT', 'testing');

    /** @noinspection PhpIncludeInspection */
    require_once $craftProjectRoot . '/bootstrap.php';
} else {
    // Unit-test only: just load Composer autoloader
    require_once __DIR__ . '/../vendor/autoload.php';
}
