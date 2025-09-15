<?php

/**
 * PHPUnit bootstrap file for WP Users Table plugin tests
 */

declare(strict_types=1);

// Load Composer autoloader
if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
    require_once __DIR__ . '/../vendor/autoload.php';
}

if (file_exists(__DIR__ . '/TestConfig.php')) {
    require_once __DIR__ . '/TestConfig.php';
}
// Load Brain Monkey
if (function_exists('Brain\Monkey\setUp')) {
    // Brain Monkey will be set up in individual test classes
}
