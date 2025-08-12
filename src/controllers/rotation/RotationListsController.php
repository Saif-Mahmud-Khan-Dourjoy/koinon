<?php



class RotationListsController
{
    public string $url_lang;
    public string $file_url;
    public string $url_ftp;
    public array $userdata;
    public array $lists;
    public function __construct(private readonly RotationListsView $view, private readonly RotationListsModel $model, private readonly array $request)
    {
        global $url_lang, $file_url, $url_ftp, $userdata;
        $this->url_lang = $url_lang;
        $this->file_url = $file_url;
        $this->url_ftp = $url_ftp;
        $this->userdata = $userdata;

        $this->loadData($this->request);

    }

    public function loadData($request): void
    {
        $lists_req = $this->model->getRotationLists();
        while ($lists_tmp = $lists_req->fetch_assoc()) {
            $this->lists[$lists_tmp['id']]['text'] = $lists_tmp['text'];
            $this->lists[$lists_tmp['id']]['tag'] = $lists_tmp['tag'];
            $this->lists[$lists_tmp['id']]['faktor'] = $lists_tmp['faktor'];
            $this->lists[$lists_tmp['id']]['slots'] = $lists_tmp['amount'];
        }
    }

    public function handleRequest($request): void
    {


        if (isset($request['get']['del'])) {
            $this->deleteRotationLists($request);
        }

        if (isset($request['get']['new'])) {
            $this->addRotationLists($request);
        }

        if (isset($request['get']['edit'])) {
            $this->editRotationLists($request);
        }

        if (isset($request['get']['org'])) {
            $this->organizeRotationLists($request);
        }

        if (!isset($request['get']['org']) and !isset($request['get']['new']) and !isset($request['get']['edit']) and !isset($request['get']['del'])) {

            $this->overview();
        }
    }

    public function deleteRotationLists($request): void
    {

        if (isset($request['post']['deleted'])) {
            $rotationId = $request['get']['del'];
            $this->model->deactivateRotation($rotationId);
            $this->model->deleteAssignedRotations($rotationId);
            $_SESSION['success']    =    'Aufgabe gelöscht!';
            redirect($this->url_lang . $this->file_url);
        }
        if (!isset($request['post']['deleted'])) {
            require_once($this->url_ftp . 'templates/top.php');
            $this->view->renderDeleteRotation($this->url_lang, $this->file_url, $this->lists);
            require_once($this->url_ftp . 'templates/bottom.php');
        }
    }

    public function addRotationLists($request): void
    {

        $request['post']['name'] ??= '';
        $request['post']['tag'] ??= '';
        $request['post']['faktor'] ??= '1';
        $request['post']['slots'] ??= '1';


        // Define form fields and their default values
        $fields = [
            'name' => $request['post']['name'],
            'tag' => $request['post']['tag'],
            'faktor' => $request['post']['faktor'],
            'slots' => $request['post']['slots']
        ];

        // Function to handle validation
        $validateField = fn ($value) => empty($value) ? vars('correct_entries') : false;

        $new_task = new PolyForm();

        $new_task = $this->view->renderNewRotation($new_task, $fields, $validateField);

        if ($new_task->isFilled()) {
            // Sanitize inputs
            $name = $request['post']['name'];
            $tag = $request['post']['tag'];
            $faktor = $request['post']['faktor'];
            $slots = $request['post']['slots'];

            if (empty($name) || empty($tag) || empty($faktor) || empty($slots)) {
                $_SESSION['error'] = vars('correct_entries');
            } else {
                $success = $this->model->addRotation($name, $tag, $faktor, $slots);
                if ($success) {
                    $_SESSION['success'] = vars('success');
                    redirect($this->url_lang . $this->file_url);
                } else {
                    $_SESSION['error'] = vars('not_found');
                    redirect($this->url_lang . $this->file_url);
                }
            }
        }
    }

    public function editRotationLists($request): void
    {
        $rotationId = (int)($request['db']['edit'] ?? 0);
        if ($rotationId <= 0) {
            return;
        }

        $rotationData = $this->model->getRotationById($rotationId);

        if (!$rotationData) {
            $_SESSION['error'] = vars('not_found');
            redirect($this->url_lang . $this->file_url);
        }

        // Populate request fields with existing data if not already set
        $request['db']['name'] ??= $rotationData['text'];
        $request['db']['tag'] ??= $rotationData['tag'];
        $request['db']['faktor'] ??= $rotationData['faktor'];
        $request['db']['slots']  ??= $rotationData['amount'];

        // Ensure all necessary fields exist

        foreach (['name', 'tag', 'faktor', 'slots'] as $field) {
            $request['db'][$field] ??= '';
        }

        $edit_task = new PolyForm();

        $this->view->renderEditRotation($edit_task, $rotationId, $rotationData);

        if ($edit_task->isFilled()) {

            $name = $request['db']['name'];
            $tag = $request['db']['tag'];
            $faktor = $request['db']['faktor'];
            $slots = $request['db']['slots'];

            if (empty($name) || empty($tag) || empty($faktor) || empty($slots)) {
                $_SESSION['error'] = vars('correct_entries');
                return;
            }

            $updated = $this->model->updateRotation($name, $tag, $faktor, $slots, $rotationId);
            if ($updated) {
                $_SESSION['success'] = vars('success');
                ;
            } else {
                $_SESSION['error'] = vars('not_found');
            }

            redirect($this->url_lang . $this->file_url);
        }
    }

    public function organizeRotationLists($request): void
    {
        $orgId = (int)($request['get']['org'] ?? 0);

        if ($orgId <= 0) {
            $_SESSION['error'] = vars('not_found');
            redirect($this->url_lang . $this->file_url);
        }

        // Handle chair assignment (add or remove)
        if (isset($request['get']['new'], $request['db']['chair'], $request['db']['org'])) {
            $chairId = (int)$request['db']['chair'];
            $rotationId = (int)$request['db']['org'];

            if ($request['get']['new'] == 1) {
                $this->model->assignChairToRotation($chairId, $rotationId);
            } else {
                $this->model->removeChairFromRotation($chairId, $rotationId);
            }
        }

        // Fetch all chairs with assignment status
        $chairs = $this->model->getChairs();
        $data = [];

        foreach ($chairs as $chair) {
            $isAssigned = $this->model->checkAssignment($chair['id'], $orgId);
            $data[] = [
                'id' => $chair['id'],
                'shortname' => $chair['shortname'],
                'lrz' => $chair['lrz'],
                'title_short' => $chair['title_short'],
                'assigned' => $isAssigned,
            ];
        }

        require_once($this->url_ftp . 'templates/top.php');
        $this->view->renderOrgTable($orgId, $this->lists, $data);
        require_once($this->url_ftp . 'templates/bottom.php');
    }

    public function overview(): void
    {

        // Add assignment counts to each task in $this->lists
        $tasksWithCounts = [];

        foreach ($this->lists as $taskId => $task) {
            $assignmentCount = $this->model->getAssignmentCountByRotationId($taskId);

            $tasksWithCounts[$taskId] = array_merge($task, [
                'assignment_count' => $assignmentCount
            ]);
        }

        require_once($this->url_ftp . 'templates/top.php');
        $this->view->renderAllTasks($tasksWithCounts);
        require_once($this->url_ftp . 'templates/bottom.php');
    }


}
