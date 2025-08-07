<?php
require_once(__DIR__.'/../../config.php');
require_login();
require_capability('moodle/site:config', context_system::instance());

$fid = required_param('id', PARAM_TEXT);

// Escape for shell safety
$fid = escapeshellarg($fid);
exec("php {$CFG->dirroot}/local/gdrivebackup/cli/restore_backup.php $fid", $output, $status);

// Optional: show feedback
if ($status === 0) {
    redirect(new moodle_url('/local/gdrivebackup/index.php', ['statusmsg' => 'restoresuccess']));
} else {
    echo $OUTPUT->header();
    echo $OUTPUT->notification("Restore failed. Output below:", 'notifyproblem');
    echo "<pre>" . implode("\n", $output) . "</pre>";
    echo $OUTPUT->footer();
}
