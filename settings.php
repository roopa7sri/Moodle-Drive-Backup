<?php
defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/local/gdrivebackup/classes/admin_setting_crontab.php');

if ($hassiteconfig) {
    // ➤ Create settings page
    $settings = new admin_settingpage('local_gdrivebackup', get_string('pluginname', 'local_gdrivebackup'));

    // ➤ Upload credentials.json with auto-token reset (custom callback via pluginfile.php optional)
    $settings->add(new admin_setting_configstoredfile(
        'local_gdrivebackup/credentialsfile',
        'Google API Credentials (credentials.json)',
        'Upload your Google Cloud OAuth credentials.json file here. Uploading a new file will automatically require re-authentication.',
        'credentialsfile'
    ));

    // ➤ Google Drive Folder ID
    $settings->add(new admin_setting_configtext(
        'local_gdrivebackup/folderid',
        get_string('folderid', 'local_gdrivebackup'),
        get_string('folderid_desc', 'local_gdrivebackup'),
        '',
        PARAM_TEXT
    ));

    // ➤ Cron schedule for automated backup
    $settings->add(new \local_gdrivebackup\admin_setting_crontab(
        'local_gdrivebackup/schedule',
        get_string('schedule', 'local_gdrivebackup'),
        get_string('schedule_desc', 'local_gdrivebackup'),
        '0 1 * * 0' // Every Sunday 1 AM
    ));

// ➤ Reconnect to Google Drive button inline with settings
$reconnecturl = new moodle_url('/local/gdrivebackup/index.php', ['forceauth' => 1]);
$reconnectlink = html_writer::link($reconnecturl, 'Click here to Google Drive', ['class' => 'btn btn-success']);
$settings->add(new admin_setting_configempty(
    'local_gdrivebackup/reauth',
    'Reconnect to Google Drive',
    $reconnectlink
));

    // ➤ Add the page to plugin settings
    $ADMIN->add('localplugins', $settings);

    // ➤ Add external link to interface
    $ADMIN->add('localplugins', new admin_externalpage(
        'local_gdrivebackup_interface',
        get_string('backupinterface', 'local_gdrivebackup'),
        new moodle_url('/local/gdrivebackup/index.php'),
        'moodle/site:config'
    ));
}
