<?php

namespace koinon\core_infrastructure\controllers;

use koinon\core_infrastructure\views\abschluss\AbschlussCreateView;
use koinon\core_infrastructure\views\abschluss\AbschlussDeleteView;
use koinon\core_infrastructure\views\abschluss\AbschlussEditView;
use koinon\core_infrastructure\views\abschluss\AbschlussOverviewView;
use koinon\models\common\study_program\Abschluss;

class AbschlussController
{
    public function index(string $action): void
    {
        global $request, $base_url;
        match ($action) {
            'overview' => $this->overview(),
            'edit' => $this->edit($request['db']['abschluss']),
            'new' => $this->create(),
            'delete' => $this->delete($request['db']['abschluss']),
            default => redirect($base_url),
        };
    }

    public function overview(): void
    {
        AbschlussOverviewView::render(Abschluss::all());
    }

    private function edit(int $id): void
    {
        global $base_url, $request;
        $abschluss = Abschluss::from_id($id);
        if (!$abschluss) {
            $_SESSION['error'] = vars('not_found');
            redirect($base_url);
            return;
        }
        $form = AbschlussEditView::render($abschluss);
        if ($form->isFilled()) {
            $abschluss->update(
                $request['db']['abschluss_id'],
                $request['db']['ab_name'],
                $request['db']['exchange_prog']
            );
            $_SESSION['success'] = vars('success_entriesupd');
            redirect($base_url);
        }
    }

    private function create(): void
    {
        global $base_url, $request;
        $form = AbschlussCreateView::render();
        if ($form->isFilled()) {
            Abschluss::create(
                $request['db']['abschluss_id'],
                $request['db']['ab_name'],
                $request['db']['exchange_prog']
            );
            $_SESSION['success'] = vars('success_entriesupd');
            redirect($base_url);
        }
    }

    private function delete(int $id): void
    {
        global $base_url;
        $abschluss = Abschluss::from_id($id);
        if (!$abschluss) {
            $_SESSION['error'] = vars('not_found');
            redirect($base_url);
            return;
        }
        $studiengang_count	= Abschluss::getRelatedStudiengang($id);
        if ($studiengang_count > 0) {
            $_SESSION['error']	= vars('cannot_delete');
            redirect($base_url);
            return;
        }
        $form = AbschlussDeleteView::render($abschluss);
        if ($form->isFilled()) {
            $abschluss->delete();
            $_SESSION['success'] = vars('entry_deleted');
            redirect($base_url);
        }
    }
}
