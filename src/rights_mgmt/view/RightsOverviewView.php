<?php

namespace koinon\rights_mgmt\view;

use DateMalformedStringException;
use DateTime;
use koinon\rights_mgmt\model\DTOs\ChairApprovalRequests;
use PolyForm;
use TextArea;

class RightsOverviewView
{
    /**
     * Renders the right overview page
     *
     * @param array<int, string> $right_status
     * @param array<int, string> $categories
     * @param array<int, string> $right_select
     * @param int $status
     * @param int $cat
     * @param int $role
     * @param array<int, array<string, string>> $rights
     * @param array<int, array<int, array<string, mixed>>> $right_list
     * @param string $url_ftp
     * @param string $to_base_url
     * @param string $url_lang
     * @param string $file_url
     * @return void
     * @throws DateMalformedStringException
     */
    public function renderOverview(
        array $right_status,
        array $categories,
        array $right_select,
        int $status,
        int $cat,
        int $role,
        array $rights,
        array $right_list,
        string $url_ftp,
        string $to_base_url,
        string $url_lang,
        string $file_url
    ): void {
        require_once($url_ftp . 'templates/top.php');
        echo content(130);
        $this->renderFilters($right_status, $categories, $right_select, $status, $cat, $role);
        $this->renderRightsTables($rights, $right_list, $status, $to_base_url, $url_lang, $file_url);

        require_once($url_ftp . 'templates/bottom.php');
    }

    /**
     * @param array<int, string> $right_status
     * @param array<int, string> $categories
     * @param array<int, string> $right_select
     * @param int $status
     * @param int $cat
     * @param int $role
     */
    private function renderFilters(array $right_status, array $categories, array $right_select, int $status, int $cat, int $role): void
    {
        echo '<div class="card">';
        echo '<div class="card-header md-3">Filter</div>';
        echo '<div class="card-body">';
        echo '<form class="row g-3" method="get">';
        echo '<div class="row mb-3">';
        // Status filter
        echo '<div class="col-md-3">';
        echo '<select id="status" name="status" class="form-select mt-3" onchange="window.location.href=\'?status=\' + this.options[this.selectedIndex].value">';
        foreach ($right_status as $key => $title) {
            echo '<option value="' . $key . '"' .
                ($key == $status ? ' selected' : '') .
                '>' . $title . '</option>';
        }
        echo '</select>';
        echo '</div>';

        // Category filter
        echo '<div class="col-sm-3">';
        echo '<select id="cat" name="cat" class="form-select mt-3" onchange="window.location.href=\'?cat=\' + this.options[this.selectedIndex].value">';
        echo '<option value="0">' . vars('all_categories') . '</option>';
        foreach ($categories as $key => $title) {
            if ($key != 0) {
                echo '<option value="' . $key . '"' .
                    ($key == $cat ? ' selected' : '') .
                    '>' . $title . '</option>';
            }
        }
        echo '</select>';
        echo '</div>';

        // Role filter
        echo '<div class="col-sm-6">';
        echo '<select id="r" name="r" class="form-select mt-3" onchange="window.location.href=\'?r=\' + this.options[this.selectedIndex].value">';
        echo '<option value="0">' . vars('all_roles') . '</option>';
        foreach ($right_select as $key => $title) {
            if ($key != 0) {
                echo '<option value="' . $key . '"' .
                    ($key == $role ? ' selected' : '') .
                    '>' . $title . '</option>';
            }
        }
        echo '</select>';
        echo '</div>';

        echo '</div>';
        echo '</form>';
        echo '</div>';
        echo '</div>';
    }

    /**
     * @param array<int, array<string, string>> $rights
     * @param array<int, array<int, array<string, mixed>>> $right_list
     * @param  int  $status
     * @param string $to_base_url
     * @param string $url_lang
     * @param string $file_url
     * @throws DateMalformedStringException
     */
    private function renderRightsTables(
        array $rights,
        array $right_list,
        int $status,
        string $to_base_url,
        string $url_lang,
        string $file_url
    ): void {
        foreach ($rights as $rid => $right) {
            echo '</br><h3>' . $right['title'] . '</h3>';
            echo '<p>' . nl2br($right['internal_note']) . '</p>';
            echo '<table class="table table-bordered sortableTable">';

            $table_headers = ['text', 'text', 'text', 'dates'];
            tableSorter($table_headers);

            echo '<thead><tr>';
            echo '<th class="sortable">' . vars('name') . '</th>';
            echo '<th class="sortable">' . vars('username') . '</th>';
            echo '<th class="sortable">' . vars('chair') . '</th>';
            echo '<th class="sortable">' . vars('requested_limit') . '</th>';
            echo '<th>' . vars('link') . '</th>';
            echo '<th>' . vars('action') . '</th>';
            echo '</tr></thead>';
            echo '<tbody>';

            foreach ($right_list[$rid] as $id => $right_req) {
                $requested_limit = new DateTime($right_req['requested_limit']);

                echo '<tr>';
                echo '<td>' . $right_req['lastname'] . ', ' . $right_req['firstname'] . '</td>';
                echo '<td>' . $right_req['username'] . '</td>';
                echo '<td>' . $right_req['lehrstuhl'] . ' - ' . $right_req['lrz'] . '</td>';
                echo '<td>' . $requested_limit->format('d.m.Y') . '</td>';

                $this->renderActionButtons(
                    $status,
                    $right_req['tumonline_orgid'],
                    $id,
                    $to_base_url,
                    $url_lang,
                    $file_url
                );

                echo '</tr>';
            }
            echo '</tbody></table>';
        }
    }

    /**
     * @param int $status
     * @param string|int|null $orgId
     * @param int $rightId
     * @param string $to_base_url
     * @param string $url_lang
     * @param string $file_url
     */
    private function renderActionButtons(
        int $status,
        string|int|null $orgId,
        int $rightId,
        string $to_base_url,
        string $url_lang,
        string $file_url
    ): void {
        if ($status === 0) {
            echo '<td>-</td><td>-</td>';
        } elseif ($status === 1) {
            echo '<td><a href="' . $to_base_url . $orgId . '" class="btn btn-primary" target="_blank">' .
                vars('apply_rights') . '</a></td>';
            echo '<td>';
            echo '<a href="' . $url_lang . $file_url . '?add=1&rightid=' . $rightId . '" class="btn btn-success">' .
                vars('added') . '</a> ';
            echo '<a href="' . $url_lang . $file_url . '?add=2&rightid=' . $rightId . '" class="btn btn-danger">' .
                vars('reject') . '</a>';
            echo '</td>';
        } else {
            echo '<td>-</td><td>-</td>';
        }
    }


    /**
     * Renders the approval form for rights requests
     *
     * @param ChairApprovalRequests $right
     * @param string $url_lang
     * @param string $file_url
     * @param array<string, string> $approval_text
     * @param string $approval_type
     * @param array<string, mixed> $request
     * @return PolyForm
     */
    public function renderApprovalForm(
        ChairApprovalRequests $right,
        string $url_lang,
        string $file_url,
        array $approval_text,
        string $approval_type,
        array $request
    ): PolyForm {
        $add_role_form = new PolyForm();
        $add_role_form->initialize(
            $url_lang . $file_url . '?add=' . $request['db']['add'] . '&rightid=' . $request['db']['rightid']
        );

        // Display heading and instruction
        echo '<div style="margin-left: 5px;">' . content(128) . '</div>';
        echo '<h2>' . $approval_text[$approval_type] . '</h2>';

        // Display a confirmation message
        if ($approval_text[$approval_type] === 'Eingetragen' || $approval_text[$approval_type] === 'Abgelehnt') {
            $this->renderConfirmationMessage($right, 'de', $approval_text[$approval_type]);
        } else {
            $this->renderConfirmationMessage($right, 'en', $approval_text[$approval_type]);
        }

        // Add the comment field
        $add_role_form->add(
            (new TextArea('comment'))
                ->setDefaultValue($request['db']['comment'] ?? '')
                ->setHelpText('optional')
        );

        // Create the submitted and cancel buttons
        $add_role_form->transact($approval_text[$approval_type], $url_lang . $file_url);

        return $add_role_form;
    }

    /**
     * @param ChairApprovalRequests $right
     * @param string $language
     * @param string $approvalText
     */
    private function renderConfirmationMessage(
        ChairApprovalRequests $right,
        string $language,
        string $approvalText
    ): void {
        $message = sprintf(
            '<p>%s <strong>"%s"</strong> %s %s %s, %s %s %s</p>',
            vars('should_the'),
            $right->title,
            vars('rights_req'),
            vars('for'),
            $right->lastname,
            $right->firstname,
            $language === 'de' ? vars('really') . ' eingetragen werden?' : 'really be entered?',
            $approvalText
        );

        echo $message;
    }

}
