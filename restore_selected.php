<?php
require_once('../../config.php');
require_login();
global $CFG;

require_once($CFG->dirroot . '/local/gdrivebackup/classes/helper/drive_helper.php');
use local_gdrivebackup\helper\drive_helper;

$fileid = required_param('fileid', PARAM_TEXT);

$tempdir = sys_get_temp_dir() . '/moodle_restore_' . time();
mkdir($tempdir, 0777, true);

$filepath = $tempdir . '/backup.tar.gz';
drive_helper::download($fileid, $filepath);
exec("tar -xzf " . escapeshellarg($filepath) . " -C " . escapeshellarg($tempdir));

// Restore moodledata
exec("sudo cp -r " . escapeshellarg("$tempdir/moodledata/") . "* " . escapeshellarg($CFG->dataroot) . "/");

// Restore Moodle code
exec("sudo cp -r " . escapeshellarg("$tempdir/html/") . "* /var/www/html/");

// Restore DB
$cmd = sprintf(
    "mysql -h %s -u %s -p%s %s < %s",
    $CFG->dbhost,
    $CFG->dbuser,
    $CFG->dbpass,
    $CFG->dbname,
    escapeshellarg("$tempdir/db.sql")
);
exec($cmd);

// Done
redirect(new moodle_url('/local/gdrivebackup/index.php', ['statusmsg' => 'restoresuccess']));
