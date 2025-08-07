<?php
define('CLI_SCRIPT', true);
require_once(__DIR__ . '/../../../config.php');
require_once($CFG->dirroot . '/local/gdrivebackup/classes/helper/drive_helper.php');

use local_gdrivebackup\helper\drive_helper;

// Get file ID from CLI arguments
if ($argc >= 2) {
    $fileId = $argv[1];
} else {
    echo "No file ID passed. Attempting to fetch latest backup...\n";
    $fileId = drive_helper::get_latest_file_id();
    if (!$fileId) {
        echo "No backups found in Google Drive.\n";
        exit(1);
    }
    echo "Latest backup selected: $fileId\n";
}

$tempDir = sys_get_temp_dir() . '/moodle_restore_' . time();
mkdir($tempDir, 0777, true);

// Download the backup file
$backupPath = $tempDir . '/backup.tar.gz';
drive_helper::download($fileId, $backupPath);

// Extract it
exec("tar -xzf $backupPath -C $tempDir");

// Restore moodledata
if (is_dir("$tempDir/moodledata")) {
    exec("cp -r $tempDir/moodledata/* {$CFG->dataroot}/");
    echo "moodledata restored.\n";
} else {
    echo " moodledata folder missing in backup.\n";
}

// Restore Moodle code
//if (is_dir("$tempDir/html")) {
  //  exec("cp -r $tempDir/html/* /var/www/html/");
    //echo "✅ Moodle code restored.\n";
//} else {
  //  echo "⚠️ html folder missing in backup.\n";
//}

// Restore database
$db = $CFG->dbname;
$user = $CFG->dbuser;
$pass = $CFG->dbpass;
$host = $CFG->dbhost;

if (file_exists("$tempDir/db.sql")) {
    putenv("MYSQL_PWD=$pass");
    exec("mysql -h $host -u $user $db < $tempDir/db.sql");
    echo "Database restored.\n";
} else {
    echo "db.sql not found in backup.\n";
}

echo "Restore completed.\n";

