<?php

class PraktikumFieldController
{
    public function __construct(private readonly PraktikumFieldModel $model, private readonly PraktikumFieldView $view)
    {
    }

    public function getBaseUrl(): string
    {
        global $url_lang, $file_url;
        return $url_lang . $file_url;
    }

    public function index(array $request): void
    {
        if (isset($request['get']['new_field'])) {
            $this->handleNewField($request);
        } elseif (isset($request['get']['edit'])) {
            $this->handleEditField($request);
        } elseif (isset($request['get']['delete'])) {
            $this->handleDelete($request);
        } else {
            $this->handleFieldOverview();
        }
    }

    public function handleNewField(array $request): void
    {
        $fieldData = [
            'field_name_en' => $request['post']['field_name_en'] ?? '',
            'field_name' => $request['post']['field_name'] ?? '',
            'short' => $request['post']['short'] ?? '',
        ];
        $fieldValidation = fn (string $value): string => empty($value)
            ? vars("field_required_error")
            : (strlen($value) > 50 ? vars("character_exceed_error") : '');

        $add_ab = $this->view->renderNewField($this->getBaseUrl(), $this->getBaseUrl(), $fieldData, $fieldValidation);

        if ($add_ab->isFilled()) {
            if ($this->model->insertField($fieldData['field_name'], $fieldData['field_name_en'], $fieldData['short'])) {
                $_SESSION['success'] = vars('success_entriesupd');
                redirect($this->getBaseUrl());
            } else {
                $_SESSION['error'] = vars('database_error');
            }
        }
    }

    public function handleEditField(array $request): void
    {
        if (!isset($request['get']['edit']) || (int)$request['get']['edit'] <= 0) {
            $_SESSION['error'] = vars('not_found');
            redirect($this->getBaseUrl());
            return;
        }

        $fieldId = (int)$request['get']['edit'];
        $field = $this->model->getFieldById($fieldId);

        if (!$field) {
            $_SESSION['error'] = vars('not_found');
            redirect($this->getBaseUrl());
            return;
        }

        $fieldValidation = fn (string $value): string => empty($value) ? vars("field_required_error") : (strlen($value) > 50 ? vars("character_exceed_error") : '');

        $actionUrl = $this->getBaseUrl() . '?edit=' . $fieldId;
        $edit_conf = $this->view->renderEditField($field, $actionUrl, $fieldValidation);
        if ($edit_conf->isFilled()) {
            $fieldNameEn = $request['db']['field_name_en'] ?? '';
            $fieldName = $request['db']['field_name'] ?? '';
            $short = $request['db']['short'] ?? '';

            $isUpdated = $this->model->updateField($fieldId, $fieldName, $fieldNameEn, $short);

            if ($isUpdated) {
                $_SESSION['success'] = vars('success_entriesupd');
                redirect($this->getBaseUrl());
            } else {
                $_SESSION['error'] = vars('update_failed');
            }
        }
    }



    public function handleDelete(array $request): void
    {
        if (!isset($request['get']['delete']) || (int)$request['get']['delete'] <= 0) {
            $_SESSION['error'] = vars('not_found');
            redirect($this->getBaseUrl());
            return;
        }

        $fieldId = (int)$request['get']['delete'];
        $field = $this->model->getFieldById($fieldId);

        if (!$field) {
            $_SESSION['error'] = vars('not_found');
            redirect($this->getBaseUrl());
            return;
        }

        if (isset($request['db']['submit'])) {
            $isDeleted = $this->model->deleteField($fieldId);
            if ($isDeleted) {
                $_SESSION['success'] = vars('entry_deleted');
            } else {
                $_SESSION['error'] = vars('deleted_failed');
            }
            redirect($this->getBaseUrl());
        } else {
            $actionUrl = $this->getBaseUrl() . '?delete=' . $fieldId;
            $this->view->renderDelete($field, $actionUrl, $this->getBaseUrl());
        }
    }

    public function handleFieldOverview(): void
    {
        $lang   = $_GET['lg'] ?? 'de';
        $fields = $this->model->getAllActiveFields($lang);
        $this->view->renderFieldOverview($fields, $this->getBaseUrl());

    }

}
