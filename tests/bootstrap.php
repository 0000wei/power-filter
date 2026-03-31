<?php
/**
 * PHPUnit Test Bootstrap
 */

// Define test constants
define('POWER_FILTER_VERSION', '1.0.0');
define('POWER_FILTER_FILE', dirname(__DIR__) . '/power-filter.php');
define('POWER_FILTER_PATH', dirname(__DIR__) . '/');
define('POWER_FILTER_URL', 'http://example.com/wp-content/plugins/power-filter/');
define('POWER_FILTER_BASENAME', 'power-filter/power-filter.php');

// Load WordPress test functions
$_tests_dir = getenv('WP_TESTS_DIR');
if (!$_tests_dir) {
    $_tests_dir = '/tmp/wordpress-tests-lib';
}

require_once $_tests_dir . '/includes/functions.php';

/**
 * Manually load the plugin
 */
tests_add_filter('muplugins_loaded', function() {
    require dirname(__DIR__) . '/power-filter.php';
});

// Start up the WP testing environment
require $_tests_dir . '/includes/bootstrap.php';
