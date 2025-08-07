<?php
define('CLI_SCRIPT', true);

require_once(__DIR__ . '/../../../config.php');
require_once($CFG->dirroot . '/local/gdrivebackup/classes/helper/drive_helper.php');

use local_gdrivebackup\helper\drive_helper;

$folderId = get_config('local_gdrivebackup', 'folderid');
if (!$folderId) {
    echo "Folder ID not configured.\n";
    exit(1);
}

$client = drive_helper::getClient();
$service = new Google_Service_Drive($client);

$response = $service->files->listFiles([
    'q' => "'$folderId' in parents and trashed = false",
    'orderBy' => 'createdTime desc',
    'fields' => 'files(id, name, createdTime)'
]);

$files = $response->getFiles();

if (count($files) === 0) {
    echo "No backups found.\n";
    exit(0);
}

echo "️Latest Google Drive Backups:\n\n";
foreach ($files as $file) {
    $id = $file->getId();
    $name = $file->getName();
    $created = date('Y-m-d H:i:s', strtotime($file->getCreatedTime()));
    echo "📁 $name | 🆔 $id | 📅 $created\n";
}
