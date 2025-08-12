<?php

class RotationListsView
{
    public string $url_lang;
    public string $file_url;
    public string $url_ftp;
    public array $userdata;

    public function __construct()
    {
        global $url_lang, $file_url, $url_ftp, $userdata;
        $this->url_lang = $url_lang;
        $this->file_url = $file_url;
        $this->url_ftp = $url_ftp;
        $this->userdata = $userdata;
    }
    public function renderDeleteRotation($url_lang, $file_url, $lists): void
    {
        global $request;

        echo '<h2>' . vars('del_task') . '</h2>';
        echo '<p>' . vars('should_task') . ' <strong>"' . $lists[$request['get']['del']]['text'] . '"</strong> ' . vars('confirm_delete') . '</p>';
        $del_task = new Form();
        $del_task->initialize($url_lang . $file_url . '?del=' . $request['db']['del'], 'deleted');
        $del_task->transact(vars('delete'), $url_lang . $file_url);

    }

    public function renderNewRotation($new_task, $fields, $validateField): PolyForm
    {

        echo '<h2>' . vars('new_task') . '</h2>';

        $new_task->initialize($this->url_lang . $this->file_url . '?new', 'added');

        foreach ($fields as $fieldName => $defaultValue) {
            $new_task->add(
                (new FormField($fieldName))
                    ->setDefaultValue($defaultValue)
                    ->setValidation($validateField)
            );
        }

        $new_task->transact('add', $this->url_lang . $this->file_url);

        return $new_task;
    }

    public function renderEditRotation(PolyForm $form, int $editId, array $rotationData): PolyForm
    {
        echo '<h2>' . vars('chg_task') . '</h2>';

        $form->initialize($this->url_lang . $this->file_url . '?edit=' . $editId, 'edited');

        // Function to handle validation
        $validateField = fn ($value) => empty($value) ? vars('correct_entries') : false;

        // Define fields to be added
        $fields = [
            'name'   => $rotationData['text'],
            'tag'    => $rotationData['tag'],
            'faktor' => $rotationData['faktor'],
            'slots'  => $rotationData['amount'],
        ];

        // Loop through fields and add them with validation
        foreach ($fields as $fieldName => $defaultValue) {
            $form->add(
                (new FormField($fieldName))
                    ->setDefaultValue($defaultValue)
                    ->setValidation($validateField)
            );
        }

        $form->transact(vars('edit'), $this->url_lang . $this->file_url);

        return $form;
    }


    public function renderOrgTable(int $orgId, array $lists, array $chairs): void
    {
        global $request;

        echo '<h1>'.$lists[$orgId]['text'].'</h1>';

        echo '<table class="table table-striped sortableTable">';
        $table_headers = ['text','text','text'];
        tableSorter($table_headers);
        echo '<thead><tr><th class="sortable">'.vars('chair').'</th><th class="sortable">'.vars('org_id').'</th><th class="sortable">Department</th><th>'.vars('assignments').'</th></tr></thead>';
        echo'<tbody id="change_assignment">';
        foreach ($chairs as $chair) {
            $isAssigned = (bool)($chair['assigned'] ?? false);
            $assignmentText = $isAssigned ? 'Ja' : 'Nein';
            $buttonClass = $isAssigned ? 'btn-success' : 'btn-danger';
            $jsClass = $isAssigned ? 'unassign' : 'assign';


            echo '<tr><td>'.$chair['shortname'].'</td>';
            echo '<td>'.$chair['lrz'].'</td>';
            echo '<td>'.$chair['title_short'].'</td>';
            echo '<td><span id="'.$chair['id'].'"><a class="btn '.$buttonClass.' '.$jsClass.'" data-lid="'.$chair['id'].'" data-taskid="'.$request['db']['org'].'">'.$assignmentText.'</a></span></td>';
            echo '</tr>';
        }

        echo '</tbody></table>';

        echo '<p><a href="'.$this->url_lang.$this->file_url.'" class="btn btn-primary">'.vars('back').'</a></p>';
        ;
    }

    public function renderAllTasks(array $tasks): void
    {

        echo '<h1>'.vars('task').'</h1>';

        echo '<p><a href="'.$this->url_lang.$this->file_url.'?new" class="btn btn-primary" role="button"><span class="glyphicon glyphicon-plus" aria-hidden="true"></span> '.vars('new_task').'</a></p>';

        echo '<table class="table table-striped sortableTable">';

        $table_headers = ['text', 'text', 'text'];
        tableSorter($table_headers);

        echo '<tr><th class="sortable">'.vars('task').'</th><th class="sortable">Slots</th><th class="sortable">Bonus</th><th>'.vars('assignments').'</th><th>'.vars('actions').'</th></tr>';
        foreach ($tasks as $taskId => $task) {
            $count = (int)($task['assignment_count'] ?? 0);
            echo '<tr>';
            echo '<td>'.$task['text'].'</td>';
            echo '<td>'.$task['slots'].'</td>';
            echo '<td>'.$task['faktor'].'</td>';
            echo '<td><a href="'.$this->url_lang.$this->file_url.'?org='.$taskId.'" class="btn btn-primary">'.$count.' '.vars('units').'</a></td>';
            echo '<td><a href="'.$this->url_lang.$this->file_url.'?edit='.$taskId.'" class="btn btn-primary" role="button"><span class="glyphicon glyphicon-edit" aria-hidden="true"></span> '.vars('edit_data').'</a> <a href="'.$this->url_lang.$this->file_url.'?del='.$taskId.'" class="btn btn-danger" role="button"><span class="glyphicon glyphicon-trash" aria-hidden="true"></span> '.vars('delete').'</a></td>';
            echo '</tr>';
        }
        echo '</table>';
    }
}
