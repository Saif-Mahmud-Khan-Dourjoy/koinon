<?php

class RotationAssignController
{
    public function __construct(protected RotationAssignModel $model, protected RotationAssignView $view, protected string $url_lang, protected string $file_url, protected string $url_ftp)
    {
    }

    public function handleRequest(array $request): void
    {
        if (isset($request['get']['new'])) {
            $this->create($request);
        } elseif (isset($request['get']['view'])) {
            $this->view($request);
        } else {
            $this->index();
        }
    }

    public function create(array $request): void
    {
        $lists = $this->model->getActiveLists();
        $newyear = $this->model->getNextAssignableYear();

        $notzugeteilt_penalty = 30;
        $assignment_bonus = 10;
        $limit_notinrow = 10;

        if ((isset($request['db']['calculate']) || isset($request['db']['store_results'])) &&
            (empty($request['post']['endyear']) || (int)$request['post']['endyear'] < $newyear)) {
            unset($request['db']['calculate']);
            unset($request['db']['store_results']);
            $request['sess']['error'] = vars('enter_valid_data');
        }

        // STORE RESULTS handler
        if (isset($request['db']['store_results'])) {
            $addqry = '';
            $endyear = (int)$request['post']['endyear'];
            for ($current_year = $newyear; $current_year <= $endyear; $current_year++) {
                foreach ($lists as $listkey => $list) {
                    for ($n = 1; $n <= $list['amount']; $n++) {
                        $key = 'rot_' . $current_year . '_' . $listkey . '_' . $n;
                        $value = $request['db'][$key];
                        $addqry .= "INSERT INTO rotation__zuteilung (lehrstuhl_id, rotation_id, year, slot) VALUES('$value', '$listkey', '$current_year', '$n');";
                    }
                }
            }
            $this->model->storeAssignments($addqry);
            $_SESSION['success'] = vars('rotaassigned');
            redirect($this->url_lang . $this->file_url);
            return;
        }

        // CALCULATE button: user submitted config form
        $form = new PolyForm();
        $form->initialize($this->url_lang . $this->file_url . '?new');

        if ($form->isFilled()) {

            $endyear = (int)$request['post']['endyear'];
            $limit_notinrow = (int)$request['post']['max_iterationen'];
            $notzugeteilt_penalty = (int)$request['post']['penalty_noteingeteilt'];
            $assignment_bonus = (int)$request['post']['bonus_zuweisung'];

            $result = $this->model->calculateAssignments(
                $lists,
                $newyear,
                $endyear,
                $limit_notinrow,
                $notzugeteilt_penalty,
                $assignment_bonus
            );

            $this->view->renderAssignmentResults(
                $lists,
                $newyear,
                $endyear,
                $limit_notinrow,
                $notzugeteilt_penalty,
                $assignment_bonus,
                $result['lst'],
                $result['weight_rotation'],
                $result['zutls'],
                $result['list_assignment'],
                $result['assigned_points'],
                $result['selected_chair'],
                $result['it_max'],
                $this->url_lang,
                $this->file_url
            );
            return;
        }

        // First-time page load (show Calculate form)
        $this->view->renderCreateForm(
            $request,
            $newyear,
            $notzugeteilt_penalty,
            $assignment_bonus,
            $limit_notinrow,
            $this->url_lang,
            $this->file_url
        );
    }


    public function view(array $request): void
    {
        $rotation_id = (int)$request['db']['view'];
        $lists = $this->model->getActiveLists();

        if (!isset($lists[$rotation_id])) {
            $this->view->renderError(vars('invalid_act'));
            return;
        }

        $years_result = $this->model->getYearsForView($rotation_id);
        $this->view->renderViewDetails($rotation_id, $lists[$rotation_id], $years_result, $this->model, $this->url_lang, $this->file_url, $this->url_ftp);
    }

    public function index(): void
    {
        $lists = $this->model->getActiveLists();
        $this->view->renderListOverview($lists, $this->model, $this->url_lang, $this->file_url, $this->url_ftp);
    }
}
