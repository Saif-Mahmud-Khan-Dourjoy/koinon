<?php

class ModuleExportView
{
    /**
     * @param array<int, string> $chair_forms
     * @param array<int, string> $round_forms
     * @param array<string, string> $fields
     * @return PolyForm
     */
    public function render(array $chair_forms, array $round_forms, array $fields): PolyForm
    {
        $module_ls_export = new PolyForm();

        echo '<h1>'.vars('module').'</h1>';
        echo '<h3>'.vars('export').'</h3>';

        echo '
        <style>
        .checkbox-container {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 10px;
            max-width: 100%;
        }
        .checkbox-item {
            display: flex;
            align-items: center;
        }
        .checkbox-item input[type="checkbox"] {
            margin-right: 5px;
        }
        </style>
        ';


        $module_ls_export->initialize('', 'export');
        $module_ls_export->select('round_select', $round_forms);
        $module_ls_export->select('lehrstuhl', $chair_forms);

        echo '<h3>' . vars('pls_select').' '.vars('columns'). '</h3>';
        echo '<button class="btn btn-primary my-3 w-auto" type="default" id="toggleAll">
            <span id="check-icon" class="glyphicon glyphicon-unchecked" aria-hidden="true"></span> Toggle
        </button>';

        echo '<div class="checkbox-container">';
        foreach ($fields as $key => $value) {
            echo '<div class="checkbox-item">';
            echo '<input type="checkbox" name="export_columns[]" value="' . htmlspecialchars((string) $key) . '" id="' . htmlspecialchars((string) $key) . '">';
            echo '<label for="' . htmlspecialchars((string) $key) . '">' . htmlspecialchars((string) $value) . '</label>';
            echo '</div>';
        }
        echo '</div>';

        echo '<p></p>';
        $module_ls_export->transact('Export');

        echo '
        <script>
        document.addEventListener("DOMContentLoaded", function() {
            var toggleButton = document.getElementById("toggleAll");
            toggleButton.addEventListener("click", function(event) {
                event.preventDefault();
                var checkboxes = document.getElementsByName("export_columns[]");
                var allChecked = checkboxes.length > 0 && checkboxes[0].checked;
                for (var i = 0; i < checkboxes.length; i++) {
                    checkboxes[i].checked = !allChecked;
                }
            });
        });
        </script>
        ';
        return $module_ls_export;
    }
}
