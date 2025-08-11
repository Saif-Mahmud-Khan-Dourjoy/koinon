<?php

namespace koinon\core_infrastructure\views;

use Form;
use koinon\includes\Filesystem;

class FileManagerView
{
    public function renderFolderCreateForm(string $jsdir): void // CREATE_ELEMENT
    {
        echo '<p>';
        echo '<div class="form-group">';
        echo '<div class="col-sm-6">';
        echo '<input type="text" name="folder_name" id="foldername_' . $jsdir . '" class="form-control" placeholder="Ordnername" />';
        echo '</div>';
        echo '<div class="col-sm-6">';
        echo '<button type="button" id="create_folder_form" data-url="' . $jsdir . '" class="btn btn-success">';
        echo '<span class="glyphicon glyphicon-plus" aria-hidden="true"></span> ' . vars('create') . '</button> ';
        echo '<button type="button" class="btn btn-secondary" id="create_folder_abort" data-url="' . $jsdir . '">' . vars('abort') . '</button>';
        echo '</div>';
        echo '</div>';
        echo '</p>';
    }

    /**
     * @param array<int, string> $rights
     */
    public function renderFileUploadForm(string $target, array $rights): void // CREATE ELEMENT
    {
        $form = new Form();
        $form->initialize('', 'upload', 'post', 'multipart/form-data');

        // Adding CSRF token manually
        if (empty($_SESSION['csrf_token_upload'])) {
            $_SESSION['csrf_token_upload'] = gen_code(50);
        } // Step 1: generate a random token

        $form->input_hidden('csrf_token_upload', $_SESSION['csrf_token_upload']); // Step 2: put it in the form as hidden field

        $form->file('file');
        $form->input('filename');
        $form->input('filedescription');
        $form->select('myfilerights', $rights);

        echo '<div class="form-group"><div class="col-sm-offset-3 col-sm-6">';
        echo '<button type="button" id="upload_file_submit" data-url="' . $target . '" class="btn btn-success">';
        echo '<span class="glyphicon glyphicon-upload" aria-hidden="true"></span> ' . vars('upload') . '</button> ';
        echo '<button type="button" class="btn btn-secondary" id="upload_file_abort" data-url="' . $target . '">' . vars('abort') . '</button>';
        echo '</div></div></form>';
    }

    /**
     * @param array<string> $subfolders
     * @param array<int, array<string|int, string|int>> $files
     * @param array{baseurl: string} $config
     */
    public function renderFolderContents(string $jsdir, array $subfolders, array $files, string $url_lang, array $config): void // SHOW FOLDER
    {
        global $url, $Filesys;

        echo '<table class="table table-striped">';
        echo '<tr><th style="width:400px">Name</th><th>' . vars('actions') . '</th></tr>';

        if (!empty($subfolders)) {
            foreach ($subfolders as $dir) {
                $fulldir = $jsdir . '__' . $dir;
                echo '<tr id="detail_' . $fulldir . '"><td><span class="glyphicon glyphicon-folder-close" aria-hidden="true"></span> ' . $dir . '</td>';
                echo '<td><button class="edit_folder btn btn-primary" data-fileurl="' . $fulldir . '" data-url="' . $jsdir . '"><span class="glyphicon glyphicon-edit" aria-hidden="true"></span> ' . vars('edit_folder') . '</button>';
                echo ' <button class="delete_folder btn btn-danger" data-fileurl="' . $fulldir . '" data-url="' . $jsdir . '"><span class="glyphicon glyphicon-trash" aria-hidden="true"></span> ' . vars('delete') . '</button></td></tr>';
            }
        }

        foreach ($files as $myfile) {
            if ($Filesys->fileExists($myfile['foldername'] . $myfile['filename'])) {
                $fulldir = $jsdir . '__' . $myfile['filename'];
                $fulldir_exp = explode('.', $fulldir);

                echo '<tr id="fileinfo_' . $fulldir_exp[0] . '"><td>';
                echo '<a href="' . $url_lang . 'Download/' . $myfile['id'] . '">';

                $extPath = $config['baseurl'] . 'htdocs/assets/img/extension/' . $myfile['extension'] . '.png';
                $imgSrc = is_file($extPath) ? $url . 'assets/img/extension/' . $myfile['extension'] . '.png' : $url . 'assets/img/extension/_blank.png';

                //echo '<img src="' . $imgSrc . '" /> ' . $myfile['title'] . '</a> ';
                $string = $myfile['title'] ?? 'File';
                echo '<img src="' . $imgSrc . '" alt="' . htmlspecialchars((string)$string) . '" />' . $myfile['title'] . '</a> ';
                //echo '<button onclick="CopyToClipboard(\'' . $url_lang . 'Download/' . $myfile['id'] . '\')" class="glyphicon glyphicon-copy" aria-hidden="true"></button>';
                echo '<button onclick="navigator.clipboard.writeText(\'' . $url_lang . 'Download/' . $myfile['id'] . '\')" class="glyphicon glyphicon-copy" aria-hidden="true"></button>';
                echo '<br />' . $myfile['description'];
                echo '</td>';
                echo '<td><button class="edit_file btn btn-primary" data-fileurl="' . $fulldir . '" data-url="' . $jsdir . '"><span class="glyphicon glyphicon-edit" aria-hidden="true"></span> ' . vars('edit_file') . '</button>';
                echo ' <button class="delete_file btn btn-primary" data-fileurl="' . $fulldir . '" data-url="' . $jsdir . '"><span class="glyphicon glyphicon-trash" aria-hidden="true"></span> ' . vars('delete') . '</button></td></tr>';
            }
        }

        echo '</table>';

        echo '<div id="create_area" style="margin: 20px;">
            <button id="create_folder" class="btn btn-primary" data-url="' . $jsdir . '">
                <span class="glyphicon glyphicon-folder-open" aria-hidden="true"></span> ' . vars('ordner_erstellen') . '
            </button> 
            <button id="upload_file" class="btn btn-primary" data-url="' . $jsdir . '">
                <span class="glyphicon glyphicon-upload" aria-hidden="true"></span> ' . vars('datei_hochladen') . '
            </button>
          </div>';
    }

    public function renderUpdatePath(string $jsdir, string $url): void // UPDATE PATH
    {
        $separator = '<img src="' . $url . 'assets/img/next.gif" alt="/" style="margin:0 7px;" />';
        $mydir = str_replace('__', $separator, $jsdir);
        echo '<strong>' . $mydir . '</strong>';
    }

    /**
     * @param array<string> $subfolders
     */
    public function renderFolderTree(string $jsdir, array $subfolders): void // UPDATE FOLDER
    {
        echo '<div style="margin-left: 15px;">';

        foreach ($subfolders as $dir) {
            if (empty($dir)) {
                continue;
            }

            $fulldir_enc = urlencode($jsdir . '__' . $dir);
            $dir_enc = urlencode($dir);

            echo '<div id="' . $fulldir_enc . '" class="foldertree_element">';
            echo '<a style="cursor: pointer;">';
            echo '<span class="folder_open" data-url="' . $fulldir_enc . '">';
            echo '<span class="glyphicon glyphicon-menu-right" aria-hidden="true"></span></span> ';
            echo '<span class="folder_show_content" data-url="' . $fulldir_enc . '" data-foldername="' . $dir_enc . '">';
            echo '<span class="glyphicon glyphicon-folder-close" aria-hidden="true"></span> ' . htmlspecialchars($dir) . '</span></a></div>';
            echo '<div id="explorer_' . $fulldir_enc . '"></div>';
        }

        echo '</div>';
    }

    public function renderFolderEditForm(string $target, string $myfolder, string $url): void // EDIT ELEMENT
    {
        $parts = explode('__', $target);
        $last = end($parts);
        echo '<form id="edit_folder_form" action="' . $url . 'src/mgmt_filemanager.php?edit_element=folder&target=' . $target . '" method="post">';
        echo '<input type="hidden" name="myfolder" value="' . $myfolder . '" />';
        echo '<input type="hidden" name="edit" value="true" />';
        echo '<td><input type="text" name="updated_folder_name" id="rename_' . $target . '" class="form-control" value="' . $last . '" /></td>';
        echo '<td><button class="rename_folder_submit btn btn-success" data-myfolder="' . $myfolder . '" data-url="' . $target . '">' . vars('edit') . '</button>';
        echo '<button class="rename_abort btn btn-primary" data-url="' . $myfolder . '">' . vars('abort') . '</button></td>';
        echo '</form>';
    }

    /**
     * @param array<string, scalar|null> $fileData
     * @param array<int, string> $rights
     */
    public function renderFileEditForm(string $url, string $target, string $myfolder, array $fileData, array $rights): void // EDIT ELEMENT
    {
        $form = new Form();
        $form->initialize($url . 'src/mgmt_filemanager.php?edit_element=file&target=' . $target, 'edit', 'post');

        $_SESSION['csrf_token_edit'] = gen_code(50);
        $form->input_hidden('csrf_token_edit', $_SESSION['csrf_token_edit']);

        $form->input_hidden('myfolder', $myfolder);
        echo '<td><div class="row">';
        $form->input('filename', $fileData['title'], null, 'col-sm-9');
        $form->input('filedescription', $fileData['description'], null, 'col-sm-9');
        $form->select('myfilerights', $rights, $fileData['rights']);
        echo '</div></td>';
        echo '<td><button class="edit_file_submit btn btn-success" data-myfolder="' . $myfolder . '" data-fileurl="' . $target . '">' . vars('edit') . '</button>';
        echo '<button class="rename_abort btn btn-primary" data-url="' . $myfolder . '">' . vars('abort') . '</button></td>';
        echo '</form>';
    }

    /**
     * @param string $url
     * @param Filesystem $Filesys
     */
    public function renderDefaultFileManager(string $url, Filesystem $Filesys): void
    {
        global $url_ftp,$config;
        $config['js'] .= '<script>
					$(document).ready(function(){
					    let fm = $("#filemanager");

                        fm.on("click", "#create_folder_btn", function(){

                            let myFile = $(this).attr("data-url");

                            $("#create_parent_area").html(`
                            <div id="create_parent_folder">
                                <input type="text" id="new_parent_folder_name" class="form-control" placeholder="Ordnername">
                                <button id="confirm_create_parent_folder" class="btn btn-success" data-url="` + myFile +`"><span class="glyphicon glyphicon-plus" aria-hidden="true"></span> ' . vars('create') . '</button>
                                <button id="cancel_create_parent_folder" class="btn btn-secondary" data-url="` + myFile +`">Cancel</button>
                            </div>
                            `);

                        })

                        fm.on("click", "#confirm_create_parent_folder", function (event) {
                            event.preventDefault();
                            let myfile = $(this).attr("data-url");
                            let newFolder = $("#new_parent_folder_name").val().trim();

                            if (newFolder !== "") {

                                // Check if the folder already exists on the left side folder list
                                let folderExists = $("#foldertree").find("#" + newFolder).length > 0;

                                if (folderExists) {
                                alert("Folder with this name already exists. Please choose a different name.");
                                return; // Stop further execution
                                 }


                                $.ajax({
                                    url: "' . $url . 'src/core_infrastructure/mgmt_filemanager.php?create_element=folder&target=" + myfile + "&create=true&folder_name=" + newFolder,
                                    success: function (result) {
                                        alert(result);

                                        // Restore the original "Create Folder" button with the icon
                                        $("#create_parent_area").html(`
                                            <button id="create_folder_btn" class="btn btn-primary" data-url="` + myfile + `">
                                                <span class="glyphicon glyphicon-folder-open" aria-hidden="true" style="margin-right: 5px;"></span> Create Folder
                                            </button>
                                        `);

                                        // Refresh file manager content
                                        $.ajax({
                                            url: "' . $url . 'src/core_infrastructure/mgmt_filemanager.php?show_folder=" + myfile,
                                           success: function (result) {
                                                $("#filemanager_content").html(result);
                                                }
                                        });

                                        // Append the new folder to the left side (folder tree) without replacing the entire tree
                                        let newFolderHtml = `
                                            <div id="` + newFolder + `" class="foldertree_element">
                                                <a style="cursor: pointer;">
                                                    <span class="folder_open" data-url="` + newFolder + `">
                                                        <span class="glyphicon glyphicon-menu-right" aria-hidden="true"></span>
                                                    </span>
                                                    <span class="folder_show_content" data-url="` + newFolder + `" data-foldername="` + newFolder + `">
                                                        <span class="glyphicon glyphicon-folder-close" aria-hidden="true"></span> ` + newFolder + `
                                                    </span>
                                                </a>
                                            </div>
                                        `;
                                        $("#foldertree").append(newFolderHtml);
                                    }
                                })
                            } else {
                                alert("Please enter a valid folder name");
                            }
                        })

                          fm.on("click", "#cancel_create_parent_folder", function (event) {
                             event.preventDefault();
                             let myfile = $(this).attr("data-url");

                             // Restore the original button
                             $("#create_parent_area").html(`
                                <button id="create_folder_btn" class="btn btn-primary" data-url="` + myfile + `">
                                <span class="glyphicon glyphicon-folder-open" aria-hidden="true" style="margin-right: 5px;"></span>Create Folder</button>
                               `);
                        })

						fm.on("click",".folder_open",function(){
							let myfolder = $(this).attr("data-url");
							$(this).attr("class", "folder_close");
							$(this).html(\'<span class="glyphicon glyphicon-menu-down" aria-hidden="true"></span>\');
							$.ajax({url: "' . $url . 'src/core_infrastructure/mgmt_filemanager.php?update_folders="+myfolder, success: function(result){
								$("#explorer_"+myfolder).html(result);
							}});
						});

						fm.on("click",".folder_show_content",function(){
							let myfolder = $(this).attr("data-url");
							let foldername = $(this).attr("data-foldername");
							let foldername_dec = decodeURI(foldername);
							$(".folder_show_content").css("font-weight","Normal");
							$(this).css("font-weight","Bold");
							$(this).html(\'<span class="glyphicon glyphicon-folder-open" aria-hidden="true"></span> \'+foldername_dec);
							$.ajax({url: "' . $url . 'src/core_infrastructure/mgmt_filemanager.php?show_folder="+myfolder, success: function(result){
								$("#filemanager_content").html(result);
							}});
							$.ajax({url: "' . $url . 'src/core_infrastructure/mgmt_filemanager.php?update_path="+myfolder, success: function(result){
								$("#path").html(result);
							}});
						});

						fm.on("click",".folder_close",function(){
							let myfolder = $(this).attr("data-url");
							$(this).attr("class", "folder_open");
							$(this).html(\'<span class="glyphicon glyphicon-menu-right" aria-hidden="true"></span>\');
							$("#explorer_"+myfolder).empty();
						});

						fm.on("click","#create_folder",function(){
							let myfile = $(this).attr("data-url");
							$.ajax({url: "' . $url . 'src/core_infrastructure/mgmt_filemanager.php?create_element=folder&target="+myfile, success: function(result){
								$("#create_area").html(result);
							}});
						});

						fm.on("click","#create_folder_form",function(event){
							event.preventDefault();
							let myfile = $(this).attr("data-url");
							let newfolder = $("#foldername_"+myfile).val();
							$.ajax({url: "' . $url . 'src/core_infrastructure/mgmt_filemanager.php?create_element=folder&target="+myfile+"&create=true&folder_name="+newfolder, success: function(result){
								alert(result);
								$.ajax({url: "' . $url . 'src/core_infrastructure/mgmt_filemanager.php?show_folder="+myfile, success: function(result){
                                    $("#filemanager_content").html(result);
                                }});
                                $.ajax({url: "' . $url . 'src/core_infrastructure/mgmt_filemanager.php?update_folders="+myfile, success: function(result){
                                    $("#explorer_"+myfile).html(result);
                                }});
							}});
						});
						fm.on("click","#create_folder_abort",function(event){
						    event.preventDefault();
							let myfolder = $(this).attr("data-url");
							$.ajax({url: "' . $url . 'src/core_infrastructure/mgmt_filemanager.php?show_folder="+myfolder, success: function(result){
                                $("#filemanager_content").html(result);
                            }});
						});

						fm.on("click",".edit_folder",function(){
							let myfile = $(this).attr("data-fileurl");
							let myfolder = $(this).attr("data-url");
							$.ajax({url: "' . $url . 'src/core_infrastructure/mgmt_filemanager.php?edit_element=folder&target="+myfile+"&myfolder="+myfolder, success: function(result){
								$("#detail_"+myfile).html(result);
							}});
						});

						fm.on("click",".rename_folder_submit",function(event){
						    event.preventDefault();
							let myurl = $(this).attr("data-url");
							let myfolder = $(this).attr("data-myfolder");
							let newname = $("#rename_"+myurl).val();
							$.ajax({url: "' . $url . 'src/core_infrastructure/mgmt_filemanager.php?edit_element=folder&target="+myurl+"&myfolder="+myfolder+"&edit=true&updated_folder_name="+newname, success: function(result){
								alert(result);
								$.ajax({url: "' . $url . 'src/core_infrastructure/mgmt_filemanager.php?show_folder="+myfolder, success: function(result){
                                    $("#filemanager_content").html(result);
                                }});
                                $.ajax({url: "' . $url . 'src/core_infrastructure/mgmt_filemanager.php?update_folders="+myfolder, success: function(result){
                                    $("#explorer_"+myfolder).html(result);
                                }});
							}});
						});

						fm.on("click",".rename_abort",function(event){
						    event.preventDefault();
							let myfolder = $(this).attr("data-url");
							$.ajax({url: "' . $url . 'src/core_infrastructure/mgmt_filemanager.php?show_folder="+myfolder, success: function(result){
                                $("#filemanager_content").html(result);
                            }});
						});

						fm.on("click",".delete_folder",function(){
							let myfile = $(this).attr("data-fileurl");
							let myfolder = $(this).attr("data-url");
							if (confirm(\'Soll der Ordner wirklich gelöscht werden?\')) {
                                $.ajax({url: "' . $url . 'src/core_infrastructure/mgmt_filemanager.php?delete_element=folder&target="+myfile,success: function (result1){
                                    alert(result1);
                                    $.ajax({url: "' . $url . 'src/core_infrastructure/mgmt_filemanager.php?show_folder="+myfolder, success: function(result){
                                        $("#filemanager_content").html(result);
                                    }});
                                    $.ajax({url: "' . $url . 'src/core_infrastructure/mgmt_filemanager.php?update_folders="+myfolder, success: function(result){
                                    $("#explorer_"+myfolder).html(result);
                                }});
                                    }
                                });
                            }
						});

						fm.on("click","#upload_file",function(){
							let myfile = $(this).attr("data-url");
							$.ajax({url: "' . $url . 'src/core_infrastructure/mgmt_filemanager.php?create_element=file&target="+myfile, success: function(result){
								$("#create_area").html(result);
							}});
						});
						fm.on("click","#upload_file_submit",function(event){
						    event.stopPropagation();
						    event.preventDefault();

						    let e = document.getElementById("myfilerights");
                            let filerights = e.options[e.selectedIndex].value;
						    let formdata = new FormData(); 
						    formdata.append("filename", $("input[name=filename]").val());
						    formdata.append("filedescription", $("input[name=filedescription]").val());
						    formdata.append("myfilerights", filerights);
						    //CSRF
						    const csrf = document.querySelector("input[name=\'csrf_token_upload\']")?.value;
                            console.log("CSRF field value:", csrf);
                            formdata.append("csrf_token_upload", csrf);
                            formdata.append("upload", "true");

    for (let [k, v] of formdata.entries()) console.log(k, v);

						    let filedata = $("input[type=file]").prop("files")[0];
						    formdata.append("file",filedata);
						    
							let fileurl = $(this).attr("data-url");
							$.ajax({url: "' . $url . 'src/core_infrastructure/mgmt_filemanager.php?create_element=file&upload=true&target="+fileurl,
							        type: "POST",
							        data: formdata,
							        cache: false,
							        dataType: "text",
							        contentType: false,
							        processData: false,
							        success: function(result){
								$("#create_area").html(result);
							}});
						});
						fm.on("click","#upload_file_abort",function(event){
						    event.preventDefault();
							let myfolder = $(this).attr("data-url");
							$.ajax({url: "' . $url . 'src/core_infrastructure/mgmt_filemanager.php?show_folder="+myfolder, success: function(result){
                                $("#filemanager_content").html(result);
                            }});
						});

						fm.on("click",".edit_file",function(){
							let myfile = $(this).attr("data-fileurl");
							let myfolder = $(this).attr("data-url");
							$.ajax({url: "' . $url . 'src/core_infrastructure/mgmt_filemanager.php?edit_element=file&target="+myfile+"&myfolder="+myfolder, success: function(result){
							    let myid = myfile.split(".");
								$("#fileinfo_"+myid[0]).html(result);
							}});
						});

						fm.on("click",".edit_file_submit",function(event){
						    event.preventDefault();
							let myurl = $(this).attr("data-fileurl");
							let myfolder = $(this).attr("data-myfolder");

							let e = document.getElementById("myfilerights");
                            let filerights = e.options[e.selectedIndex].value;
							let formdata = new FormData();
							formdata.append("filename",$("input[name=filename]").val());
						    formdata.append("filedescription", $("input[name=filedescription]").val());
						    formdata.append("myfilerights", filerights);
						    formdata.append("edit",$("input[name=edit]").val());
						    //CSRF
                            const csrf = document.querySelector("input[name=\'csrf_token_edit\']")?.value;
                            formdata.append("csrf_token_upload", csrf);
                            //formdata.append("edit", "true");

							$.ajax({url: "' . $url . 'src/core_infrastructure/core_infrastructure/mgmt_filemanager.php?edit_element=file&target="+myurl+"&myfolder="+myfolder,
							        type: "POST",
							        data: formdata,
							        dataType: "text",
							        contentType: false,
							        processData: false,
							        success: function(result){
								alert(result);
								$.ajax({url: "' . $url . 'src/core_infrastructure/mgmt_filemanager.php?show_folder="+myfolder, success: function(result){
                                    $("#filemanager_content").html(result);
                                }});
                                $.ajax({url: "' . $url . 'src/core_infrastructure/mgmt_filemanager.php?update_folders="+myfolder, success: function(result){
                                    $("#explorer_"+myfolder).html(result);
                                }});
							}});
						});

						fm.on("click",".delete_file",function(){
							let myfile = $(this).attr("data-fileurl");
							let myfolder = $(this).attr("data-url");
							if (confirm(\'Soll die Datei wirklich gelöscht werden?\')) {
                                $.ajax({url: "' . $url . 'src/core_infrastructure/mgmt_filemanager.php?delete_element=file&target="+myfile+"&myfolder="+myfolder,success: function (result1){
                                    alert(result1);
                                    $.ajax({url: "' . $url . 'src/core_infrastructure/mgmt_filemanager.php?show_folder="+myfolder, success: function(result){
                                        $("#filemanager_content").html(result);
                                    }});
                                    }
                                });
                            }
						});
					});
				</script>';

        $GLOBALS['config'] = $config;

        require_once($url_ftp . 'templates/top.php');

        echo content(49);

        echo $Filesys->showExplorer();

        require_once($url_ftp . 'templates/bottom.php');
    }
}
