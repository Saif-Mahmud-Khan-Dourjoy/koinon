<?php

namespace App\thesis\controllers;

use App\thesis\models\ThesisModel;
use App\thesis\views\ThesisStudentView;
use DateMalformedStringException;
use Form;
use mysqli_result;
use DateTime;
use MyMailer;
use PHPMailer\PHPMailer\Exception;
use Thesis;
use PolyForm;

class ThesisStudentController
{
    /** @var array<int|string, string> */
    private array $study_type_select;
    /** @var array<int, string> */
    public array $study_type;
    /** @var array<int, string> */
    public array $ab_type_def;
    /** @var array<int, int> */
    private array $ab_type_duration;
    /** @var array<int, string> */
    private array $ab_duration_unit;
    /** @var array<int, bool> */
    private array $zulassung_required;
    /** @var array<int, string> */
    private array $ab_type;
    /** @var array<int, bool> */
    private array $ab_central_upload;
    /** @var array<int, bool> */
    private array $graded_presentation;
    /** @var array<int, string> */
    public array $ansprechpartner_mail;
    /** @var array<int, string> */
    private array $extension_mail;
    /** @var array<int, bool> */
    private array $sperrvermerk;
    /** @var array<int, string> */
    private readonly array $ab_status;
    private string $date_submission;
    private string $SnSLink;
    /** @var array<int, string> */
    private readonly array $yesno;
    /** @var array<int, string> */
    private readonly array $yesno_options;

    public function __construct(protected ThesisStudentView $view, protected ThesisModel $model, public string $url_lang, public string $file_url)
    {
        //global $config;
        $this->ab_type = [1 => "Bachelor's Thesis", 2 => "Master's Thesis", 3 => "Studienarbeit"];
        $this->yesno = [0 => vars('no'), 1 => vars('yes')];
        $this->ab_status = [-2 => vars('thesis_status_returned'), -1 => vars('zulassung_nicht'), 0 => vars('gemeldet_confstu'), 1 => vars('gemeldet_varaussetzung'), 2 => vars('zulassungsvoraussetzungen_gep'), 3 => vars('bewertet'), 4 => vars('online_eintragen')];
        $this->yesno_options = [1 => vars('yes'), 2 => vars('no')];
        $this->setUpGlobals($model->getAllThesesStudies());
    }


    /**
     * @throws Exception
     * @throws DateMalformedStringException
     */
    public function handleRequest(): void
    {
        global $request, $url_ftp;
        if (isset($request['get']['rueckgabe'])) {
            $this->returnThesis($request);
            return;
        }
        if (isset($request['get']['verlaengerung'])) {
            $this->thesisExtension();
            return;
        }

        # thesis upload
        if (isset($request['get']['upload_thesis'])) {
            $this->thesisUpload();
            require_once($url_ftp . 'templates/bottom.php');
        }

        if (isset($request['get']['confirm_final'])) {
            $this->confirmFinal();
            return;
        }

        if (isset($request['get']['download_thesis'])) {
            $this->downloadThesis();
            return;
        }

        # approve student thesis
        if (isset($request['get']['student_approve'])) {
            $this->approveStudentThesisSection();
        }

        # overview
        if (!isset($request['get']['confirm_final']) and !isset($request['get']['download_thesis']) and !isset($request['get']['student_approve']) and !isset($request['get']['verlaengerung']) and !isset($request['get']['upload_thesis']) and !isset($request['get']['rueckgabe'])) {
            $student_theses = $this->model->getStudentTheses();
            require_once($url_ftp . 'templates/top.php');
            $this->view->renderStudentOverview($student_theses, $this->ab_type_def, $this->ab_type_duration, $this->ab_duration_unit, $this->yesno, $this->graded_presentation, $this->ab_status, $this->ab_central_upload);
            require_once($url_ftp . 'templates/bottom.php');
        }

    }

    public function thesisUpload(): void
    {
        global $request, $userdata, $time, $config;
        $thesisId = $request['db']['upload_thesis'];
        $userId = $userdata['matrikel'];

        /** @var \mysqli_result $get_thesis */
        $get_thesis = $this->model->getThesisByIdAndMatriNum($thesisId, $userId);

        if ($get_thesis->num_rows != 1) {
            $_SESSION['error'] = vars('not_found');
            redirect($this->url_lang . $this->file_url);
        }

        /** @var array<string, mixed> $thesis_db */
        $thesis_db = $get_thesis->fetch_assoc();
        $version = $thesis_db['thesis_version'];
        $thesis = new Thesis($thesis_db);
        $verl = false;
        if (!is_null($thesis_db['verlaengerung_final'])) {
            $delivery_date = new DateTime($thesis_db['verlaengerung_final']);
        } else {
            $delivery_date = new DateTime($thesis_db['date_end']);
        }
        $delivery_date->setTime(23, 59, 59);
        $delivery_date = $delivery_date->modify("+ 2 hours");
        $today = new DateTime();
        if ($delivery_date < $today) {
            $_SESSION['error'] = vars('upload_exceed_date');
            redirect($this->url_lang . $this->file_url);
        }



        $link_validation = function ($value) {
            if ($value != '' and !preg_match('/^https:\/\/syncandshare\.lrz\.de\/getlink\//', (string) $value)) {
                return vars('thesis_error_link');
            } else {
                return 0;
            }

        };

        $myfupform = new PolyForm();
        $myfupform = $this->view->renderThesisUploadTable($myfupform, $thesis_db, $version, $thesis, $this->ab_type_duration, $this->ab_duration_unit, $link_validation);

        if ($myfupform->isFilled()) {
            $temp = explode(".", (string)$_FILES["myfile"]["name"]);
            $extension = strtolower(end($temp));

            if (in_array($_FILES["myfile"]["type"], $config['mime_pdf'])
                && ($_FILES["myfile"]["size"] < $config['max_filesize'])
                && in_array($extension, $config['allowed_extensions'])) {
                if ($_FILES["myfile"]["error"] > 0) {
                    $_SESSION['error'] = vars('error_upload');
                    redirect($this->url_lang . $this->file_url . 'upload_thesis/' . $request['db']['upload_thesis']);
                } else {
                    /*
                    $filename = $thesis_db['id'] . '_' . $userdata['id'] . '_' . $time . '.' . $extension;
                    if (!file_exists($config['thesis_dir'] . $thesis_db['id'])) {
                        mkdir($config['thesis_dir'] . $thesis_db['id'], 0777, true);
                    }

                    // New validation checks for malicious code
                    $uploadedFile = $_FILES["myfile"]["tmp_name"];

                    // Check if the file is a valid PDF by examining the first four bytes
                    $fileHandle = fopen($uploadedFile, 'rb');
                    $header = fread($fileHandle, 4);
                    fclose($fileHandle);

                    if (!str_starts_with($header, '%PDF')) {
                        $_SESSION['error'] = vars('not_pdf');
                        die();
                    }
                    // Check for potentially malicious content
                    $contents = file_get_contents($uploadedFile);
                    move_uploaded_file($_FILES["myfile"]["tmp_name"], $config['thesis_dir'] . $thesis_db['id'] . '/' . $filename);
                    $version = 0;
                    $updateResult = $this->model->updateThesis($filename, $version);
                    if ($updateResult) { //
                        //$thesis->logAction('upload_thesis');
                        redirect($this->url_lang . $this->file_url . 'confirm_final/' . $request['db']['upload_thesis']);
                    } else {
                        $_SESSION['error'] = vars('database_error');
                    }*/

                    $tempDir = $config['temp_thesis_dir'] ??  sys_get_temp_dir() . '/temp_thesis/';
                    if (!file_exists($tempDir)) {
                        mkdir($tempDir, 0777, true);
                    }
                    $uploadedFile = $_FILES["myfile"]["tmp_name"];
                    $fileHandle = fopen($uploadedFile, 'rb');

                    if ($fileHandle === false) {
                        $_SESSION['error'] = vars('e404');
                        redirect($this->url_lang . $this->file_url . 'upload_thesis/' . $request['db']['upload_thesis']);
                        return;
                    }

                    $header = fread($fileHandle, 4);
                    fclose($fileHandle);
                    $filename = $thesis_db['id'] . '_' . $userdata['id'] . '_' . $time . '.' . $extension;
                    $tempFilePath = $tempDir . $filename;

                    if ($header === false || !str_starts_with($header, '%PDF')) {
                        $_SESSION['error'] = vars('not_pdf');
                        die();
                    }

                    move_uploaded_file($uploadedFile, $tempFilePath);

                    $_SESSION['temp_filename'] = $filename;
                    $_SESSION['temp_sync_link'] = $request['db']['sync_n_share'];
                    $_SESSION['temp_time'] = $time;
                    redirect($this->url_lang . $this->file_url . 'confirm_final/' . $request['db']['upload_thesis']);
                }
            }
        }
    }

    public function confirmFinal(): void
    {
        global $request,$userdata,$time,$config,$url_ftp;

        /** @var \mysqli_result $get_thesis_query */
        $get_thesis_query = $this->model->getThesisforStudentConfirmFinal($request, $userdata);
        if ($get_thesis_query->num_rows != 1) {
            $_SESSION['error'] = vars('not_found');
            redirect($this->url_lang . $this->file_url);
        }
        /** @var array<string, mixed> $thesis_db */
        $thesis_db = $get_thesis_query->fetch_assoc();
        $version = $thesis_db['thesis_version'];
        $thesis = new Thesis($thesis_db);

        $verl = false;
        if (!is_null($thesis_db['verlaengerung_final'])) {
            $delivery_date = new DateTime($thesis_db['verlaengerung_final']);
        } else {
            $delivery_date = new DateTime($thesis->printDeliveryDate($this->ab_type_duration, $this->ab_duration_unit));
        }
        $delivery_date = $delivery_date->modify("+ 2 day");
        $today = new DateTime();
        if ($delivery_date < $today) {
            $_SESSION['error'] = vars('upload_exceed_date');
            redirect($this->url_lang . $this->file_url);
        }
        $last_upload = $time;

        if ($version == 1) {
            $_SESSION['error'] = vars('already_uploaded');
            redirect($this->url_lang . $this->file_url);
        } else {
            $form = $this->view->renderThesisFinalConfirm($request);

            if (isset($request['post']['cancel_upload'])) {
                // CANCEL logic first
                $version = 0;
                $this->updateFileInSession($config, $thesis_db['id'], $request, $userdata, $version);
                $thesis->logAction('upload_thesis');
                redirect($this->url_lang . $this->file_url);

            } elseif ($form->isFilled()) {
                // CONFIRM logic
                $version = 1;
                $this->updateFileInSession($config, $thesis_db['id'], $request, $userdata, $version);

                $controller = $this;
                $date_submission = $this->date_submission;
                $SnSLink = $this->SnSLink;
                $content = require($url_ftp . 'content/upload_thesis_final.php');

                $thesis->logAction('upload_thesis_final');
                $msg_title = 'Abschlussarbeit zu bewerten/Thesis to be graded: ' . $this->study_type_select[$thesis_db['type']] . ' für ' . $thesis_db['lastname'] . ', ' . $thesis_db['firstname'];
                $mail = new MyMailer($content, $msg_title, $thesis_db['betreuer'] . '@mytum.de');
                if (!empty($thesis_db['betreuer_2'])) {
                    $mail->AddAddress($thesis_db['betreuer_2'] . '@mytum.de');
                }
                $mail->AddAddress($thesis_db['pruefer_1'] . '@mytum.de');
                if (!empty($thesis_db['pruefer_2']) && $thesis_db['pruefer_2'] != $thesis_db['pruefer_1']) {
                    $mail->AddAddress($thesis_db['pruefer_2'] . '@mytum.de');
                }
                $mail->addCC($thesis_db['student_mail']);
                $mail->addCC($this->ansprechpartner_mail[$thesis_db['type']]);
                $mailSuccess = $mail->sendMyMail();
                if (!$mailSuccess) {
                    $_SESSION['error'] = MyMailer::$errorqueue;
                }
                $_SESSION['success'] = vars('mail_sent');
                redirect($this->url_lang . $this->file_url);
            }

        }

    }

    public function downloadThesis(): void
    {
        global $request,$userdata,$config;
        $file_db_query = $this->model->studentDownloadThesisFileQuery($request, $userdata);
        $file_db = $file_db_query->fetch_assoc();

        $filename = $config['thesis_dir'].$request['db']['download_thesis'].'/'.$file_db['uploaded_file'];
        header("Cache-Control: public");
        header("Content-Description: File Transfer");
        header("Content-Disposition: attachment; filename=".$file_db['firstname'].'_'.$file_db['lastname'].'_'.vars('thesis').'.pdf');
        header("Content-Type: application/pdf");
        readfile($filename);
    }

    public function returnThesis($request): void
    {
        global $request,$userdata, $url_ftp;
        $get_thesis_query = $this->model->getThesisforStudentRuckgabe($request, $userdata);
        if ($get_thesis_query->num_rows != 1) {
            $_SESSION['error'] = vars('not_found');
            redirect($this->url_lang.$this->file_url);
        }
        $thesis_db = $get_thesis_query->fetch_assoc();
        $thesis = new Thesis($thesis_db);
        $return_date = new DateTime($thesis->printReturnDate($this->ab_type_duration, $this->ab_duration_unit));
        $return_date->setTime(23, 59, 59);
        $today = new DateTime();
        if ($today > $return_date) { //if current date crosses return date
            $_SESSION['error'] = vars('thesis_return_date_exceeded');
            redirect($this->url_lang.$this->file_url);
        }
        $mini_yes_no_form = $this->view->renderStudentRuckgabe($request, $thesis, $this->ab_type_duration, $this->ab_duration_unit);
        if ($mini_yes_no_form->isFilled()) {
            $return_thesis_query = $this->model->studentReturnThesisQuery($request, $userdata);
            $thesis->logAction('return_topic_requested');
            #send mail to examination office
            $msg = require($url_ftp . 'content/abschlussarbeit_ruckgabeantrag_examinationoffice.php');
            $new_msg_title = ' Antrag auf Abbruch der Abschlussarbeit: ' . $thesis_db['firstname'] . ' ' . $thesis_db['lastname'];
            $msg_recipient = $this->ansprechpartner_mail[$thesis_db['type']];

            $mail = new MyMailer($msg, $new_msg_title, $msg_recipient);

            $involved_people_result = $this->model->studentReturnThesisGetInvolved($request, $userdata);
            $involved_people = $involved_people_result->fetch_assoc();

            $mail->addCC($involved_people['student_mail']);
            $mail->addCC($involved_people['username'].'@mytum.de');
            $mailSuccess = $mail->sendMyMail();

            if (!$mailSuccess) {
                $_SESSION['error'] = MyMailer::$errorqueue;
                unset($request['post']['apply']);
            }

            $_SESSION['success'] = vars('return_topic_requested');
            redirect($this->url_lang . $this->file_url);
        }
    }

    /**
     * @throws Exception
     * @throws DateMalformedStringException
     */
    public function thesisExtension(): void
    {
        global $request, $config, $userdata, $time, $url_ftp;
        $ab_type_def = $this->ab_type_def;
        $ab_type_duration = $this->ab_type_duration;
        $ab_duration_unit = $this->ab_duration_unit;
        $url_lang = $this->url_lang;
        $study_type = $this->study_type;
        $graded_presentation = $this->graded_presentation;
        $req = $this->model->getThesesStudent();
        if ($req->num_rows != 1) {
            $_SESSION['error'] = vars('not_found');
            redirect($this->url_lang . $this->file_url);
        } else {
            require_once($url_ftp . 'entities/thesis.php');
            $data = $req->fetch_assoc();
            $thesis = new Thesis($data);

            /* PREPARE FIELDS */
            $fields = ['verlaengerung_begruendung', 'verlaengerung_req', 'verlaengerung_typ', 'attest'];
            foreach ($fields as $tmp_arr) {
                $request['post'][$tmp_arr] ??= '';
                $repair[$tmp_arr] = false;
            }

            if (isset($request['post']['do'])) {
                $error = 0;
                if (empty($request['post']['verlaengerung_typ'])) {
                    $error++;
                    $repair['verlaengerung_typ'] = true;
                }
                if (empty($request['post']['verlaengerung_begruendung']) || str_contains((string)$request['post']['verlaengerung_begruendung'], "$")) {
                    $error++;
                    $repair['verlaengerung_begruendung'] = true;
                }
                if (empty($request['post']['verlaengerung_req']) or (int)$request['post']['verlaengerung_req'] == 0) {
                    $error++;
                    $repair['verlaengerung_req'] = true;
                }
                if ($request['post']['verlaengerung_typ'] == 1 and empty($_FILES["attest"]["name"])) {
                    $error++;
                    $repair['attest'] = true;
                }

                $extension = "pdf"; # default extension
                if (!empty($_FILES["attest"]["name"])) {
                    $temp = explode(".", (string)$_FILES["attest"]["name"]);
                    $extension = strtolower(end($temp));
                    if (in_array($_FILES["attest"]["type"], $config['mime_pdf'])
                        && ($_FILES["attest"]["size"] < $config['max_filesize'])
                        && in_array($extension, $config['allowed_extensions'])) {
                        if ($_FILES["attest"]["error"] > 0) {
                            $error++;
                            $repair['attest'] = true;
                        }
                    }
                }

                if ($error > 0) {
                    $request['sess']['error'] = vars('enter_valid_data');
                    unset($request['post']['do']);
                } else {
                    $filename = '';
                    if (!empty($_FILES["attest"]["name"])) {
                        $filename = $data['id'] . '_' . $userdata['id'] . '_attest_' . $time . '.' . $extension;
                        if (!file_exists($config['thesis_dir'] . $data['id'])) {
                            mkdir($config['thesis_dir'] . $data['id'], 0777, true);
                        }
                        move_uploaded_file($_FILES["attest"]["tmp_name"], $config['thesis_dir'] . $data['id'] . '/' . $filename);
                    }
                    $this->model->updateExtensionStudent($filename);
                    $thesis->logAction('extension_requested');
                    $student_url = getStudentTUMOnlineURLViaThesis($data['matrikel'], $data['id']);
                    # send mail to dekanat
                    $verlaengerung_typ = $request['db']['verlaengerung_typ'] ?? $request['post']['verlaengerung_typ'] ?? '';
                    if ($verlaengerung_typ == 1) { # sickness email to School Office
                        $msg = require($url_ftp . 'content/abschlussarbeit_antrag_verlaengerung_dekanat.php');
                        $msg_title = "Verlängerungsantrag der Bearbeitungszeit der Abschlussarbeit: " . $data['firstname'] . ' ' . $data['lastname'];
                        $mailSuccess = MyMailer::simpleSendMail($msg, $msg_title, $this->extension_mail[$data['type']]);
                    }

                    if ($verlaengerung_typ == 2) { # other reason email to school office
                        $ab_type_duration = $this->ab_type_duration;
                        $ab_duration_unit = $this->ab_duration_unit;
                        $ab_type_def = $this->ab_type_def;
                        $study_type = $this->study_type;
                        $url_lang = $this->url_lang;
                        $msg = require($url_ftp . 'content/abschlussarbeit_antrag_verlaengerung2_dekanat.php');
                        $msg_title = "Verlängerungsantrag der Bearbeitungszeit der Abschlussarbeit: " . $data['firstname'] . ' ' . $data['lastname'];
                        $mailSuccess = MyMailer::simpleSendMail($msg, $msg_title, $this->extension_mail[$data['type']]);

                        # other reason email to chair
                        $msg = require($url_ftp . 'content/abschlussarbeit_antrag_verlaengerung_betreuer.php');
                        $msg_title = $this->study_type_select[$data['type']] . ' Antrag auf Verlängerung der Bearbeitungszeit für ' . $data['lastname'] . ', ' . $data['firstname'];
                        $new_msg_title = ' Verlängerungsantrag der Bearbeitungszeit der Abschlussarbeit/Request for extension of the deadline of the thesis:  ' . $data['firstname'] . ' ' . $data['lastname'];
                        $mail = new MyMailer($msg, $new_msg_title, $data['betreuer']);

                        $mail->AddCC($data['pruefer_1'] . '@mytum.de');
                        $mail->AddCC($data['betreuer'] . '@mytum.de');
                        if (!empty($data['betreuer_2'])) {
                            $mail->AddCC($data['betreuer_2'] . '@mytum.de');
                        }
                        if (!empty($data['pruefer_2'])) {
                            $mail->AddCC($data['pruefer_2'] . '@mytum.de');
                        }

                        if (!$mail->sendMyMail()) {
                            $request['sess']['error'] = MyMailer::$errorqueue;
                            unset($request['post']['apply']);
                        }
                    }

                    $_SESSION['success'] = vars('success_extension');
                    redirect($this->url_lang . $this->file_url);
                }
            }

            if (!isset($request['post']['do'])) {
                $form = new Form();
                $this->view->renderExtension($form, $data, $repair, $this->ab_type_duration, $this->ab_duration_unit);
            }
        }
    }

    public function setUpGlobals(mysqli_result $studiesObj): void
    {
        $this->study_type_select[0] = vars('preselect_option');
        while ($study_tmp = $studiesObj->fetch_assoc()) {
            $addon_erasmus = $study_tmp['abschlussid'] == 98 ? ' (Exchange)' : '';
            $this->study_type_select[$study_tmp['id']] = $this->ab_type[$study_tmp['type']] . $addon_erasmus . ' ' . $study_tmp['name'];
            $this->study_type[$study_tmp['id']] = $study_tmp['name'];
            $study_type_contact[$study_tmp['id']] = $study_tmp['anschrift'];
            $study_program_id[$study_tmp['id']] = $study_tmp['studiengangid'];
            $this->ab_type_def[$study_tmp['id']] = $this->ab_type[$study_tmp['type']] . $addon_erasmus;
            $this->ab_type_duration[$study_tmp['id']] = $study_tmp['type_duration'];
            $this->ab_central_upload[$study_tmp['id']] = $study_tmp['central_upload'];
            $this->ab_duration_unit[$study_tmp['id']] = $study_tmp['duration_unit'];
            $this->zulassung_required[$study_tmp['id']] = $study_tmp['zulassung'] == 1;
            $presentation_req[$study_tmp['id']] = $study_tmp['presentation_req'] == 1;
            $this->graded_presentation[$study_tmp['id']] = $study_tmp['graded_presentation'] == 1;
            $double_title[$study_tmp['id']] = $study_tmp['double_title'] == 1;
            $this->sperrvermerk[$study_tmp['id']] = $study_tmp['sperrvermerk'] == 1;
            $initial_language[$study_tmp['id']] = $study_tmp['initial_language'] == 1;
            $two_examiners[$study_tmp['id']] = $study_tmp['two_examiners'];
            $this->ansprechpartner_mail[$study_tmp['id']] = $study_tmp['ansprechpartner_mail'];
            $this->extension_mail[$study_tmp['id']] = $study_tmp['extension_mail'];
        }

    }

    /**
     * @throws Exception
     */
    private function approveStudentThesisSection(): void
    {
        global $request, $userdata, $url_ftp;

        $req_thesis = $this->model->getThesisforStudentApprove($request['db']['student_approve'], $userdata['id']);
        if ($req_thesis->num_rows == 1) {
            $ab_type_def = $this->ab_type_def;
            $study_type = $this->study_type;
            $yesno = $this->yesno;
            $stud_ab = $req_thesis->fetch_assoc();
            $stud_ab['zulassung_required'] = $this->zulassung_required[$stud_ab['type']] ?? false; //created variable to update Thesis automatically when Zulassung is not required
            $thesis = new Thesis($stud_ab);
            $fields = ['absolventenfeier', 'einstieg_beruf'];
            if ($stud_ab['ft_ranking_cond'] == 1) {
                $fields[] = 'ft_ranking';
            }

            foreach ($fields as $tmp_arr) {
                $request['post'][$tmp_arr] ??= '';
                $repair[$tmp_arr] = false;
            }

            $add_ab2 = new PolyForm();
            $add_ab2 = $this->view->renderStudentApprove($add_ab2, $stud_ab, $ab_type_def, $this->sperrvermerk, $yesno, $this->yesno_options);

            if ($add_ab2->isFilled()) {
                $updateResult = $this->model->ApproveThesis($stud_ab);
                if ($updateResult) {
                    $thesis->logAction('thesis_approved');

                    #send mail to examination office
                    $msg = require($url_ftp .'content/abschlussarbeit_confirmed_student.php');
                    $new_msg_title = ' Meldung einer ' . $this->ab_type_def[$stud_ab['type']] . ' in '.$this->study_type[$stud_ab['type']]. ' für '. $stud_ab['firstname'] .' '.  $stud_ab['lastname'];
                    $msg_recipient = $this->ansprechpartner_mail[$stud_ab['type']];
                    $mailSuccess = MyMailer::simpleSendMail($msg, $new_msg_title, $msg_recipient);
                    if ($mailSuccess) {
                        $_SESSION['success'] = vars('thesis_approved'). ' ' . vars('success_mail');
                    } else {
                        $_SESSION['error'] = vars('thesis_approved'). ' ' .vars('email_not_sent');
                    }
                } else {
                    $_SESSION['error'] = vars('database_error');
                }
                redirect($this->url_lang.$this->file_url);
            }
        } else {
            $_SESSION['error'] = vars('not_found');
            redirect($this->url_lang.$this->file_url);
        }
    }

    /**
     * @param array<string, mixed> $config
     * @param int $id
     * @param mixed $request
     * @param array<string, mixed> $userdata
     * @param int $version
     * @return void
     */
    public function updateFileInSession(array $config, int $id, mixed $request, array $userdata, int $version): void
    {
        $date_submission_DT = new DateTime();
        $date_submission = $date_submission_DT->format('Y-m-d');

        //move temp file to final
        $filename = $_SESSION['temp_filename'] ?? '';
        $link = $_SESSION['temp_sync_link'] ?? '';

        if (!empty($link) && !filter_var($link, FILTER_VALIDATE_URL)) {
            $_SESSION['error'] = vars('invalid_link');
            redirect($this->url_lang . $this->file_url);
        }

        $tempDir = $config['temp_thesis_dir'] ?? sys_get_temp_dir() . '/temp_thesis/';
        $temp_path = $tempDir . $filename;
        $final_path = $config['thesis_dir'] . $id . '/' . $filename;

        if (!file_exists($config['thesis_dir'] . $id)) {
            mkdir($config['thesis_dir'] . $id, 0777, true);
        }

        if (file_exists($temp_path)) {
            rename($temp_path, $final_path); // move file
        } else {
            $_SESSION['error'] = vars('file_missing');
            redirect($this->url_lang . $this->file_url);
        }
        //move temp file to final

        $this->model->updateConfirmFinal($request, $userdata, $date_submission, $version, $filename, $link);
        $this->date_submission = $date_submission;
        $this->SnSLink = $link;
        unset($_SESSION['temp_filename'], $_SESSION['temp_sync_link']);
    }

}
