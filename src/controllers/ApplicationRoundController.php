<?php

namespace controllers;

//Business logic
//Handles the logic from the original file's conditional blocks (if statements)
//Maps to these original sections:
//Standard view (no GET parameters)
//Add functionality (isset($request['get']['add']))
//Edit functionality (isset($request['get']['edit']))
//Delete functionality (isset($request['get']['del']))
use models\ApplicationRoundModel;

define('BASE_PATH', realpath(__DIR__));
require_once(BASE_PATH . '/../models/ApplicationRoundModel.php');
require_once(BASE_PATH . '/../views/ApplicationRoundView.php');

class ApplicationRoundController
{
    private $model;
    private $view;

    public function __construct($db)
    {
        $this->model = new ApplicationRoundModel($db);
        $this->view = new \ApplicationRoundView();
    }

    public function index(): void
    {
        $rounds = $this->model->getAllActiveRounds();
        $roundsData = [];

        while ($round = $rounds->fetch_assoc()) {
            $round['module_count'] = $this->model->getModuleCountForRound($round['id']);
            $roundsData[] = $round;
        }

        $this->view->displayList($roundsData);
    }

    //    public function add(): void
    //    {
    //        $semesters = $this->model->getAllActiveSemesters();
    //
    //        if (isset($_POST['added'])) {
    //            if ($this->validateRoundData()) {
    //                $startTime = $this->parseDateTime($_POST['date_start_round'], '00:00:01');
    //                $endTime = $this->parseDateTime($_POST['date_end_round'], '23:59:59');
    //                $sortedName = preg_replace('/[^A-Za-z0-9\-]/', '', (string) $_POST['sort_name']);
    //
    //                $this->model->createRound(
    //                    $semesters[$_POST['semester']],
    //                    $sortedName,
    //                    $startTime,
    //                    $endTime
    //                );
    //
    //                $_SESSION['success'] = vars('prop_round_added');
    //                redirect($GLOBALS['url_lang'].'Module-Management/Application-Rounds/');
    //            }
    //        }
    //
    //        $this->view->displayForm($semesters);
    //    }
    public function add(): void
    {
        $semesters = $this->model->getAllActiveSemesters();

        if (isset($_POST['added'])) {
            if ($this->validateRoundData()) {
                $this->processAndCreateRound($semesters);
                return;
            }
        }

        $this->view->displayForm($semesters);
    }
    private function processAndCreateRound(array $semesters): void
    {
        $startTime = $this->parseDateTime($_POST['date_start_round'], '00:00:01');
        $endTime = $this->parseDateTime($_POST['date_end_round'], '23:59:59');
        $sortedName = $this->sanitizeSortName($_POST['sort_name']);

        $this->model->createRound(
            $semesters[$_POST['semester']],
            $sortedName,
            $startTime,
            $endTime
        );

        $this->setSuccessAndRedirect();
    }

    private function sanitizeSortName(string $name): string
    {
        return preg_replace('/[^A-Za-z0-9\-]/', '', $name);
    }

    private function setSuccessAndRedirect(): void
    {
        $_SESSION['success'] = vars('prop_round_added');
        redirect($GLOBALS['url_lang'].'Module-Management/Application-Rounds/');
    }

    public function edit($id): void
    {
        $round = $this->model->getRoundById($id);
        $semesters = $this->model->getAllActiveSemesters();

        if (!$round) {
            $_SESSION['error'] = vars('data_404');
            redirect($GLOBALS['url_lang'].'Module-Management/Application-Rounds/');
        }

        if (isset($_POST['edited'])) {
            if ($this->validateRoundData()) {
                $startTime = $this->parseDateTime($_POST['date_start_round'], '00:00:01');
                $endTime = $this->parseDateTime($_POST['date_end_round'], '23:59:59');
                $sortedName = preg_replace('/[^A-Za-z0-9\-]/', '', (string) $_POST['sort_name']);

                $this->model->updateRound(
                    $id,
                    $semesters[$_POST['semester']],
                    $sortedName,
                    $startTime,
                    $endTime
                );

                $_SESSION['success'] = vars('prop_round_edited');
                redirect($GLOBALS['url_lang'].'Module-Management/Application-Rounds/');
            }
        }

        $this->view->displayEditForm($round, $semesters);
    }

    public function delete($id): void
    {
        if (isset($_POST['deleted'])) {
            $this->model->deleteRound($id);
            $_SESSION['success'] = vars('prop_round_deleted');
            redirect($GLOBALS['url_lang'].'Module-Management/Application-Rounds/');
        }

        $round = $this->model->getRoundById($id);
        $this->view->displayDeleteConfirmation($round);
    }

    private function validateRoundData()
    {
        return !empty($_POST['semester']) &&
            !empty($_POST['sort_name']) &&
            !empty($_POST['date_start_round']) &&
            !empty($_POST['date_end_round']);
    }

    private function parseDateTime($date, $time)
    {
        $parts = explode('.', (string) $date);
        if (count($parts) != 3) {
            $tmp = explode('-', (string) $date);
            $parts = [$tmp[2], $tmp[1], $tmp[0]];
        }
        [$hour, $minute, $second] = explode(':', (string) $time);
        return mktime($hour, $minute, $second, $parts[1], $parts[0], $parts[2]);
    }
}
