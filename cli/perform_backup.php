<?php
define('CLI_SCRIPT', true);

require_once(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');

use local_gdrivebackup\helper\backup_helper;
use local_gdrivebackup\helper\drive_helper;

try {
    mtrace("Starting backup process...");

    $folderId = get_config('local_gdrivebackup', 'folderid');
    if (empty($folderId)) {
        throw new Exception("Google Drive Folder ID is not set in plugin settings.");
    }

    $backupFile = backup_helper::create_backup();
    mtrace("Backup created at $backupFile");

    // 🔼 Start upload step
    mtrace("Uploading backup to Google Drive folder: $folderId");
    $fileId = drive_helper::upload($backupFile, $folderId);

    if ($fileId) {
        mtrace("Backup uploaded to Google Drive with file ID: $fileId");
    } else {
        mtrace("Upload failed. No file ID returned.");
    }

    // 🧹 Delete temporary file
    unlink($backupFile);
    mtrace("Temporary file deleted: $backupFile");

    mtrace("Backup completed successfully!");

} catch (Exception $e) {
    mtrace("Exception: " . $e->getMessage());
}
