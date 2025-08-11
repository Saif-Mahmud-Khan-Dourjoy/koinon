<?php

namespace koinon\core_infrastructure\controllers;

use koinon\core_infrastructure\models\FileManagerModel;
use koinon\core_infrastructure\views\FileManagerView;
use koinon\includes\Filesystem;

class FileManagerController
{
    public function __construct(
        protected FileManagerModel $model,
        protected FileManagerView $view,
        protected string $url_lang,
        protected string $url,
        protected Filesystem $Filesys
    ) {
    }

    /**
     * @param array<string, array<string,string|int>> $request
     * @return void
     */
    public function handleRequest(array $request): void
    {
        if (isset($request['db']['create_element'])) {
            $this->create_element($request);
        } elseif (isset($request['db']['show_folder'])) {
            $this->show_folder($request);
        } elseif (isset($request['db']['update_path'])) {
            $this->update_path($request);
        } elseif (isset($request['db']['update_folders'])) {
            $this->update_folders($request);
        } elseif (isset($request['db']['delete_element'])) {
            $this->delete_element($request);
        } elseif (isset($request['db']['edit_element'])) {
            $this->edit_element($request);
        } else {
            $this->defaultView(); // legacy JS + default render
        }
    }

    /**
     * @param array<string, array<string,string|int>> $request
     */
    private function create_element(array $request): void
    {
        $jsdir = $request['get']['target'];
        $mydir = str_replace('__', '/', (string)$jsdir);

        if ($request['db']['create_element'] == 'folder') {
            if (isset($request['db']['create'])) {
                $foldername = iconv("utf-8", "ascii//TRANSLIT", (string)$request['db']['folder_name']);
                $foldername = str_replace(' ', '', (string)$foldername);
                $foldername = str_replace('__', '_', (string)$foldername);
                $mydir = $mydir . '/' . $foldername . '/';
                echo $this->model->createFolder($mydir);
            } else {
                $this->view->renderFolderCreateForm((string)$jsdir);
            }
        }


        if ($request['db']['create_element'] === 'file') {

            if (isset($request['db']['upload'])) {
                // Step 3: CSRF check - On the server side, before processing the upload
                if (isset($_REQUEST['csrf_token_upload'], $_SESSION['csrf_token_upload']) &&
                    $_REQUEST['csrf_token_upload'] === $_SESSION['csrf_token_upload']) {

                    $result = $this->model->uploadFile($mydir, $request, $_FILES);

                    if ($result !== vars('uploaded') . '.') {
                        echo '<p style="color: red;">' . $result . '</p>';
                        $this->view->renderFileUploadForm((string)$jsdir, $this->model->getFileRights());
                    } else {
                        echo $result; // Success — JS alert can pick this up
                    }
                } else {
                    // CSRF validation failed
                    echo '<p style="color: red;">CSRF issue occurred</p>';
                    $this->view->renderFileUploadForm((string)$jsdir, $this->model->getFileRights());
                }
            } else {
                $this->view->renderFileUploadForm((string)$jsdir, $this->model->getFileRights());
            }
        }
    }

    /**
     * @param array<string, array<string,string|int>> $request
    */
    private function show_folder(array $request): void
    {
        $jsdir = $request['db']['show_folder'];
        $mydir = str_replace('__', '/', (string)$jsdir) . '/';

        $subfolders = $this->model->getSubdirectories($mydir);
        $files = $this->model->getFilesInFolder($mydir);

        $this->view->renderFolderContents((string)$jsdir, $subfolders, $files, $this->url_lang, $this->model->getConfig());
    }

    /**
     * @param array<string, array<string,string|int>> $request
     */
    private function update_path(array $request): void
    {
        $jsdir = urldecode((string)$request['db']['update_path']);
        $this->view->renderUpdatePath($jsdir, $this->url);
    }

    /**
     * @param array<string, array<string,string|int>> $request
     */
    private function update_folders(array $request): void
    {
        $jsdir = urldecode((string)$request['db']['update_folders']);
        $mydir = str_replace('__', '/', $jsdir) . '/';

        if (strlen($mydir) > 1) {
            $subdirs = $this->model->getSubdirectories($mydir);
            $this->view->renderFolderTree($jsdir, $subdirs);
        }
    }

    /**
     * @param array<string, array<string,string|int>> $request
     */
    private function delete_element(array $request): void
    {
        $jsdir = $request['get']['target'];
        $mydir = str_replace('__', '/', (string)$jsdir);

        if ($request['db']['delete_element'] == 'folder') {
            $mydir = $mydir . '/';
            $result = $this->model->deleteFolder($mydir);
            echo $result;
        }

        if ($request['db']['delete_element'] == 'file') {
            $myfolder = str_replace('__', '/', (string)$request['db']['myfolder']) . '/';
            $result = $this->model->deleteFile($mydir, $myfolder);
            echo $result;
        }
    }

    /**
     * @param array<string, array<string,string|int>> $request
     */
    private function edit_element(array $request): void
    {
        $jsdir = $request['get']['target'];
        $mydir = str_replace('__', '/', (string)$jsdir);

        if ($request['db']['edit_element'] == 'folder') {
            if (isset($request['db']['edit'])) {
                $foldername = iconv("utf-8", "ascii//TRANSLIT", (string)$request['db']['updated_folder_name']);
                $foldername = str_replace([' ', '__'], ['', '_'], (string)$foldername);
                $success = $this->model->editFolder($mydir, (string)$request['db']['myfolder'], (string)$foldername);
                echo $success ? vars('renamed') : vars('not_renamed');
            } else {
                $this->view->renderFolderEditForm((string)$request['get']['target'], (string)$request['get']['myfolder'], $this->url);
            }
        }

        if ($request['db']['edit_element'] == 'file') {
            $parts = explode('/', $mydir);
            $filename = end($parts);
            $myfolder = str_replace('__', '/', (string)$request['db']['myfolder']) . '/';
            /** @var array<string, scalar|null>|null $fileData **/
            $fileData = $this->model->getFileData($filename, $myfolder);

            if ($fileData) {
                if (isset($request['db']['edit'])) {
                    if (
                        isset($request['db']['csrf_token_edit'], $_SESSION['csrf_token_edit']) &&
                        $request['db']['csrf_token_edit'] === $_SESSION['csrf_token_edit']
                    ) {
                        if (
                            empty($request['db']['filename']) ||
                            empty($request['db']['filedescription']) ||
                            !isset($request['db']['myfilerights']) ||
                            !array_key_exists($request['db']['myfilerights'], $this->model->getFileRights())
                        ) {
                            echo vars('fill_fields');
                        } else {
                            $updated = $this->model->updateFile(
                                $filename,
                                $myfolder,
                                (string)$request['db']['filename'],
                                (string)$request['db']['filedescription'],
                                (string)$request['db']['myfilerights']
                            );
                            echo $updated ? vars('data_changed') . '.' : vars('not_updated');
                        }
                    } else {
                        echo '<p style="color: red;">CSRF issue occurred on edit</p>';

                        $this->view->renderFileEditForm(
                            $this->url,
                            (string)$request['get']['target'],
                            (string)$request['get']['myfolder'],
                            /** @var array<string, scalar|null> $fileData **/
                            $fileData,
                            $this->model->getFileRights()
                        );
                        exit;
                    }
                } else {
                    $this->view->renderFileEditForm(
                        $this->url,
                        (string)$request['get']['target'],
                        (string)$request['get']['myfolder'],
                        $fileData,
                        $this->model->getFileRights()
                    );
                }
            } else {
                echo vars('e404');
            }
        }
    }

    private function defaultView(): void
    {
        $this->view->renderDefaultFileManager($this->url, $this->Filesys);
    }
}
