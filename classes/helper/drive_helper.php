<?php
namespace local_gdrivebackup\helper;

use context_system;
use moodle_exception;

defined('MOODLE_INTERNAL') || die();

class drive_helper {
    public static function getClient() {
   global $CFG, $OUTPUT;
        require_once($CFG->dirroot . '/vendor/autoload.php');
        $fs = get_file_storage();
        $context = \context_system::instance();
        $files = $fs->get_area_files($context->id, 'local_gdrivebackup', 'credentialsfile', 0, 'itemid, filepath, filename', false);
        if (!$files) {
            throw new \moodle_exception('Google credentials file not uploaded.');
        }


        $tempfilepath = $CFG->tempdir . '/gdrive_credentials.json';
reset($files)->copy_content_to($tempfilepath);


      

        // 🔁 Check if credentials file has changed
        $hash = sha1_file($tempfilepath);
        $oldhash = get_config('local_gdrivebackup', 'credshash');
        if ($hash !== $oldhash) {
            unset_config('accesstoken', 'local_gdrivebackup');
            set_config('credshash', $hash, 'local_gdrivebackup');
        }

        // ✅ Initialize client
        $client = new \Google_Client();
        $client->setAuthConfig($tempfilepath);
        $client->addScope(\Google_Service_Drive::DRIVE);
        $client->setAccessType('offline');
        $client->setPrompt('select_account consent');
        $client->setRedirectUri($CFG->wwwroot . '/local/gdrivebackup/index.php');

        $token = get_config('local_gdrivebackup', 'accesstoken');
      
        if ($token) {
           $client->setAccessToken(json_decode($token, true));
            try {
                $oauth2 = new \Google_Service_Oauth2($client);
            } catch (\Exception $e) {
                unset_config('accesstoken', 'local_gdrivebackup');
                throw new \moodle_exception("Access token invalid. Please reconnect Google Drive.");
            }
        }
              
        // 🔄 Refresh if expired
        if ($client->isAccessTokenExpired()) {
            if ($client->getRefreshToken()) {
                $client->fetchAccessTokenWithRefreshToken($client->getRefreshToken());
                set_config('accesstoken', json_encode($client->getAccessToken()), 'local_gdrivebackup');
            } else {
                unset_config('accesstoken', 'local_gdrivebackup');
                throw new \moodle_exception("Access token expired. Please reconnect Google Drive.");
            }
        }
        return $client;
    }

    public static function upload($file, $folderId) {
        try {
            $client = self::getClient();
            $service = new \Google_Service_Drive($client);

            $fileMetadata = new \Google_Service_Drive_DriveFile([
                'name' => basename($file),
                'parents' => [$folderId]
            ]);

            $content = file_get_contents($file);
            $driveFile = $service->files->create($fileMetadata, [
                'data' => $content,
                'uploadType' => 'multipart',
                'fields' => 'id'
            ]);

            return $driveFile->id;
        } catch (\Exception $e) {
            mtrace("Upload failed: " . $e->getMessage());
            return null;
        }
    }

    public static function download($fileId, $destPath) {
        $client = self::getClient();
        $service = new \Google_Service_Drive($client);

        try {
            $response = $service->files->get($fileId, ['alt' => 'media']);
            file_put_contents($destPath, $response->getBody()->getContents());
        } catch (\Exception $e) {
            echo "Download failed: " . $e->getMessage();
        }
    }

    public static function get_latest_file_id() {
        $client = self::getClient();
        $service = new \Google_Service_Drive($client);
        $folderId = get_config('local_gdrivebackup', 'folderid');

        $response = $service->files->listFiles([
            'q' => "'$folderId' in parents and trashed = false",
            'orderBy' => 'createdTime desc',
            'pageSize' => 1,
            'fields' => 'files(id, name, createdTime)'
        ]);

        $files = $response->getFiles();
        if (count($files) === 0) {
            return null;
        }

        return $files[0]->getId();
    }
}
