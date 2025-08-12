<?php

namespace koinon\projectstudies\controllers;

use DateTime;
use koinon\projectstudies\mails\ProjectstudyRegistrationSchoolOfficeMail;
use koinon\projectstudies\models\Projectstudy;
use koinon\projectstudies\models\ProjectstudyExposeRequirement;
use koinon\projectstudies\models\ProjectstudyStatus;
use koinon\projectstudies\models\ProjectstudyStudent;
use koinon\projectstudies\views\chair\ProjectstudiesChairInfo;
use koinon\projectstudies\views\student\ProjectstudiesStudentOverview;
use koinon\projectstudies\views\student\ProjectstudyExposeUploadView;
use koinon\projectstudies\views\student\ProjectstudyFinalUploadView;
use koinon\projectstudies\views\student\ProjectstudyStudentApproveView;
use koinon\projectstudies\views\student\ProjectstudyUploadView;

class ProjectstudiesStudentController
{
    public function index(string $action): void
    {
        global $base_url, $request;

        match ($action) {
            'info' => $this->info(),
            'overview' => $this->overview(),
            'approve' => $this->student_approve($request['db']['projectstudy_id']),
            'upload' => $this->upload($request['db']['projectstudy_id']),
            'final_upload' => $this->final_upload($request['db']['projectstudy_id']),
            'download' => $this->download($request['db']['projectstudy_id']),
            'upload_expose' => $this->upload_expose($request['db']['projectstudy_id']),
            'download_expose' => $this->download_expose($request['db']['projectstudy_id']),
            default => redirect($base_url),
        };
    }

    private function info(): void
    {
        global $filename, $dir, $file_url;
        $filename = 'lehre_projectstudies_info';
        $dir = 'project_studies';
        $file_url = 'Projectstudies/Info';
        ProjectstudiesChairInfo::render();
    }

    public function overview(): void
    {
        global $db, $userdata;
        $req_stud_ab = $db->execute_query("SELECT a.*, s.*, l.shortname
            FROM lehre__project_studies_link a
            JOIN lehre__project_studies s ON FIND_IN_SET(s.studentid, a.students)
            JOIN user u ON s.matrikel=u.matrikel
            JOIN lehrstuhl l ON a.chair=l.id
            WHERE a.active AND s.active AND u.id=?", [$userdata['id']]);
        /** @var Projectstudy[] $projectstudies */
        $projectstudies = [];
        while ($fetch_ps = $req_stud_ab->fetch_assoc()) {
            $projectstudy = Projectstudy::byId($fetch_ps['id']);
            if ($projectstudy != null) {
                $projectstudies[] = $projectstudy;
            }
        }
        ProjectstudiesStudentOverview::render($projectstudies);
    }

    private function student_approve(int $projectstudy_id): void
    {
        global $base_url;
        $projectstudy = Projectstudy::byId($projectstudy_id);
        if ($projectstudy == null || $projectstudy->all_students_approved) {
            $_SESSION['error'] = vars('ps_no_related');
            redirect($base_url);
            return;
        }
        $student = self::findStudent($projectstudy);
        if ($student == null || $student->student_approved) {
            $_SESSION['error'] = vars('ps_no_related');
            redirect($base_url);
            return;
        }
        $form = ProjectstudyStudentApproveView::render($projectstudy, $student);
        if (!$form->isFilled()) {
            return;
        }
        $student->approve($projectstudy);
        $_SESSION['success'] = vars('project_study_approved');
        $projectstudy = Projectstudy::byId($projectstudy_id);
        assert($projectstudy != null);
        if ($projectstudy->all_students_approved) {
            (new ProjectstudyRegistrationSchoolOfficeMail($projectstudy))->send();
            if (!$projectstudy->needs_school_office_approval) {
                $projectstudy->school_office_accept();
            }
        }
        redirect($base_url);
    }

    public static function findStudent(Projectstudy $projectstudy): ?ProjectstudyStudent
    {
        global $userdata;
        return array_find($projectstudy->students, fn ($student) => (int)$student->matrikel == (int)$userdata['matrikel']);
    }

    private function upload(int $projectstudy_id): void
    {
        global $base_url, $config, $userdata, $time, $request, $db;
        $projectstudy = Projectstudy::byId($projectstudy_id);
        if ($projectstudy == null || $projectstudy->status != ProjectstudyStatus::InProgress) {
            $_SESSION['error'] = vars('ps_no_related');
            redirect($base_url);
            return;
        }
        $student = self::findStudent($projectstudy);
        if ($student == null) {
            $_SESSION['error'] = vars('ps_no_related');
            redirect($base_url);
            return;
        }

        $form = ProjectstudyUploadView::render($projectstudy);
        if (!$form->isFilled()) {
            return;
        }
        $temp = explode(".", (string)$_FILES["upload"]["name"]);
        $extension = strtolower(end($temp));

        if (!in_array($_FILES["upload"]["type"], $config['mime_pdf'])
            || ($_FILES["upload"]["size"] > $config['max_filesize'])
            || !in_array($extension, $config['allowed_extensions'])) {
            $_SESSION['error'] = vars('error_upload');
            redirect($base_url . 'Upload/' . $projectstudy->id);
        }
        if ($_FILES["upload"]["error"] > 0) {
            $_SESSION['error'] = vars('error_upload');
            redirect($base_url . 'Upload/' . $projectstudy->id);
        }
        $filename = $projectstudy->id . '_' . $userdata['id'] . '_' . $time . '.' . $extension;
        if (!file_exists($config['projectstudy_dir'] . $projectstudy->id)) {
            mkdir($config['projectstudy_dir'] . $projectstudy->id, 0777, true);
        }

        $uploadedFile = $_FILES["upload"]["tmp_name"];

        $fileHandle = fopen($uploadedFile, 'rb');
        assert($fileHandle !== false);
        $header = fread($fileHandle, 4);
        fclose($fileHandle);

        if (!str_starts_with($header ?: '', '%PDF')) {
            $_SESSION['error'] = vars('not_pdf');
            redirect($base_url . 'Upload/' . $projectstudy->id);
        }

        move_uploaded_file($_FILES["upload"]["tmp_name"], $config['projectstudy_dir'] . $projectstudy->id . '/' . $filename);
        $db->execute_query(
            "UPDATE lehre__project_studies_link SET last_upload=?, uploaded_file=?, additional_data_link=? WHERE id=?",
            [(new DateTime())->format("Y-m-d"), $filename, strlen((string)$request['db']['sync_n_share']) > 0 ? $request['db']['sync_n_share'] : null, $projectstudy->id]
        );
        $_SESSION['success'] = vars('success_upload');
        $projectstudy->log('upload', $student);
        redirect($base_url . 'Upload-final/' . $projectstudy->id);
    }

    private function final_upload(int $projectstudy_id): void
    {
        global $base_url;
        $projectstudy = Projectstudy::byId($projectstudy_id);
        if ($projectstudy == null || $projectstudy->status != ProjectstudyStatus::InProgress) {
            $_SESSION['error'] = vars('ps_no_related');
            redirect($base_url);
            return;
        }
        $student = self::findStudent($projectstudy);
        if ($student == null) {
            $_SESSION['error'] = vars('ps_no_related');
            redirect($base_url);
            return;
        }
        $form = ProjectstudyFinalUploadView::render($projectstudy);
        if (!$form->isFilled()) {
            return;
        }
        $projectstudy->upload_final($student, new DateTime());

        $_SESSION['success'] = vars('projectstudy_final_upload_success');
        redirect($base_url);
    }

    private function download(int $projectstudy_id): void
    {
        global $base_url, $config;
        $projectstudy = Projectstudy::byId($projectstudy_id);
        if ($projectstudy == null || $projectstudy->uploaded_file == null) {
            $_SESSION['error'] = vars('ps_no_related');
            redirect($base_url);
            return;
        }
        $student = self::findStudent($projectstudy);
        if ($student == null) {
            $_SESSION['error'] = vars('ps_no_related');
            redirect($base_url);
            return;
        }
        $filename = $config['projectstudy_dir'] . $projectstudy->id . '/' . $projectstudy->uploaded_file;
        header("Cache-Control: public");
        header("Content-Description: File Transfer");
        header("Content-Disposition: attachment; filename=" . vars('projectstudy') . '_' .
            $student->firstname . '_' . $student->lastname . '.pdf');
        header("Content-Type: application/pdf");
        readfile($filename);
    }

    private function upload_expose(int $projectstudy_id): void
    {
        global $base_url, $config, $db, $userdata, $time;
        $projectstudy = Projectstudy::byId($projectstudy_id);
        if ($projectstudy == null || $projectstudy->expose_required != ProjectstudyExposeRequirement::Upload) {
            $_SESSION['error'] = vars('ps_no_related');
            redirect($base_url);
            return;
        }
        $student = self::findStudent($projectstudy);
        if ($student == null) {
            $_SESSION['error'] = vars('ps_no_related');
            redirect($base_url);
            return;
        }
        $form = ProjectstudyExposeUploadView::render($projectstudy);
        if (!$form->isFilled()) {
            return;
        }
        $temp = explode(".", (string)$_FILES["upload"]["name"]);
        $extension = strtolower(end($temp));

        if (!in_array($_FILES["upload"]["type"], $config['mime_pdf'])
            || ($_FILES["upload"]["size"] > $config['max_filesize'])
            || !in_array($extension, $config['allowed_extensions'])) {
            $_SESSION['error'] = vars('error_upload');
            redirect($base_url . 'Expose-Upload/' . $projectstudy->id);
        }
        if ($_FILES["upload"]["error"] > 0) {
            $_SESSION['error'] = vars('error_upload');
            redirect($base_url . 'Expose-Upload/' . $projectstudy->id);
        }
        $filename = $projectstudy->id . '_' . $userdata['id'] . '_' . $time . '.' . $extension;
        if (!file_exists($config['projectstudy_dir'] . $projectstudy->id)) {
            mkdir($config['projectstudy_dir'] . $projectstudy->id, 0777, true);
        }

        $uploadedFile = $_FILES["upload"]["tmp_name"];

        $fileHandle = fopen($uploadedFile, 'rb');
        assert($fileHandle !== false);
        $header = fread($fileHandle, 4);
        fclose($fileHandle);

        if (!str_starts_with($header ?: '', '%PDF')) {
            $_SESSION['error'] = vars('not_pdf');
            redirect($base_url . 'Expose-Upload/' . $projectstudy->id);
        }

        move_uploaded_file($_FILES["upload"]["tmp_name"], $config['projectstudy_dir'] . $projectstudy->id . '/' . $filename);
        $db->execute_query(
            "UPDATE lehre__project_studies_link SET expose_file=? WHERE id=?",
            [$filename, $projectstudy->id]
        );
        $_SESSION['success'] = vars('success_upload');
        $projectstudy->log('expose_upload', $student);
        redirect($base_url);
    }

    private function download_expose(int $projectstudy_id): void
    {
        global $base_url, $config;
        $projectstudy = Projectstudy::byId($projectstudy_id);
        if ($projectstudy == null || $projectstudy->expose_required != ProjectstudyExposeRequirement::Upload || $projectstudy->expose_file == null) {
            $_SESSION['error'] = vars('ps_no_related');
            redirect($base_url);
            return;
        }
        $student = self::findStudent($projectstudy);
        if ($student == null) {
            $_SESSION['error'] = vars('ps_no_related');
            redirect($base_url);
            return;
        }
        $filename = $config['projectstudy_dir'] . $projectstudy->id . '/' . $projectstudy->expose_file;
        header("Cache-Control: public");
        header("Content-Description: File Transfer");
        header("Content-Disposition: attachment; filename=expose_" .
            $student->firstname . '_' . $student->lastname . '.pdf');
        header("Content-Type: application/pdf");
        readfile($filename);
    }
}
