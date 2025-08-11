<?php

namespace koinon\core_infrastructure\views;

class AdminDashboard
{
    public function renderView(): void
    {
        global  $url_ftp, $url_lang;
        require_once($url_ftp . '/templates/top.php');

        echo content(705);

        echo '<div class="row">';
        echo '<div class="col-sm-6 mb-3">';
        echo '<div class="card">
                      <div class="card-header">
                        <h3 class="card-title">'.vars('user_mgmt_title').'</h3>
                      </div>
                      <div class="card-body">
                    <p>'.vars('user_mgmt_content').'</p>
                    <p><a href="'.$url_lang.'Administration/User/" role="button" class="btn btn-primary">'.vars('to_user').'</a></p>
                    </div>
                    </div>';
        echo '</div><div class="col-sm-6 mb-3">';
        echo '<div class="card">
                      <div class="card-header">
                        <h3 class="card-title">'.vars('lehrstuhl').'</h3>
                      </div>
                      <div class="card-body">
                    <p>'.vars('lehrstuhl_mgmt_content').'</p>
                    <p><a href="'.$url_lang.'Administration/Lehrstuehle/" role="button" class="btn btn-primary">'.vars('to_lehrstuhl').'</a></p>
                    </div>
                    </div>';
        echo '</div></div>';
        echo '<div class="row"><div class="col-sm-6 mb-3">';
        echo '<div class="card">
                      <div class="card-header">
                        <h3 class="card-title">'.menu('admin_contact').'</h3>
                      </div>
                      <div class="card-body">
                    <p>'.vars('admin_contact_content').'</p>
                    <p><a href="'.$url_lang.'Administration/Contact/" role="button" class="btn btn-primary">'.vars('to_admin_contact').'</a></p>
                    </div>
                    </div>';
        echo '</div><div class="col-sm-6 mb-3">';
        echo '<div class="card">
                      <div class="card-header">
                        <h3 class="card-title">'.menu('admin_modules').'</h3>
                      </div>
                      <div class="card-body">
                    <p>'.vars('admin_module_content').'</p>
                    <p><a href="'.$url_lang.'Administration/Module/" role="button" class="btn btn-primary">'.vars('to_admin_module').'</a></p>
                    </div>
                    </div>';
        echo '</div></div><div class="row"><div class="col-sm-6 mb-3">';
        echo '<div class="card">
                      <div class="card-header">
                        <h3 class="card-title">' .vars('studiengang_mgmt').'</h3>
                      </div>
                      <div class="card-body">
                    <p>'.vars('studiengang_mgmt_content').'</p>
                    <p><a href="'.$url_lang.'Administration/Studiengang/" role="button" class="btn btn-primary">'.vars('to_studiengang_mgmt').'</a></p>
                    </div>
                    </div>';
        echo '</div>';
        echo '<div class="col-sm-6 mb-3">';
        echo '<div class="card">
                      <div class="card-header">
                        <h3 class="card-title">'.vars('examiners').'</h3>
                      </div>
                      <div class="card-body">
                    <p>'.vars('examiners_content').'</p>
                    <p><a href="'.$url_lang.'Administration/Examiners" role="button" class="btn btn-primary">'.vars('to_examiners').'</a></p>
                    </div>
                    </div>';
        echo '</div></div><div class="row"><div class="col-sm-6 mb-3">';
        echo '<div class="card">
                      <div class="card-header">
                        <h3 class="card-title">'.vars('stats_title').'</h3>
                      </div>
                      <div class="card-body">
                    <p>'.vars('stats_content').'</p>
                    <p><a href="'.$url_lang.'Administration/Statistiken" role="button" class="btn btn-primary">'.vars('to_stats').'</a></p>
                    </div>
                    </div>';
        echo '</div>';
        echo '<div class="col-sm-6 mb-3">';
        echo '<div class="card">
                      <div class="card-header">
                        <h3 class="card-title">'.vars('schools_title').'</h3>
                      </div>
                      <div class="card-body">
                    <p>'.vars('schools_content').'</p>
                    <p><a href="'.$url_lang.'Administration/Schools/" role="button" class="btn btn-primary">'.vars('schools_card').'</a></p>
                    </div>
                    </div>';
        echo '</div></div>';

        echo '<div class="row"><div class="col-sm-6 mb-3">';
        echo '<div class="card">
                      <div class="card-header">
                        <h3 class="card-title">'.menu('abschluss').'
                      </div>
                      <div class="card-body">
                    <p>'.vars('abschluss_description').'</p>
                    <p><a href="'.$url_lang.'Administration/Abschluss" role="button" class="btn btn-primary">'.vars('to_abschluss').'</a></p>
                    </div>
                    </div>';
        echo '</div><div class="col-sm-6 mb-3"><div class="card">
                      <div class="card-header">
                        <h3 class="card-title">'.menu('course_types').'
                      </div>
                      <div class="card-body">
                    <p>'.vars('course_type_description').'</p>
                    <p><a href="'.$url_lang.'Administration/Kursarten" role="button" class="btn btn-primary">'.vars('to_course_types').'</a></p>
                    </div>
                    </div>';
        echo '</div></div>';

        echo '<div class="row"><div class="col-sm-6 mb-3">';
        echo '<div class="card">
                      <div class="card-header">
                        <h3 class="card-title">'.menu('imports').'
                      </div>
                      <div class="card-body">
                    <p>'.vars('import_description').'</p>
                    <p><a href="'.$url_lang.'Administration/Importe" role="button" class="btn btn-primary">'.vars('to_import').'</a></p>
                    </div>
                    </div>';
        echo '</div>';
        echo '</div></div>';

        require_once($url_ftp . 'templates/bottom.php');
    }
}
