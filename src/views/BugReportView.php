<?php
class BugReportView
{
    public function render($current_file, $useragent, $report_per_day, $user_type, $config, $url, $userdata): void
    {
        ?>

        <div class="modal fade d-print-none" id="bugreport_modal" tabindex="-1" role="dialog" aria-labelledby="bugreport_header">
            <div class="modal-dialog" role="document">
                <div class="modal-content">
                    <form class="bugreport" name="bugreport" enctype="multipart/form-data">
                        <input type="hidden" name="referer" value="<?php echo $current_file; ?>">
                        <input type="hidden" name="form_id" value="bugreport_form">
                    <div class="modal-header d-flex">
                        <h5 class="modal-title me-auto" id="bugreport_header">Problem melden</h5>
                        <button type="button" class="btn-close ms-auto" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div id="thanks">
                        <p><?php
                               echo $report_per_day >= 25 ? '<div class="alert alert-danger" role="alert">'.vars('max_25_bugs').'</div>' : '';
        ?>
                        </p>
                        </div>
                        <p>Sie haben einen Fehler gefunden oder ein Problem bei der Nutzung des Portals? Danke, dass Sie dies
                            melden!</p>
                        <p><strong>Wie ist der Fehler aufgetreten? Was ist passiert? Was hätten Sie erwartet?</strong></p>
                        <div class="form-group">
                            <label for="bug_description">Beschreibung</label>
                            <textarea id="bug_description" name="message" class="form-control" rows="5"></textarea>
                        </div>
                        <p class="mt-2">
                            <label for="bug_pdf">PDF-Datei / Image (optional, max 8mb)</label>
                            <input name="bug_pdf" type="file" accept="application/pdf, image/png, image/jpeg, image/jpg">
                            <div id="bug_pdf_err" class="d-none text-danger p-2 bg-danger-subtle">PDF-Datei size is more than 8mb!</div>
                        </p>
                        <p>Folgende Daten werden zur Erleichterung der Problemfindung zusätzlich übermittelt:<br></p>
                        <?php
                        echo '<strong>Aufgerufene Seite:</strong> ' . $current_file . '<br>';
        echo '<strong>Ihr Browser:</strong> ' . $useragent . '<br>';

        if (isset($userdata) and isset($userdata['username'])) {
            echo '<strong>Ihre TUM-Kennung:</strong> ' . $userdata['username'] . '<br>';
            echo '<strong>Ihr Name:</strong> ' . $userdata['firstname'] . ' ' . $userdata['lastname'] . '<br>';
        } else {
            echo '<strong>Ihre Mailadresse</strong>: <input type="text" name="contact_mail" class="form-control" placeholder="Mailadresse@provider.de"><br>';
        }
        echo '<strong>Ihr Benutzerstatus:</strong> ' . user_type($user_type) . '<br><br>';
        ?>
                    </div>
                    <div class="modal-footer">
                    <input class="btn btn-success" type="submit" <?php echo $report_per_day >= 25 ? 'disabled' : ''?> value="Absenden" id="submit">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Abbrechen</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <?php
    }
}
