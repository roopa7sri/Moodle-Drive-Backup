<?php
define('CLI_SCRIPT', true);

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
ini_set('log_errors', 1);
ini_set('error_log', '/tmp/test_debug.log');

error_log("Test script started...");

require_once(__DIR__.'/../../../config.php');

error_log("Config loaded successfully!");

echo "If you see this, config.php worked.\n";
