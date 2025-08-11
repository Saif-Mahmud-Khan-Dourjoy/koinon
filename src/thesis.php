<?php

global $db, $user_type, $url_lang, $userdata, $url_ftp, $time, $ip, $url, $date_today, $js_optional_section, $request;
const koinon_cms = true;

$access	= 1;
$rights = 0;
$module = 13;
require_once('includes/global.php');


$filename	=	'thesis';
$dir		=	'thesis';
$subdir     =  'thesis_managment';
$file_url   =   'Theses/';

$config['box_right'] = content(92);

$ab_type = [1 => "Bachelor's Thesis", 2 => "Master's Thesis", 3 => "Studienarbeit"];
$ab_lang = [0 => vars('not_defined'), 1 => vars('german'), 2 => vars('english')];
$filtered_ab_lang = array_filter($ab_lang, fn ($value, $key) => $key !== 0, ARRAY_FILTER_USE_BOTH);
$yesno = [0 => vars('no'), 1 => vars('yes')];
$date_now = new DateTime();
$ab_status = [-2 => vars('thesis_status_returned'), -1 => vars('zulassung_nicht'), 0 => vars('gemeldet_confstu'), 1 => vars('gemeldet_varaussetzung'), 2 => vars('zulassungsvoraussetzungen_gep'), 3 => vars('bewertet'), 4 => vars('online_eintragen')];
$yesno_options = [1 => vars('yes'), 2 => vars('no')];
$comp_op = ['national' => 'National', 'international' => 'International'];
$comp_type = ['startup' => vars('startup'), 'established' => vars('established'), 'ngo' => 'NGO'];

$study_req = $db->query("SELECT a.id, s.id as studiengangid, s.name, s.kennzahl, a.type, a.abschlussid, a.type_duration, a.duration_unit, a.meldung, a.zulassung, a.presentation_req, a.graded_presentation, a.questionnaire, a.central_upload, a.sperrvermerk, a.two_examiners, a.double_title, a.initial_language, a.anschrift, a.ansprechpartner, a.ansprechpartner_mail, a.extension_mail, a.mandatory_expose FROM lehre__abschlussarbeiten_studiengang a JOIN studiengang s ON a.studiengang=s.id WHERE s.active AND a.active ORDER BY a.studiengang, a.type");
$study_type_select[0] = vars('preselect_option');
while ($study_tmp = $study_req->fetch_assoc()) {
    $abschluss_type_id[$study_tmp['id']] = $study_tmp['type'];
    $addon_erasmus = $study_tmp['abschlussid'] == 98 ? ' (Exchange)' : '';
    $study_type_select[$study_tmp['id']] = $ab_type[$study_tmp['type']] . $addon_erasmus . ' ' . $study_tmp['name'];
    $study_type[$study_tmp['id']] = $study_tmp['name'];
    $study_type_contact[$study_tmp['id']] = $study_tmp['anschrift'];
    $study_program_id[$study_tmp['id']] = $study_tmp['studiengangid'];
    $ab_type_def[$study_tmp['id']] = $ab_type[$study_tmp['type']] . $addon_erasmus;
    $ab_type_duration[$study_tmp['id']] = $study_tmp['type_duration'];
    $ab_central_upload[$study_tmp['id']] = $study_tmp['central_upload'];
    $ab_duration_unit[$study_tmp['id']] = $study_tmp['duration_unit'];
    $meldung_required[$study_tmp['id']] = $study_tmp['meldung'] == 1;
    $zulassung_required[$study_tmp['id']] = $study_tmp['zulassung'] == 1;
    $questionnaire_required[$study_tmp['id']] = $study_tmp['questionnaire'] == 1;
    $expose_required[$study_tmp['id']] = $study_tmp['mandatory_expose'] == 1;
    $presentation_req[$study_tmp['id']] = $study_tmp['presentation_req'] == 1;
    $graded_presentation[$study_tmp['id']] = $study_tmp['graded_presentation'] == 1;
    $double_title[$study_tmp['id']] = $study_tmp['double_title'] == 1;
    $sperrvermerk[$study_tmp['id']] = $study_tmp['sperrvermerk'] == 1;
    $initial_language[$study_tmp['id']] = $study_tmp['initial_language'] == 1;
    $two_examiners[$study_tmp['id']] = $study_tmp['two_examiners'];
    $ansprechpartner_mail[$study_tmp['id']] = $study_tmp['ansprechpartner_mail'];
    $extension_mail[$study_tmp['id']] = $study_tmp['extension_mail'];
    $ab_tumonline_ref[$study_tmp['kennzahl']][$study_tmp['abschlussid']][] = $study_tmp['id'];
}



use koinon\thesis\controllers\ThesisOfferChairOverviewController;
use koinon\thesis\models\ThesisOfferChairOverviewModel;
use koinon\thesis\views\ThesisOfferChairOverviewView;
use App\thesis\controllers\ThesisChairController;
use App\thesis\views\ThesisChairView;
use App\thesis\controllers\ThesisStudentController;
use App\thesis\views\ThesisStudentView;
use App\thesis\models\ThesisModel;

if ($user_type > 1) {
    $action = $_GET['action'] ?? null;
    switch ($action) {
        case 'offers':
            $file_url   =   'Theses/Offer/';
            require_once('thesis/controllers/ThesisOfferChairOverviewController.php');
            require_once('thesis/views/ThesisOfferChairOverviewView.php');
            require_once('thesis/models/ThesisOfferChairOverviewModel.php');

            $model = new ThesisOfferChairOverviewModel($db);
            $view = new ThesisOfferChairOverviewView();
            $controller = new ThesisOfferChairOverviewController($model, $view, $url_lang, $file_url);
            try {
                $controller->handleRequest($request, $action);
            } catch (DateMalformedStringException|\PHPMailer\PHPMailer\Exception|Throwable $e) {
                echo "Exception: " . $e->getMessage();
                error_log($e);
            }
            break;

        default:
            require_once('thesis/models/ThesisModel.php');
            require_once('thesis/views/ThesisChairView.php');
            require_once('thesis/controllers/ThesisChairController.php');
            $controller = new ThesisChairController(new ThesisChairView($url_lang, $file_url), new ThesisModel($db), $url_lang, $file_url);
            try {
                $controller->handleRequest();
            } catch (DateMalformedStringException|\PHPMailer\PHPMailer\Exception|Throwable $e) {
                echo "Exception: " . $e->getMessage();
                error_log($e);
            }
            break;
    }


}

if ($user_type == 1) {
    require_once __DIR__ . '/entities/thesis.php';
    require_once('thesis/models/ThesisModel.php');
    require_once('thesis/views/ThesisStudentView.php');
    require_once('thesis/controllers/ThesisStudentController.php');

    $student_controller = new ThesisStudentController(new ThesisStudentView($url_lang, $file_url), new ThesisModel($db), $url_lang, $file_url);
    try {
        $student_controller->handleRequest();
    } catch (DateMalformedStringException|\PHPMailer\PHPMailer\Exception) {
    }
}
