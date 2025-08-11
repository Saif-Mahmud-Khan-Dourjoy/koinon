<?php

namespace koinon\includes;

class Filesystem
{
    public function __construct(public $basedir)
    {
    }

    public function showExplorer($myDir = ''): string
    {
        $listDir = $this->listDirectory($myDir);

        $html = '<div id="filemanager">';
        $html .= '<table class="table table-bordered">';
        $html .= '<tr><th>' . vars('folder') . '</th><th id="path">-</th></tr>';
        $html .= '<tr><td style="width:300px;vertical-align: top;">';
        $html .= '<div id="foldertree">';


        // Parent folder creation area
        $html .= '<div id="create_parent_area">';
        $html .= '<button id="create_folder_btn" class="btn btn-primary" data-url="' . $myDir . '"><span class="glyphicon glyphicon-folder-open" aria-hidden="true" style="margin-right: 5px;"></span>' . vars('ordner_erstellen') . '</button>';
        $html .= '</div>'; // End of create_parent_area

        // Only render folder list if the directory is not empty
        if (!empty($listDir)) {
            foreach ($listDir as $dir) {
                $html .= '<div id="' . $dir . '" class="foldertree_element"><a style="cursor: pointer;"><span class="folder_open" data-url="' . $dir . '">
                      <span class="glyphicon glyphicon-menu-right" aria-hidden="true"></span></span> 
                      <span class="folder_show_content" data-url="' . $dir . '" data-foldername="' . $dir . '">
                      <span class="glyphicon glyphicon-folder-close" aria-hidden="true"></span> ' . $dir . '</span></a></div>';
                $html .= '<div id="explorer_' . $dir . '"></div>';
            }
        }

        $html .= '</div>';
        $html .= '</td>';
        $html .= '<td style="vertical-align: top;padding:0 0 20px 0;">';
        $html .= '<div id="filemanager_content"></div>';
        $html .= '</td></tr>';
        $html .= '</table>';
        $html .= '</div>';

        return $html;
    }

    public function createDirectory($path): bool
    {
        $success = false;
        if (!file_exists($this->basedir . $path)) {
            if (mkdir($this->basedir . $path, 0777, true)) {
                $success = true;
            }
        }
        return $success;
    }


    public function renameDirectory($oldDir, $newDir): bool
    {
        $success = false;
        if (is_dir($this->basedir.$oldDir) and !empty($oldDir)) {
            $files = scandir($this->basedir.$oldDir);
            $folder_empty = true;
            foreach ($files as $file) {
                if ($file != "." and $file != "..") {
                    $folder_empty = false;
                }
            }
            if ($folder_empty) {
                if (!file_exists($this->basedir.$newDir)) {
                    if (rename($this->basedir.$oldDir, $this->basedir.$newDir)) {
                        $success = true;
                    }
                }
            }
        }
        return $success;
    }


    public function deleteDirectory($path): bool
    {
        $success = false;
        if (is_dir($this->basedir.$path) and !empty($path)) {
            $files = scandir($this->basedir.$path);
            $folder_empty = true;
            foreach ($files as $file) {
                if ($file != "." and $file != "..") {
                    $folder_empty = false;
                }
            }
            if ($folder_empty) {
                if (rmdir($this->basedir.$path)) {
                    $success = true;
                }
            }
        }
        return $success;
    }

    public function deleteFile($myFile): bool
    {
        $success = false;
        if (is_file($this->basedir.$myFile)) {
            if (unlink($this->basedir.$myFile)) {
                $success = true;
            }
        }
        return $success;
    }

    public function listDirectory($path = ''): array
    {
        $dirs = [];
        $myPath = str_replace('.', '', $path);
        $myPath = realpath($this->basedir.$myPath);
        if ($handle = opendir($myPath)) {
            while (false !== ($file = readdir($handle))) {
                if ($file != "." and $file != ".." and is_dir($myPath.'/'.$file)) {
                    $dirs[] = $file;
                }
            }
            closedir($handle);
        }
        sort($dirs);
        return $dirs;
    }

    public function fileExists($myFile): bool
    {
        $return = false;
        if (is_file($this->basedir.$myFile)) {
            $return = true;
        }
        return $return;
    }
}
