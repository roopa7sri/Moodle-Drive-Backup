<?php
namespace local_gdrivebackup\task;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/local/gdrivebackup/classes/helper/backup_helper.php');

class backup_task extends \core\task\scheduled_task {
    public function get_name() {
        return get_string('pluginname', 'local_gdrivebackup');
    }

    public function execute() {
        global $CFG;

        $folderid = get_config('local_gdrivebackup', 'folderid');
        if (!$folderid) {
            mtrace("Google Drive Folder ID not set.");
            return;
        }

        $backupfile = \local_gdrivebackup\helper\backup_helper::create_backup();
        $fileid = \local_gdrivebackup\helper\drive_helper::upload($backupfile, $folderid);
        mtrace("Backup uploaded: $fileid");
    }

}
