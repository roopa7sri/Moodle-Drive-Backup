<?php
namespace local_gdrivebackup\helper;

class backup_helper {
    public static function create_backup() {
        global $CFG;

        $timestamp = date('Ymd_His');
        $tempdir = "/tmp/moodle_backup_temp_{$timestamp}";
        $backupFile = "/tmp/moodle_backup_{$timestamp}.tar.gz";

        // Create temp structure
        mkdir($tempdir . '/html', 0777, true);
        mkdir($tempdir . '/moodledata', 0777, true);

        // 1. Copy Moodle code
        exec("cp -r /var/www/html/* {$tempdir}/html/");

        // 2. Copy moodledata
        exec("cp -r {$CFG->dataroot}/* {$tempdir}/moodledata/");

        // 3. Dump database
        $db = $CFG->dbname;
        $user = $CFG->dbuser;
        $pass = $CFG->dbpass;
        $host = $CFG->dbhost;
        putenv("MYSQL_PWD=$pass");
        exec("mysqldump -h $host -u $user $db > {$tempdir}/db.sql");

        // 4. Create tar.gz
        exec("tar -czf $backupFile -C $tempdir .");

        // 5. Cleanup temp directory
        exec("rm -rf $tempdir");

        return $backupFile;
    }
}
