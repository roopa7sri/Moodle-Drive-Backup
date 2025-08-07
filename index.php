<?php
require_once('../../config.php');
require_once($CFG->dirroot . '/vendor/autoload.php');

require_login();
use local_gdrivebackup\helper\drive_helper;

$context = context_system::instance();
$PAGE->set_context($context);
$PAGE->set_pagelayout('admin');
$PAGE->set_url(new moodle_url('/local/gdrivebackup/index.php'));
$PAGE->set_title('Google Drive Backup');
$PAGE->set_heading('Google Drive Backup');

// Handle forced auth when new credentials uploaded
if (optional_param('forceauth', 0, PARAM_INT)) {
    $fs = get_file_storage();
    $files = $fs->get_area_files($context->id, 'local_gdrivebackup', 'credentialsfile', 0, 'itemid, filepath, filename', false);
    if ($files) {
        $tempfilepath = $CFG->tempdir . '/gdrive_credentials.json';
        reset($files)->copy_content_to($tempfilepath);

        $client = new Google_Client();
        $client->setAuthConfig($tempfilepath);
        $client->addScope(Google_Service_Drive::DRIVE);
        $client->setAccessType('offline');
        $client->setRedirectUri($CFG->wwwroot . '/local/gdrivebackup/index.php');
        $authUrl = $client->createAuthUrl();
        redirect($authUrl);
    } else {
        echo $OUTPUT->notification("Please upload credentials.json first.", 'notifyproblem');
    }
}

// Handle Google OAuth callback
if (isset($_GET['code'])) {
    $fs = get_file_storage();
    $files = $fs->get_area_files($context->id, 'local_gdrivebackup', 'credentialsfile', 0, 'itemid, filepath, filename', false);
    if (!$files) {
        print_error('Please upload credentials.json in plugin settings first.');
    }
    $tempfilepath = $CFG->tempdir . '/gdrive_credentials.json';
    reset($files)->copy_content_to($tempfilepath);

    $client = new Google_Client();
    $client->setAuthConfig($tempfilepath);
    $client->addScope(Google_Service_Drive::DRIVE);
    $client->setAccessType('offline');
    $client->setRedirectUri($CFG->wwwroot . '/local/gdrivebackup/index.php');

    $token = $client->fetchAccessTokenWithAuthCode($_GET['code']);
    if (!empty($token['error'])) {
        print_error('OAuth Token Error: ' . $token['error']);
    }
    set_config('accesstoken', json_encode($token), 'local_gdrivebackup');
    redirect(new moodle_url('/local/gdrivebackup/index.php', ['authsuccess' => 1]));
}

// Auto redirect if credentials uploaded and new

echo $OUTPUT->header();

// if (optional_param('authsuccess', '', PARAM_INT)) {
//     $token = get_config('local_gdrivebackup', 'accesstoken');
//     if ($token) {
//          echo $OUTPUT->notification("✅ Google Drive authorized successfully.", 'notifysuccess');
//         echo $OUTPUT->notification("✅ Access token is successfully retrieved.", 'notifysuccess');
//     } else {
//         echo $OUTPUT->notification("⚠ Access token is missing.", 'notifyproblem');
//     }
    
// }


$statusmsg = optional_param('statusmsg', '', PARAM_TEXT);
if ($statusmsg === 'success') {
    echo $OUTPUT->notification("Backup completed successfully.", 'notifysuccess');
} else if ($statusmsg === 'fail') {
    echo $OUTPUT->notification("Backup failed. See log below.", 'notifyproblem');
    if (file_exists('/tmp/gdrivebackup_manual.log')) {
        echo "<pre style='background:#f8f9fa; padding:10px; border:1px solid #ccc; max-height:400px; overflow:auto;'>";
        echo htmlentities(file_get_contents('/tmp/gdrivebackup_manual.log'));
        echo "</pre>";
    }
} else if ($statusmsg === 'restoresuccess') {
    echo $OUTPUT->notification("Backup restored from selected file.", 'notifysuccess');
}

$folderid = get_config('local_gdrivebackup', 'folderid');
if (!$folderid) {
    echo $OUTPUT->notification("Google Drive Folder ID is not configured. Please set it in plugin settings.", 'notifyproblem');
    echo $OUTPUT->footer();
    exit;
}

echo html_writer::start_div('container-fluid mt-4');

// Backup Card
echo html_writer::start_div('card mb-4 shadow-sm');
echo html_writer::div('Run a Manual Backup', 'card-header h6 text-muted');
echo html_writer::start_div('card-body');
echo "<form method='post'>";
echo "<input type='submit' name='backupnow' value='Run Backup Now' class='btn btn-primary'>";
echo "</form>";
echo html_writer::end_div();
echo html_writer::end_div();

// Handle manual backup
if (optional_param('backupnow', false, PARAM_BOOL)) {
    $logfile = '/tmp/gdrivebackup_manual.log';
    $cmd = "sudo -u www-data /usr/bin/php {$CFG->dirroot}/local/gdrivebackup/cli/perform_backup.php > $logfile 2>&1";
    exec($cmd, $output, $status);
    $statusmsg = ($status === 0) ? 'success' : 'fail';
    redirect(new moodle_url('/local/gdrivebackup/index.php', ['statusmsg' => $statusmsg]));
}

// Restore Card
try {
    $client = drive_helper::getClient();
    $service = new Google_Service_Drive($client);
    $response = $service->files->listFiles([
        'q' => "'$folderid' in parents and trashed = false",
        'orderBy' => 'createdTime desc',
        'fields' => 'files(id, name, createdTime)',
    ]);
   
    $files = $response->getFiles();
    
    echo html_writer::start_div('card shadow-sm');
    echo html_writer::div('Restore from Google Drive Backup', 'card-header h6 text-muted');
    echo html_writer::start_div('card-body');

    if (count($files) === 0) {
        echo $OUTPUT->notification("No backups found in Google Drive.", 'notifyinfo');
    } else {
        echo "<form method='get' action='restore_via_web.php'>";
        echo "<div class='form-group mb-3'>";
        echo "<label for='fileid' class='form-label'><strong>Select Backup File</strong></label>";
        echo "<select name='id' id='fileid' class='form-control'>";
        foreach ($files as $file) {
            $name = $file->getName();
            $time = date('Y-m-d H:i:s', strtotime($file->getCreatedTime()));
            $id = $file->getId();
            echo "<option value='$id'>$name ($time)</option>";
        }
        echo "</select>";
        echo "</div>";
        echo "<div class='text-end'>";
        echo "<button type='submit' name='restore' class='btn btn-primary'>Restore Selected Backup</button>";
        echo "</div>";
        echo "</form>";
    }

    echo html_writer::end_div();
    echo html_writer::end_div();
} catch (Exception $e) {
    unset_config('accesstoken', 'local_gdrivebackup');
    echo $OUTPUT->notification("Access token no longer valid with the current credentials. Please reconnect Google Drive.", 'notifyproblem');

  
}

echo html_writer::end_div();
echo $OUTPUT->footer();
