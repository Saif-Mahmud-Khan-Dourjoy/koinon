<?php

namespace koinon\core_infrastructure\models;

use koinon\includes\Filesystem;
use mysqli_ext;
use mysqli_result;

class FileManagerModel
{
    /**
     * @param array{
     *   baseurl: string,
     *   upload_dir: string,
     *   max_filesize: int
     * } $config
     * @param array<int, string> $filerights
     */
    public function __construct(
        protected mysqli_ext $db,
        protected Filesystem     $filesystem,
        protected array      $config,
        protected int        $time,
        protected array      $filerights
    ) {

    }

    /**
     * @return array<int, string>
     */
    public function getFileRights(): array
    {
        return $this->filerights;
    }

    public function createFolder(string $mydir): string
    {
        if ($this->filesystem->createDirectory($mydir)) {
            return vars('folder_created');
        } else {
            return vars('error_folder_created') . ': ' . $mydir;
        }
    }

    /**
     * @param string $mydir
     * @param array<string, array<string,string|int>> $request
     * @param array<string, array<string, string|int>> $files
     * @return string
     */
    public function uploadFile(string $mydir, array $request, array $files): string
    {
        if (empty($request['db']['filename']) ||
            empty($request['db']['filedescription']) ||
            !isset($request['db']['myfilerights']) ||
            !array_key_exists($request['db']['myfilerights'], $this->filerights)
        ) {
            return vars('fill_fields');
        }

        $allowedExts = ["doc", "docx", "pdf", "xls", "xlsx", "pptx", "ppt", "jpeg", "jpg", "png"];
        $allowedMime = ["image/jpeg", "image/jpg", "image/pjpeg", "image/x-png", "image/png", "application/msexcel", "application/msword", "application/pdf", "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet", "application/vnd.openxmlformats-officedocument.wordprocessingml.document", "application/vnd.openxmlformats-officedocument.presentationml.presentation"];

        $file = $files['file'];
        $temp = explode(".", (string)$file["name"]);
        $extension = strtolower(end($temp));

        if (!in_array($file["type"], $allowedMime) ||
            $file["size"] >= $this->config['max_filesize'] ||
            !in_array($extension, $allowedExts)
        ) {
            return vars('invalid_file_type');
        }

        if ($file["error"] > 0) {
            return vars('up_error') . '.';
        }

        $filename = gen_code(30) . '.' . $extension;
        while (file_exists($this->config['upload_dir'] . '/' . $mydir . '/' . $filename)) {
            $filename = gen_code(30) . '.' . $extension;
        }

        $file_title = str_replace(['.', ',', ';', '!'], '', (string)$request['db']['filename']);

        $check_filename = $this->db->execute_query("SELECT * FROM filemanager__files WHERE title=?", [$file_title]);

        if ($check_filename instanceof mysqli_result && $check_filename->num_rows > 0) {
            return 'Dateiname bereits vergeben!';
        }

        move_uploaded_file((string)$file["tmp_name"], $this->config['upload_dir'] . '/' . $mydir . '/' . $filename);

        $upload_query = "INSERT INTO filemanager__files
            (user_id, foldername, filename, mime, extension, title, description, rights, timestamp)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $this->db->execute_query($upload_query, [
            $request['sess']['user_id'],
            $mydir . '/',
            $filename,
            $file["type"],
            $extension,
            $file_title,
            $request['db']['filedescription'],
            $request['db']['myfilerights'],
            $this->time
        ]);

        return vars('uploaded') . '.';
    }

    /**
     * @return array<string>
     */
    public function getSubdirectories(string $mydir): array
    {
        return $this->filesystem->listDirectory($mydir);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getFilesInFolder(string $mydir): array
    {
        $result = $this->db->execute_query("SELECT * FROM filemanager__files WHERE foldername=? AND active ORDER BY title", [$mydir]);

        if (!($result instanceof mysqli_result)) {
            return [];
        }
        return $result->fetch_all(MYSQLI_ASSOC);

    }

    /**
     * @return array{
     *   baseurl: string,
     *   upload_dir: string,
     *   max_filesize: int
     * }
     */
    public function getConfig(): array
    {
        return $this->config;
    }

    public function getDb(): mysqli_ext
    {
        return $this->db;
    }

    public function deleteFolder(string $mydir): string
    {
        if ($this->filesystem->deleteDirectory($mydir)) {
            return $mydir . ' erfolgreich gelöscht!';
        } else {
            return $mydir . ' nicht gelöscht! Ordner ist nicht leer!';
        }
    }

    public function deleteFile(string $mydir, string $myfolder): string
    {
        $parts = explode('/', $mydir);
        $filename = end($parts);

        $result = vars('not_deleted');

        $check_qry = "SELECT * FROM filemanager__files WHERE active = 1 AND filename=? AND foldername=?";
        $check = $this->db->execute_query($check_qry, [$filename, $myfolder]);

        if ($check instanceof mysqli_result && $check->num_rows == 1) {
            $del_query = "UPDATE filemanager__files SET active=0 WHERE filename=? AND foldername=?";
            $this->db->execute_query($del_query, [$filename, $myfolder]);

            if ($this->filesystem->deleteFile($mydir)) {
                $result = vars('file_deleted');
            }
        }

        return $result;
    }

    public function editFolder(string $oldPath, string $parentPath, string $newName): bool
    {
        return $this->filesystem->renameDirectory($oldPath . '/', $parentPath . '/' . $newName . '/');
    }

    /**
     * @return array<string, scalar|null>|null
     */
    public function getFileData(string $filename, string $folder): ?array
    {
        $query = "SELECT * FROM filemanager__files WHERE active AND filename=? AND foldername=?";
        $result = $this->db->execute_query($query, [$filename, $folder]);
        if (!($result instanceof mysqli_result)) {
            return null;
        }
        $data = $result->fetch_assoc();
        return is_array($data) ? $data : null;
    }

    public function updateFile(string $filename, string $folder, string $title, string $desc, string $rights): bool
    {
        $query = "UPDATE filemanager__files 
              SET title=?, description=?, rights=? 
              WHERE active = 1 AND filename=? AND foldername=?";
        return (bool)$this->db->execute_query($query, [$title, $desc, $rights, $filename, $folder]);
    }


}
