<?php
defined('MOODLE_INTERNAL') || die();

/**
 * Add link to navigation drawer for site admins (left sidebar).
 */
function local_gdrivebackup_extend_navigation(global_navigation $navigation) {
    if (is_siteadmin()) {
        $url = new moodle_url('/local/gdrivebackup/index.php');
        $navigation->add(
            get_string('pluginname', 'local_gdrivebackup'),
            $url,
            navigation_node::TYPE_CUSTOM,
            null,
            'gdrivebackup',
            new pix_icon('i/backup', '')
        );
    }
}

/**
 * Add link to Site administration > Plugins > Local plugins > Google Drive Backup Interface.
 */
function local_gdrivebackup_extends_settings_navigation(settings_navigation $settingsnav, context $context) {
    if (has_capability('moodle/site:config', context_system::instance())) {
        $pluginadmin = $settingsnav->find('localplugins', navigation_node::TYPE_CONTAINER);
        if ($pluginadmin) {
            $pluginadmin->add(
                get_string('pluginname', 'local_gdrivebackup') . ' Interface',
                new moodle_url('/local/gdrivebackup/index.php'),
                navigation_node::TYPE_SETTING,
                null,
                'local_gdrivebackup_interface',
                new pix_icon('i/backup', '')
            );
        }
    }
}

/**
 * Cleanup crontab on plugin uninstall.
 */
function xmldb_local_gdrivebackup_uninstall() {
    global $CFG;

    $command = "/usr/bin/php {$CFG->dirroot}/local/gdrivebackup/cli/perform_backup.php";

    exec('sudo crontab -l -u www-data 2>/dev/null', $lines, $code);
    if ($code === 0) {
        $filtered = array_filter($lines, function ($line) use ($command) {
            return strpos($line, $command) === false;
        });

        $temp = tempnam(sys_get_temp_dir(), 'cron');
        file_put_contents($temp, implode("\n", $filtered) . "\n");
        exec("sudo crontab -u www-data $temp");
        unlink($temp);
    }

    return true;
}
