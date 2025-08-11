<?php

namespace koinon\core_infrastructure\views;

readonly class ChairView
{
    /**
     * @param array<int|string, float|int|string|null>  $chair
     * @param array<int|string,  float|int|string|null>|null $manager
     * @param array<int|string,  float|int|string|null> $department
     * @param list<array<int|string,  float|int|string|null> >$userAccess
     * @param list<array<int|string,  array<int|string,float|int|string|null>|mixed|null>> $examiners
     * @return void
     */
    public function render(array $chair, ?array $manager, array $department, array $userAccess, array $examiners): void
    {

        echo '<h1>' . $chair['name'] . '</h1>';
        echo '<h2>' . vars('data') . '</h2>';

        echo '<table class="table table-bordered">';
        echo '<tr><td>' . vars('leitung') . '</td><td>' . $chair['lastname'] . ', ' . $chair['firstname'] . '</td></tr>';
        if ($manager) {
            echo '<tr><td>Manager</td><td>' . $manager['lastname'] . ', ' . $manager['firstname'] . '</td></tr>';
        }
        echo '<tr><td>' . vars('department') . '</td><td>' . $department['title'] . '</td></tr>';
        echo '<tr><td>Homepage</td><td>' . $chair['web'] . '</td></tr>';
        echo '<tr><td>' . vars('org_id') . '</td><td>' . $chair['lrz'] . '</td></tr>';
        echo '<tr><td>' . vars('org_num') . '</td><td>' . $chair['tumonline_orgid'] . '</td></tr>';
        echo '<tr><td>' . vars('kostenstelle') . '</td><td>' . $chair['kostenstelle'] . '</td></tr>';
        echo '<tr><td>' . vars('org_unit') . '</td><td>' . $chair['organisationseinheit'] . '</td></tr>';
        echo '<tr><td>' . vars('deputized') . '</td><td>' . ($chair['deputat_req'] ? vars('yes') : vars('no')) . '</td></tr>';
        echo '</table>';

        echo '<h2>' . vars('prüfberechtigte') . '</h2>';
        echo '<table class="table table-striped"><thead><tr><th>' . vars('lastname') . '</th><th>' . vars('firstname') . '</th><th>' . vars('studiengang') . '</th></tr></thead>';
        echo '<tbody>';
        if (count($examiners)) {
            foreach ($examiners as $examiner) {
                echo '<tr><td>' . $examiner['lastname'] . '</td><td>' . $examiner['firstname'] . '</td>';
                echo '<td><ul>';
                foreach ($examiner['studyprograms'] as $program) {
                    echo '<li>' . htmlspecialchars_decode((string)$program) . '</li>';
                }
                echo '</ul></td></tr>';
            }
        } else {
            echo '<tr><td colspan="3">' . vars('no_entries') . '</td></tr>';
        }
        echo '</tbody></table>';

        echo content(16);
        echo '<table class="table table-striped"><thead><tr><th>' . vars('lastname') . '</th><th>' . vars('firstname') . '</th><th>' . vars('last_access') . '</th></tr></thead>';
        foreach ($userAccess as $user) {
            echo '<tr><td>' . $user['lastname'] . '</td>';
            echo '<td>' . $user['firstname'] . '</td>';
            echo '<td>' . date('d.m.Y', (int)$user['last_active']) . '</td>';
            echo '</tr>';
        }
        echo '</table>';


    }
}
