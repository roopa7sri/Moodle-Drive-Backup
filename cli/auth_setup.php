<?php
define('CLI_SCRIPT', true);

require_once(__DIR__ . '/../../../config.php');
require_once($CFG->dirroot . '/vendor/autoload.php');

$client = new Google_Client();
$client->setAuthConfig($CFG->dirroot . '/local/gdrivebackup/classes/credentials/credentials.json');
$client->addScope(Google_Service_Drive::DRIVE);
$client->setAccessType('offline');
$client->setPrompt('consent');

$authUrl = $client->createAuthUrl();
echo "Open this URL in your browser:\n$authUrl\n";
echo "Paste the authorization code here: ";
$authCode = trim(fgets(STDIN));

$accessToken = $client->fetchAccessTokenWithAuthCode($authCode);

if (isset($accessToken['error'])) {
    echo "Error: " . $accessToken['error_description'] . "\n";
    exit(1);
}

// Save token in config
set_config('accesstoken', json_encode($accessToken), 'local_gdrivebackup');
echo "Access token saved successfully.\n";
