<?php

namespace koinon\rights_mgmt\view;

use DateInput;
use DateMalformedStringException;
use DateTime;
use koinon\rights_mgmt\model\DTOs\ChairApprovalRequests;
use koinon\rights_mgmt\model\DTOs\ChairHead;
use koinon\rights_mgmt\model\DTOs\RightRequestWithOverview;
use PolyForm;
use TextArea;

class RightsChairOverviewView
{
    /**
     * @param PolyForm $approve_reject_form
     * @param string $url_ftp
     * @param string $url_lang
     * @param string $file_url
     * @param string $approval_type
     * @param array<string, array<string,string|int>> $request
     * @param array<string,string> $approval_text
     * @param object $role
     * @return PolyForm
     */
    public function approveRejectForm(PolyForm  $approve_reject_form, string $url_ftp, string $url_lang, string $file_url, string $approval_type, array $request, array $approval_text, object $role): PolyForm
    {

        require_once($url_ftp. 'templates/top.php');
        echo content(128);
        echo '<h2>'.$approval_text[$approval_type].'</h2>';
        echo '<p>'.vars('should_the').' '.vars('rechteanfrage').' <strong>"'.$role->title.'"</strong> für '.$role->lastname.', '.$role->firstname.' '.vars('really').' '.$approval_text[$approval_type].' '.vars('be_so').'?</p>';


        $approve_reject_form->initialize($url_lang.$file_url.'?type='.$approval_type.'&approve='.$request['get']['approve'], 'approved');
        $approve_reject_form->transact($approval_text[$approval_type], $url_lang.$file_url);
        return $approve_reject_form;
    }

    /**
     * @param string $url_ftp
     * @param string $url_lang
     * @param string $file_url
     * @param array<string, array<string,string|int>> $request
     * @param RightRequestWithOverview $role
     * @return PolyForm
     */
    public function deleteForm(string $url_ftp, string $url_lang, string $file_url, array $request, RightRequestWithOverview $role): PolyForm
    {
        require_once($url_ftp. 'templates/top.php');
        echo content(128);
        echo '<h2>'.vars('delete').'</h2>';
        echo '<p>'.vars('should_the').' '.vars('rechteanfrage').' <strong>"'.$role->title.'"</strong> '.vars('confirm_delete').'</p>';
        $del_lst_form = new PolyForm();
        $del_lst_form->initialize($url_lang.$file_url.'?del='.$request['get']['del'], 'deleted');
        $del_lst_form->transact(vars('delete'), $url_lang.$file_url);
        return $del_lst_form;
    }

    /**
     * @param string $url_lang
     * @param string $file_url
     * @param array<string, array<string,string|int>> $request
     * @param chairHead $chair_data
     * @param array<int, array<string, int|string|null>> $role_detail
     * @return PolyForm
     */
    public function requestForm(string $url_lang, string $file_url, array $request, chairHead $chair_data, array $role_detail): PolyForm
    {
        $edit_conf = new PolyForm();
        $edit_conf->initialize($url_lang . $file_url . '?request&requested_right=' . $request['db']['requested_right']);
        echo '<div style="margin-left: 5px;">' . content(128) . '</div>';

        echo '<h2>' . vars('permission_application') . '</h2>';

        $edit_conf->input_fixed(vars('chair'), $chair_data->chairName);
        if ($chair_data->chairId) {
            $edit_conf->input_fixed(vars('leitung'), $chair_data->lastname . ', ' . $chair_data->firstname);
        }
        $edit_conf->input_fixed(vars('title'), $role_detail[$request['db']['requested_right']]['title']);
        $edit_conf->input_fixed(vars('description'), $role_detail[$request['db']['requested_right']]['description']);

        // Date field with validation
        $edit_conf->add(
            (new DateInput('requested_limit'))
                ->setDefaultValue($request['db']['requested_limit'])
                ->setRequired()
                ->setValidation(function ($value) use ($role_detail, $request) {
                    $request_date = valid_date($value);
                    $today = new DateTime();
                    $datelimit = new DateTime('+' . $role_detail[$request['db']['requested_right']]['max_duration'] . ' months');
                    return !$request_date || $request_date > $datelimit || $request_date < $today

                        ? 'Please enter a valid date within the allowed limit.'
                        : 0;
                })
                ->setHelpText('max: ' . $role_detail[$request['db']['requested_right']]['max_duration'] . ' ' . vars('month'))
        );

        // Conditional text area for comment
        if ($role_detail[$request['db']['requested_right']]['comment_required'] == 1) {
            $edit_conf->add(
                (new TextArea('comment'))
                    ->setDefaultValue($request['db']['comment'] ?? '')
                    ->setRequired()
            );
        }

        // Transaction and button
        $edit_conf->transact(vars('submit'), $url_lang . $file_url . '?request');
        return $edit_conf;
    }

    /**
     * @param array<int, string> $categories
     * @param array<int|string, array<int, array<string, int|string|null>>> $roles
     * @param string $url_lang
     * @param string $file_url
     * @param string $url_ftp
     * @return void
     */
    public function overviewRequests(
        array $categories,
        array $roles,
        string $url_lang,
        string $file_url,
        string $url_ftp
    ): void {
        require_once($url_ftp . 'templates/top.php');
        echo content(128);

        foreach ($categories as $cid => $category) {
            if (isset($roles[$cid]) && count($roles[$cid]) > 0) {
                echo '<h2>' . $category . '</h2>';
                echo '<table class="table table-bordered">';
                echo '<thead><tr><th>' . vars('title') . '</th><th>' . vars('description') . '</th><th>' . vars('max_duration') . '</th><th>' . vars('action') . '</th></tr></thead>';

                foreach ($roles[$cid] as $rid => $role) {
                    echo '<tr>';
                    echo '<td class="col-sm-3">' . $role['title'] . '</td>';
                    echo '<td class="col-sm-5">' . $role['description'] . '</td>';
                    echo '<td>' . $role['max_duration'] . ' ' . vars('month') . '</td>';
                    echo '<td><a href="' . $url_lang . $file_url . '?request&requested_right=' . $rid . '" role="button" class="btn btn-primary"><span class="glyphicon glyphicon-plus" aria-hidden="true"></span> ' . vars('request') . '</a></td>';
                    echo '</tr>';
                }
                echo '</table>';
            }
        }

        echo '<p><a href="' . $url_lang . $file_url . '" class="btn btn-secondary">' . vars('back') . '</a></p>';
        require_once($url_ftp . 'templates/bottom.php');
    }

    /**
     * @param string $url_ftp
     * @param string $url_lang
     * @param string $file_url
     * @param bool $ls_admin
     * @param string $cur_view
     * @param array<string> $yesno
     * @param array<int, array<int,RightRequestWithOverview>>|array<int, array<int,ChairApprovalRequests>> $rightrequests
     * @return void
     * @throws DateMalformedStringException
     */
    public function overviewRightsPage(string $url_ftp, string $url_lang, string $file_url, bool $ls_admin, string $cur_view, array $yesno, array $rightrequests): void
    {
        require_once($url_ftp . 'templates/top.php');
        echo content(128);

        if ($ls_admin) {
            echo '<br>';
            echo '<ul class="nav nav-tabs" role="tablist">';
            echo '<li class="nav-item"><a class="nav-link';
            if ($cur_view == 'request') {
                echo ' active';
            }
            echo '" href="'.$url_lang.$file_url.'?v=request">'.vars('request').'</a></li>';
            echo '<li class="nav-item"><a class="nav-link';
            if ($cur_view == 'approval') {
                echo ' active';
            }
            echo '" href="'.$url_lang.$file_url.'?v=approval">'.vars('approval').'</a></li>';
            echo '</ul>';

            echo '<p></p>';
        }
        if ($cur_view == 'request') {
            echo '<p><a href="'.$url_lang.$file_url.'?request" class="btn btn-primary" role="button"><span class="glyphicon glyphicon-plus" aria-hidden="true"></span> '.vars('add_rights').'</a></p>';


            echo '<h2>'.vars('pending').'</h2>';
            if (!isset($rightrequests[1])) {
                echo '<p>'.vars('no_data').'</p>';
            } else {
                echo '<table class="table table-bordered">';
                echo '<thead><tr><th>'.vars('title').'</th><th>'.vars('requested_limit').'</th><th>'.vars('request_initiated').'</th><th>'.vars('request_approved').'</th><th>'.vars('assigned').'</th><th>'.vars('action').'</th></tr></thead>';
                $pendingRequests = $rightrequests[1];
                foreach ($pendingRequests as $id => $request_pending) {
                    echo '<tr>';
                    echo '<td>' . $request_pending->title . '</td>';
                    echo '<td>' . $request_pending->requested_limit . '</td>';
                    echo '<td>' . (new DateTime($request_pending->request_initiated))->format('d.m.Y') . '</td>';
                    echo '<td>' . $yesno[$request_pending->approved] . '</td>';
                    echo '<td>' . $yesno[0] . '</td>';
                    echo '<td><a href="' . $url_lang . $file_url . '?del=' . $id . '" role="button" class="btn btn-danger"><span class="glyphicon glyphicon-trash" aria-hidden="true"></span> ' . vars('delete') . '</a></td>';
                    echo '</tr>';
                }
                echo '</table>';
            }

            echo '<h2>'.vars('data_complete').'</h2>';
            if (!isset($rightrequests[2])) {
                echo '<p>'.vars('no_data').'</p>';
            } else {
                echo '<table class="table table-bordered">';
                echo '<thead><tr><th>'.vars('title').'</th><th>'.vars('description').'</th><th>'.vars('requested_limit').'</th></tr></thead>';
                foreach ($rightrequests[2] as $id => $right_complete) {
                    echo '<tr>';
                    echo '<td>'.$right_complete->title.'</td>';
                    echo '<td>'.$right_complete->description.'</td>';
                    echo '<td>'.$right_complete->requested_limit.'</td>';
                    echo '</tr>';
                }
                echo '</table>';
            }

            echo '<h2>'.vars('expired').'</h2>';
            if (!isset($rightrequests[3]) or count($rightrequests[3]) < 1) {
                echo '<p>'.vars('no_data').'</p>';
            } else {
                echo '<table class="table table-bordered">';
                echo '<thead><tr><th>'.vars('title').'</th><th>'.vars('description').'</th><th>'.vars('requested_limit').'</th></tr></thead>';
                foreach ($rightrequests[3] as $id => $right_expire) {
                    echo '<tr>';
                    echo '<td>'.$right_expire->title.'</td>';
                    echo '<td>'.$right_expire->description.'</td>';
                    echo '<td>'.$right_expire->requested_limit.'</td>';
                    echo '</tr>';
                }
                echo '</table>';
            }
        }

        if ($cur_view == 'approval') {


            echo '<h2>'.vars('pending').'</h2>';
            if (!isset($rightrequests[0]) or count($rightrequests[0]) < 1) {
                echo '<p>'.vars('no_data').'</p>';
            } else {
                echo '<table class="table table-bordered">';
                echo '<thead><tr><th>'.vars('user').'</th><th>'.vars('chair').'</th><th>'.vars('title').'</th><th>'.vars('description').'</th><th>'.vars('requested_limit').'</th><th>'.vars('action').'</th></tr></thead>';
                foreach ($rightrequests[0] as $id => $right_pending) {
                    echo '<tr>';
                    echo '<td>'.$right_pending->lastname .', '. $right_pending->firstname.'</td>';
                    echo '<td>'.$right_pending->shortname.'</td>';
                    echo '<td>'.$right_pending->title.'</td>';
                    echo '<td>'.$right_pending->description.'</td>';
                    echo '<td>'.$right_pending->requested_limit->format('d.m.Y').'</td>';
                    echo '<td><a href="'.$url_lang.$file_url.'?approve='.$id.'&type=a" role="button" class="btn btn-success"><span class="glyphicon glyphicon-check" aria-hidden="true"></span> '.vars('approve').'</a> ';
                    echo '<a href="'.$url_lang.$file_url.'?approve='.$id.'&type=r" role="button" class="btn btn-danger"><span class="glyphicon glyphicon-trash" aria-hidden="true"></span> '.vars('reject').'</a></td>';
                    echo '</tr>';
                }
                echo '</table>';
            }

            echo '<h2>'.vars('data_complete').'</h2>';
            if (!isset($rightrequests[1]) or count($rightrequests[1]) < 1) {
                echo '<p>'.vars('no_data').'</p>';
            } else {
                echo '<table class="table table-bordered">';
                echo '<thead><tr><th>'.vars('user').'</th><th>'.vars('chair').'</th><th>'.vars('title').'</th><th>'.vars('description').'</th><th>'.vars('requested_limit').'</th></tr></thead>';
                foreach ($rightrequests[1] as $id => $right_complete) {
                    echo '<tr>';
                    echo '<td>'.$right_complete->lastname .', '. $right_complete->firstname.'</td>';
                    echo '<td>'.$right_complete->shortname.'</td>';
                    echo '<td>'.$right_complete->title.'</td>';
                    echo '<td>'.$right_complete->description.'</td>';
                    echo '<td>'.$right_complete->requested_limit->format('d.m.Y').'</td>';
                    echo '</tr>';
                }
                echo '</table>';
            }

        }

        require_once($url_ftp . 'templates/bottom.php');
    }
}
