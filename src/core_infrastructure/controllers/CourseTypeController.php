<?php

namespace koinon\core_infrastructure\controllers;

use koinon\core_infrastructure\views\course_type\CourseTypeCreateView;
use koinon\core_infrastructure\views\course_type\CourseTypeDeleteView;
use koinon\core_infrastructure\views\course_type\CourseTypeEditView;
use koinon\core_infrastructure\views\course_type\CourseTypeOverviewView;
use koinon\lehrdeputat\model\CourseType;

class CourseTypeController
{
    public function index(string $action): void
    {
        global $request, $base_url;
        match ($action) {
            'overview' => $this->overview(),
            'edit' => $this->edit($request['db']['course_type']),
            'new' => $this->create(),
            'delete' => $this->delete($request['db']['course_type']),
            default => redirect($base_url),
        };
    }

    private function overview(): void
    {
        CourseTypeOverviewView::render();
    }

    private function edit(int $course_type_id): void
    {
        global $base_url, $request;
        $course_type = CourseType::fromId($course_type_id);
        if (!$course_type) {
            $_SESSION['error'] = vars('not_found');
            redirect($base_url);
            return;
        }
        $form = CourseTypeEditView::render($course_type);
        if (!$form->isFilled()) {
            return;
        }
        $tumonline_keys = [];
        if (isset($request['db']['tumonline_keys'])) {
            if (isset($request['db']['additional_tumonline_keys'])) {
                $tumonline_keys =  array_unique([
                    ...$request['db']['tumonline_keys'],
                    ...explode(',', (string) $request['db']['additional_tumonline_keys']),
                ]);
            } else {
                $tumonline_keys = [ ...$request['db']['tumonline_keys']];
            }
        } else {
            if (isset($request['db']['additional_tumonline_keys'])) {
                $tumonline_keys = [ $request['db']['additional_tumonline_keys']];
            }
        }
        $course_type->update(
            $request['db']['title_de'],
            $request['db']['title_en'],
            $request['db']['shortname'],
            $tumonline_keys,
            $request['db']['description'],
            floatval($request['db']['faktor']),
            /** @var array<string, array<string,string|int>> $request */
            in_array("EX", $request['db']['tumonline_keys'] ?? [], true) ? 2 : 1
        );
        $_SESSION['success'] = vars('success_entriesupd');
        redirect($base_url);
    }

    private function create(): void
    {
        global $request, $base_url;
        $form = CourseTypeCreateView::render();
        if (!$form->isFilled()) {
            return;
        }
        $tumonline_keys = [];
        if (isset($request['db']['tumonline_keys'])) {
            if (isset($request['db']['additional_tumonline_keys'])) {
                $tumonline_keys =  array_unique([
                    ...$request['db']['tumonline_keys'],
                    ...explode(',', (string) $request['db']['additional_tumonline_keys']),
                ]);
            } else {
                $tumonline_keys = [ ...$request['db']['tumonline_keys']];
            }
        } else {
            if (isset($request['db']['additional_tumonline_keys'])) {
                $tumonline_keys = [$request['db']['additional_tumonline_keys']];
            }
        }
        CourseType::create(
            $request['db']['title_de'],
            $request['db']['title_en'],
            $request['db']['shortname'],
            $tumonline_keys,
            $request['db']['description'],
            floatval($request['db']['faktor']),
            /** @var array<string, array<string,string|int>> $request */
            in_array("EX", $request['db']['tumonline_keys'], true) ? 2 : 1
        );
        $_SESSION['success'] = vars('success_entriesupd');
        redirect($base_url);
    }

    private function delete(int $course_type_id): void
    {
        global $base_url;
        $course_type = CourseType::fromId($course_type_id);
        if (!$course_type) {
            $_SESSION['error'] = vars('not_found');
            redirect($base_url);
            return;
        }
        $form = CourseTypeDeleteView::render($course_type);
        if (!$form->isFilled()) {
            return;
        }
        $course_type->delete();
        $_SESSION['success'] = vars('entry_deleted');
        redirect($base_url);
    }
}
