<?php

namespace koinon\projectstudies\views\student;

use FormField;
use koinon\projectstudies\models\Projectstudy;
use PdfFileInput;
use PolyForm;

class ProjectstudyUploadView
{
    public static function render(Projectstudy $projectstudy): PolyForm
    {
        global $config, $base_url;
        $config['js'] .= '
        <script>
            $(document).ready(() => {
                let form = $("form")[0];
                form.onsubmit = function(event) {
                    event.preventDefault();
                    $("button").css("display", "none");
                    $("#progress").css("display", "");
                    const progressbar = $("#progressBar")[0];
                    let form = $("form")[0];
                    let formData = new FormData(form);
                    
                    let xhr = new XMLHttpRequest();
                    xhr.upload.addEventListener("progress", function(event) {
                        if (event.lengthComputable) {
                            let percentComplete = event.total === 0 ? 0 : event.loaded / event.total * 100;
                            progressbar.style.width = percentComplete + "%";
                            progressbar.setAttribute("aria-valuenow", percentComplete.toString());
                            progressbar.textContent = Math.round(percentComplete) + "%";
                        }
                    }, false);

                    xhr.onreadystatechange = function() {
                        if (xhr.readyState === 4 && xhr.status === 200) {
                            document.open();
                            document.write(xhr.responseText);
                            document.close();
                        } else if (xhr.readyState === 4) {
                            alert("An error occurred during your request. Please try again.");
                        }
                    };
        
                    xhr.open("POST", "' . $base_url . 'Upload/' . $projectstudy->id . '", true); 
                    xhr.send(formData);
                };
            });
        </script>';


        $form = new PolyForm();
        $form->initialize($base_url . "Upload/" . $projectstudy->id, myEncType: 'multipart/form-data');

        echo '<h1>' . vars('upload_project_study') . '</h1>';
        echo '<p>' . vars('upload_project_study_disclaimer') . '</p>';

        echo '<table class="table table-bordered">';
        echo '<tr><td>' . vars('lehrstuhl') . '</td><td>' . $projectstudy->chair . '</td></tr>';
        echo '<tr><td>' . vars('betreuer') . '</td><td>' . $projectstudy->both_betreuer . '</td></tr>';
        echo '<tr><td>' . vars('examiner') . '</td><td>' . $projectstudy->both_pruefer . '</td></tr>';
        echo '<tr><td>' . vars('title') . '</td><td>' . $projectstudy->title_temp . '</td></tr>';
        if ($projectstudy->date_due != null) {
            echo '<tr><td>' . vars('date_due') . '</td><td>' . $projectstudy->date_due->format("d.m.Y") . '</td></tr>';
        }
        echo '</table>';

        $form->add((new PdfFileInput('upload'))->setHelpText(vars("expose_file_info"))->setCheckJavaScript(false));
        $form->add((new FormField('sync_n_share'))->setRequired(false)->setDefaultValue($projectstudy->additional_data_link ?? ''));

        echo '<p>' . vars('ps_upload_disclaimer') . '</p>';

        echo '<div class="row progress" id="progress" style="display:none;">';
        echo '<div id="progressBar" class="progress-bar progress-bar-success progress-bar-striped" role="progressbar" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100" style="width:0">';
        echo '<span class="sr-only">0% Complete</span>';
        echo '</div></div>';

        $form->transact('<span class=\'glyphicon glyphicon-upload\' aria-hidden=\'true\'></span> ' . vars("upload"), $base_url, button_class_transact_custom: 'btn-success mb-1');
        return $form;
    }
}
