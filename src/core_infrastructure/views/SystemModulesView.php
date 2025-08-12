<?php

namespace koinon\core_infrastructure\views;

class SystemModulesView
{
    public function __construct(private readonly string $url_ftp)
    {

    }
    /**
     * Redirects to a specified URL with session variables set.
     *
     * @param string $url_lang The base URL with language.
     * @param string $file_url The file URL to append.
     * @param string $session_type The type of session variable to set.
     * @param string $vars A callable that returns the session variables.
     * @param string|null $additional_link An optional additional link to append.
     */
    public function sessionRedirect(string $url_lang, string $file_url, string $session_type, string $vars, string $additional_link = null): void
    {
        $_SESSION[$session_type] = $vars;
        redirect($url_lang . $file_url. $additional_link);
    }
    /**
     * Renders the view for system modules.
     *
     * @param float $user_type The user type.
     * @param array<int|string, string|null> $schools An array of schools.
     * @param array<int|string,array<string, float|int|list<array<string, float|int|string|null>>|string|null>> $school_menus An array of school menus.
     * @param string $url_lang The base URL with language.
     * @param string $file_url The file URL to append.
     */
    public function renderView(float $user_type, array $schools, array $school_menus, string $url_lang, string $file_url): void
    {
        global $config, $url;
        $state = [0 => vars('inactive'), 1 => vars('active')];
        require_once $this->url_ftp . 'templates/top.php';
        echo '<h1>' . menu('admin_modules') . '</h1>';
        echo vars('admin_modules_overview');

        if ($user_type >= 5 && count($schools) > 1) {
            echo '<div class="card">';
            echo '<div class="card-header text-center"><b>Filter</b></div>';
            echo '<div class="card-body">';
            echo '<form class="row g-3 justify-content-center" method="get">';
            $this->printSelect($schools, 'school', 'school', 3);

            echo '</form>';
            echo '</div>';
            echo '</div>';
        }

        echo '<br>';
        echo '<br>';

        $config['js'] = $config['js'] . '<script src="'.$url.'js/jquery.tablesorter.min.js"></script>
                        <script>
                        $(document).ready(function() {
                            $(".sortableTable").tablesorter({
                                headers: {
                                    0: { sorter: "text" },
                                },
                                sortList: [[0, 0]]
                            });
                        });
                        </script>';

        foreach ($school_menus as $school_id => $school_data) {
            // If not selected, modules should be empty array
            if (empty($school_data['modules']) || empty($school_data['school_name'])) {
                continue;
            }
            $schoolName = is_string($school_data['school_name']) ? $school_data['school_name'] : '';
            echo '<h4>' . $schoolName . '</h4>';
            echo '<table class="table table-striped sortableTable">';
            echo '<thead>';
            echo '<tr>';
            echo '<th>' . vars('module') . '</th>';
            echo '<th>' . vars('status') . '</th>';
            echo '<th>' . vars('action') . '</th>';
            echo '</tr>';
            echo '</thead>';

            echo '<tbody>';
            foreach ((array)$school_data['modules'] as $row) {

                $module = isset($row['module']) ? (string)$row['module'] : '';
                $active = isset($row['active']) ? (int)$row['active'] : 0;
                $id = isset($row['id']) ? (int)$row['id'] : 0;

                echo '<tr>';
                echo '<td>' . vars($module) . '</td>';
                echo '<td>' . $state[$active] . '</td>';
                echo '<td>';


                $btn_style = ($active === 1) ? 'btn-danger' : 'btn-success';
                $icon_style = ($active === 1) ? 'glyphicon-minus' : 'glyphicon-plus';
                $btn_text = ($active === 1) ? 'set_inactive' : 'set_active';
                echo '<a href="' . $url_lang . $file_url . '?change=' . $id . '" class="btn ' . $btn_style . '" role="button">';
                echo '<span class="glyphicon ' . $icon_style . '" aria-hidden="true"></span> ' . vars($btn_text) . '</a>';
                echo '</td>';
                echo '</tr>';

            }

            echo '</tbody>';
            echo '</table>';
        }

        require_once($this->url_ftp . 'templates/bottom.php');

    }
    /**
     * Prints a select dropdown with options.
     *
     * @param array<int|string, string|null> $options The options for the select dropdown.
     * @param string $id The ID of the select element.
     * @param string $urlparam The URL parameter to use for redirection.
     * @param int $size The size of the column in Bootstrap grid system.
     * @param string|null $allowAll Optional text for an "All" option.
     * @param string $add_classes Additional classes to add to the select element.
     */
    public function printSelect(array $options, string $id, string $urlparam, int $size, string $allowAll = null, string $add_classes = ''): void
    {
        echo '<div class="col-md-' . $size . '">';
        echo '<select id="' . $id . '" name="' . $id . '" class="form-select form-select-sm' . $add_classes . '" onchange="window.location.href=\'?' . $urlparam . '=\' + this.options[this.selectedIndex].value">';
        if ($allowAll) {
            echo '<option value="0">' . $allowAll . '</option>';
        }
        foreach ($options as $key => $title) {
            echo '<option value="' . htmlspecialchars((string) $key) . '"';
            if (isset($_SESSION['view_' . $urlparam]) && $key == $_SESSION['view_' . $urlparam]) { //used instead of request['sess'] to prevent sync issues.
                echo ' selected';
            }
            echo '>' . htmlspecialchars((string) $title) . '</option>';
        }
        echo '</select>';
        echo '</div>';
    }
}
