<?php
// config/paths.php

// Define the base path for the application
// This assumes that the project is located at /sistem_informasi_manajemen_penelitian/sim-ppm/
$script_name = $_SERVER['SCRIPT_NAME'];
$base_url = dirname(dirname($script_name)); // Go up two levels to get the base

// If we're at the root level, the base_url might be just "/"
if ($base_url === '/' || $base_url === '.') {
    $base_url = '';
}

// Ensure the base_url starts with / if not empty and doesn't end with /
if ($base_url !== '' && $base_url[0] !== '/') {
    $base_url = '/' . $base_url;
}
$base_url = rtrim($base_url, '/');

// Define base path for includes (relative to each file)
$script_parts = explode('/', ltrim($_SERVER['SCRIPT_NAME'], '/'));
$levels_deep = count($script_parts) - 1; // How many levels from root
$include_base = str_repeat('../', $levels_deep - 1); // -1 because we want to go back to common root

// Ensure include_base ends with slash
$include_base = rtrim($include_base, '/') . '/';

// Define constants
define('BASE_URL', $base_url);
define('INCLUDE_BASE', $include_base);

// For static assets like CSS and JS, use relative path from each file
$asset_levels = $levels_deep - 1; // How many levels back to get to sim-ppm root
$asset_base = str_repeat('../', $asset_levels);
$asset_base = rtrim($asset_base, '/') . '/';

define('ASSET_BASE', $asset_base);
?>