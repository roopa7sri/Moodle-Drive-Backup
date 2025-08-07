<?php
namespace local_gdrivebackup;

defined('MOODLE_INTERNAL') || die();

require_once($GLOBALS['CFG']->libdir . '/adminlib.php');

/**
 * Custom setting to handle dynamic crontab updates when user updates backup schedule.
 */
class admin_setting_crontab extends \admin_setting_configtext {

    /**
     * Called when setting is saved. Triggers crontab update.
     */
    public function write_setting($data) {
        $result = parent::write_setting($data);
        if ($result === '') {
            $this->update_crontab($data);
        }
        return $result;
    }

    /**
     * Update www-data's crontab with the new schedule.
     */
    private function update_crontab($schedule) {
        global $CFG;

        $command = "/usr/bin/php {$CFG->dirroot}/local/gdrivebackup/cli/perform_backup.php >> /tmp/gdrivebackup_cron.log 2>&1";

        // Read existing crontab
        exec('sudo crontab -l -u www-data 2>/dev/null', $current, $code);
        if ($code !== 0) {
            $current = [];
        }

        $new = [];
        $found = false;

        foreach ($current as $line) {
            if (strpos($line, 'perform_backup.php') !== false) {
                // Replace existing line with new schedule
                $new[] = "$schedule $command";
                $found = true;
            } else {
                $new[] = $line;
            }
        }

        if (!$found) {
            // No existing entry, add it
            $new[] = "$schedule $command";
        }

        // Write to temporary file and apply crontab
        $tempfile = tempnam(sys_get_temp_dir(), 'cron');
        file_put_contents($tempfile, implode("\n", $new) . "\n");
        exec("sudo crontab -u www-data $tempfile");
        unlink($tempfile);
    }
}
