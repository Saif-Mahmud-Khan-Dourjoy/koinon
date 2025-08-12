<?php

global $user_type, $filename, $url_lang, $dir, $subdir, $userrights, $config,$db, $userdata, $active_modules;
if (!defined('koinon_cms')) {
    die('no access');
}

echo '<div class="col-lg-2 navigation-section">';
echo '<nav class="navbar navbar-expand-lg d-flex">';
echo '<div class="collapse navbar-collapse" id="mainNav">';
echo '<ul class="navbar-nav w-100 nav d-flex flex-md-column">';

# Guest menu
if ($user_type == 0) {
    # Dashboard
    echo '<li class="nav-item';
    if ($filename == 'index') {
        echo ' active';
    }
    echo '"><a class="nav-link" href="'.$url_lang.'"><span>'.menu('dashboard').'</span></a></li>';

    # Login
    echo '<li class="nav-item';
    if ($filename == 'login') {
        echo ' active';
    }
    echo '"><a class="nav-link" href="'.$url_lang.'Login"><span>'.menu('login').'</span></a>';
    echo '</li>';

    // if (module_active('masterbi')) {
    //     echo '<li class="nav-item';
    //     if ($filename == 'lehre_bimaster') {
    //         echo ' active';
    //     }
    //     echo '"><a class="nav-link" href="'.$url_lang.'Lehrverwaltung/Master-Vertiefung-BI"><span>'.menu('lehre_bimaster').'</span></a>';
    //     echo '</li>';
    // }
    echo '<li class="nav-item';
    if ($filename == 'lehre_bimaster') {
        echo ' active';
    }
    echo '"><a class="nav-link" href="'.$url_lang.'Lehrverwaltung/Master-Vertiefung-BI"><span>'.menu('lehre_bimaster').'</span></a>';
    echo '</li>';

    // if (module_active('praktikum')) {
    //     echo '<li class="nav-item';
    //     if ($filename == 'praktikum_confirmation') {
    //         echo ' active';
    //     }
    //     echo '"><a class="nav-link" href="'.$url_lang.'Praktikum"><span>'.menu('praktikum').'</span></a>';
    //     echo '</li>';
    // }
    echo '<li class="nav-item';
    if ($filename == 'praktikum_confirmation') {
        echo ' active';
    }
    echo '"><a class="nav-link" href="'.$url_lang.'Praktikum"><span>'.menu('praktikum').'</span></a>';
    echo '</li>';
}


$code_of_conduct_main = '';
$thesis_main = '';
$third_party_funding_main = '';
$kennzahlen_main = '';
$lehrauftraege_main = '';
$evaluation_main = '';
$deputate_main = '';
$masterbi_main = '';
$modulemanagement_main = '';
$praktikum_main = '';
$project_studies_main = '';
$rights_main = '';
$rotationlists_main = '';
$awards_main = '';
$time_tracking_main = '';

//
//# get active modules for portal
//$module_config_db = $db->query("SELECT module, active FROM config__menu");
//$active_modules = [];
//while ($module_tmp = $module_config_db->fetch_assoc()) {
//    $active_modules[$module_tmp['module']] = $module_tmp['active'];
//}
//function module_active(string $title): bool
//{
//    global $active_modules, $db;
//    if (isset($active_modules[$title])) {
//        return ($active_modules[$title] == 1);
//    } else {
//        $db->query("INSERT INTO config__menu (module, active) VALUES ('".$title."', 0)");
//        return false;
//    }
//}

# logged-in menu
if ($user_type > 0) {

    # INDEX
    echo '<li class="nav-item';
    if ($dir == 'index') {
        echo ' navsub_active';
    } else {
        echo ' navsub';
    }
    echo '"><a class="nav-link" href="' . $url_lang . '"><span>' . menu('index') . '</span></a>';
    if ($dir == 'index') {
        echo '<ul class="nav flex-column">';

        # Dashboard
        echo '<li class="nav-item';
        if ($filename == 'index') {
            echo ' active';
        }
        echo '"><a class="nav-link" href="'.$url_lang.'"><span>'.menu('dashboard').'</span></a></li>';

        # Account
        echo '<li class="nav-item';
        if ($filename == 'account') {
            echo ' active';
        }
        echo '"><a class="nav-link" href="' . $url_lang . 'Mein-Account/"><span>' . menu('account') . '</span></a></li>';

        # My Org
        if ($user_type > 1) {
            echo '<li class="nav-item';
            if ($filename == 'mychair') {
                echo ' active';
            }
            echo '"><a class="nav-link" href="' . $url_lang . 'Meine-Organisation/"><span>' . menu('mychair') . '</span></a></li>';
        }

        # Administration
        if ($user_type > 4 or (in_array(16, $userrights) and $user_type == 4)) {
            echo '<li class="nav-item ';
            if ($subdir == 'administration' & $filename != 'examiners') {
                echo ' navsub_active';
            } else {
                echo ' navsub';
            }
            echo '"><a class="nav-link" href="' . $url_lang . 'Administration/Dashboard"><span>' . menu('administration') . '</span></a>';
            if ($subdir == 'administration' & $filename != 'examiners') {
                echo '<ul class="nav flex-column">';

                # User
                echo '<li class="nav-item';
                if ($filename == 'user') {
                    echo ' active';
                }
                echo '"><a class="nav-link" href="' . $url_lang . 'Administration/User/"><span>' . menu('user') . '</span></a></li>';

                # Organizations
                echo '<li class="nav-item';
                if ($filename == 'lehrstuhl') {
                    echo ' active';
                }
                echo '"><a class="nav-link" href="' . $url_lang . 'Administration/Lehrstuehle/"><span>' . menu('lehrstuhl') . '</span></a></li>';

                # Contact admin
                echo '<li class="nav-item';
                if ($filename == 'admin_contact') {
                    echo ' active';
                }
                echo '"><a class="nav-link" href="' . $url_lang . 'Administration/Contact/"><span>' . menu('admin_contact') . '</span></a></li>';

                # Module config
                echo '<li class="nav-item';
                if ($filename == 'admin_modules') {
                    echo ' active';
                }
                echo '"><a class="nav-link" href="' . $url_lang . 'Administration/Module/"><span>' . menu('admin_modules') . '</span></a></li>';

                # Study programs
                echo '<li class="nav-item';
                if ($filename == 'studiengang_mgmt') {
                    echo ' active';
                }
                echo '"><a class="nav-link" href="' . $url_lang . 'Administration/Studiengang/"><span>' . menu('studiengang_mgmt') . '</span></a></li>';



                # Stats
                if ($user_type > 4) {
                    echo '<li class="nav-item';
                    if ($filename == 'stats') {
                        echo ' active';
                    }
                    echo '"><a class="nav-link active" href="' . $url_lang . 'Administration/Statistiken"><span>' . menu('stats') . '</span></a></li>';
                }
                # Schools
                echo '<li class="nav-item';
                if ($filename == 'schools_mgmt') {
                    echo ' active';
                }
                echo '"><a class="nav-link" href="' . $url_lang . 'Administration/Schools/"><span>' . menu('schools_mgmt') . '</span></a></li>';

                if ($user_type > 4) {
                    echo '<li class="nav-item';
                    if ($filename == 'abschluss') {
                        echo ' active';
                    }
                    echo '"><a class="nav-link active" href="' . $url_lang . 'Administration/Abschluss/"><span>' . menu('abschluss') . '</span></a></li>';
                }

                if ($user_type > 4) {
                    echo '<li class="nav-item';
                    if ($filename == 'course_types') {
                        echo ' active';
                    }
                    echo '"><a class="nav-link active" href="' . $url_lang . 'Administration/Kursarten/"><span>' . menu('course_types') . '</span></a></li>';
                }

                if ($user_type > 4) {
                    echo '<li class="nav-item';
                    if ($filename == 'imports') {
                        echo ' active';
                    }
                    echo '"><a class="nav-link active" href="' . $url_lang . 'Administration/Importe/"><span>' . menu('imports') . '</span></a></li>';
                }

                echo '</ul>';
            }
            echo '</li>';
            # File manager
            if ($user_type > 4 or (in_array(6, $userrights) and $user_type == 4)) {
                echo '<li class="nav-item';
                if ($filename == 'mgmt_filemanager') {
                    echo ' active';
                }
                echo '"><a class="nav-link" href="' . $url_lang . 'Verwaltung/Dateimanager/"><span>' . menu('mgmt_filemanager') . '</span></a></li>';
            }

        }
        if ($user_type >= 4 or (in_array(6, $userrights))) {
            # Examiners
            echo '<li class="nav-item';
            if ($filename == 'examiners') {
                echo ' active';
            }
            echo '"><a class="nav-link active" href="' . $url_lang . 'Administration/Examiners"><span>' . menu('examiners') . '</span></a></li>';

        }
        echo '</ul>';


    }
    echo '</li>';

    # CODE OF CONDUCT
    if (module_active('codeofconduct') and $user_type > 1) {
        # CODE OF CONDUCT
        $code_of_conduct_main .= '<li class="nav-item';
        if ($filename == 'code_of_conduct') {
            $code_of_conduct_main .= ' active';
        }
        $code_of_conduct_main .= '"><a class="nav-link active" href="' . $url_lang . 'Code-of-Conduct"><span>' . menu('code_of_conduct') . '</span></a></li>';
    }

    # THESIS
    if (module_active('thesis') and $user_type > 0) {
        # STUDENT AND CHAIR VIEW
        if (!in_array(13, $userrights) and $user_type < 4) {
            $thesis_main .= '<li class="nav-item ';
            if ($dir == 'thesis') {
                $thesis_main .= ' navsub_active';
            } else {
                $thesis_main .= ' navsub';
            }
            $thesis_main .= '"><a class="nav-link" href="' . $url_lang . 'Theses"><span>' . menu('thesis') . '</span></a>';
            if ($dir == 'thesis') {
                $thesis_main .= '<ul class="nav flex-column">';

                # THESIS OFFER
                $thesis_main .= '<li class="nav-item';
                if ($filename == 'thesis_offer') {
                    $thesis_main .= ' active';
                }
                $thesis_main .= '"><a class="nav-link" href="' . $url_lang . 'Theses/Offer"><span>' . menu('thesis_offer') . '</span></a></li>';

                # THESIS
                $thesis_main .= '<li class="nav-item';
                if ($filename == 'thesis') {
                    $thesis_main .= ' active';
                }
                $thesis_main .= '"><a class="nav-link" href="' . $url_lang . 'Theses"><span>' . menu('thesis') . '</span></a></li>';
                $thesis_main .= '</ul>';
            }
        }

        # MGMT VIEW
        if (in_array(13, $userrights) or $user_type > 4) {
            $thesis_main .= '<li class="nav-item ';
            if ($dir == 'thesis') {
                $thesis_main .= ' navsub_active';
            } else {
                $thesis_main .= ' navsub';
            }
            $thesis_main .= '"><a class="nav-link" href="' . $url_lang . 'Theses/info"><span>' . menu('thesis') . '</span></a>';
            if ($dir == 'thesis') {
                $thesis_main .= '<ul class="nav flex-column">';
                #info
                $thesis_main .= '<li class="nav-item';
                if ($filename == 'thesis_info') {
                    $thesis_main .= ' active';
                }
                $thesis_main .= '"><a class="nav-link" href="' . $url_lang . 'Theses/info"><span>' . menu('lehrdeputat_info') . '</span></a></li>';
                # THESIS OFFER
                if (module_active('thesisoffer')) {
                    $thesis_main .= '<li class="nav-item';
                    if ($filename == 'thesis_offer') {
                        $thesis_main .= ' active';
                    }
                    $thesis_main .= '"><a class="nav-link" href="' . $url_lang . 'Theses/Offer"><span>' . menu('thesis_offer') . '</span></a></li>';
                }

                # THESIS
                $thesis_main .= '<li class="nav-item';

                if ($filename == 'thesis' or $filename == 'thesis_chair_export') {
                    $thesis_main .= ' active';
                }
                $thesis_main .= '"><a class="nav-link" href="' . $url_lang . 'Theses"><span>' . menu('chair_overview') . '</span></a></li>';

                # THESIS GRADING
                $thesis_main .= '<li class="nav-item ';
                if ($subdir == 'thesis_management') {
                    $thesis_main .= ' navsub_active';
                } else {
                    $thesis_main .= ' navsub';
                }
                $thesis_main .= '"><a class="nav-link" href="' . $url_lang . 'Theses/Verwaltung/Dashboard"><span>' . menu('thesis_management') . '</span></a>';
                if ($subdir == 'thesis_management') {
                    $thesis_main .= '<ul class="nav flex-column">';
                    # THESIS overview
                    $thesis_main .= '<li class="nav-item';
                    if ($filename == 'thesis_grading') {
                        $thesis_main .= ' active';
                    }
                    $thesis_main .= '"><a class="nav-link" href="' . $url_lang . 'Theses/Verwaltung"><span>' . menu('thesis_grading') . '</span></a></li>';
                    # THESIS CONFIG
                    $thesis_main .= '<li class="nav-item';
                    if ($filename == 'thesis_config') {
                        $thesis_main .= ' active';
                    }
                    $thesis_main .= '"><a class="nav-link" href="' . $url_lang . 'Theses/Config"><span>' . menu('thesis_config') . '</span></a></li>';
                    #export
                    $thesis_main .= '<li class="nav-item';
                    if ($filename == 'thesis_export') {
                        $thesis_main .= ' active';
                    }
                    $thesis_main .= '"><a class="nav-link" href="' . $url_lang . 'Theses/Verwaltung/Export"><span>' . menu('thesis_export') . '</span></a></li>';

                    if (module_active('aol')) {
                        # THESIS AOL
                        $thesis_main .= '<li class="nav-item';
                        if ($filename == 'lehre_questionnaire_mgmt') {
                            $thesis_main .= ' active';
                        }
                        $thesis_main .= '"><a class="nav-link" href="' . $url_lang . 'Theses/Verwaltung/AoL/Fragen"><span>' . menu('lehre_questionnaire_mgmt') . '</span></a></li>';

                        # THESIS AOL Export
                        $thesis_main .= '<li class="nav-item';
                        if ($filename == 'lehre_questionnaire_results') {
                            $thesis_main .= ' active';
                        }
                        $thesis_main .= '"><a class="nav-link" href="' . $url_lang . 'Theses/Verwaltung/AoL/Results/"><span>' . menu('lehre_questionnaire_results') . '</span></a></li>';
                    }

                    $thesis_main .= '</ul>';
                }
                $thesis_main .= '</li>';

                $thesis_main .= '</ul>';
            }
            $thesis_main .= '</li>';
        }
    }

    # THIRD PARTY FUNDING
    if (module_active('drittmittel') and $user_type > 1) {
        # Third Party Funding
        $third_party_funding_main .= '<li class="nav-item';
        if ($filename == 'drittmittelantraege') {
            $third_party_funding_main .= ' active';
        }
        $third_party_funding_main .= '"><a class="nav-link" href="' . $url_lang . 'Drittmittelantraege"><span>' . menu('drittmittelantraege') . '</span></a></li>';
    }

    # KPIs
    if (module_active('kennzahlen') and $user_type > 1) {
        $kennzahlen_main .= '<li class="nav-item ';
        if ($dir == 'kennzahlen') {
            $kennzahlen_main .= ' navsub_active';
        } else {
            $kennzahlen_main .= ' navsub';
        }
        $kennzahlen_main .= '"><a class="nav-link" href="' . $url_lang . 'Kennzahlen/"><span>' . menu('kennzahlen') . '</span></a>';
        if ($dir == 'kennzahlen') {
            $kennzahlen_main .= '<ul class="nav flex-column">';
            $kennzahlen_main .= '<li class="nav-item';
            if ($filename == 'kennzahlen_info') {
                $kennzahlen_main .= ' active';
            }
            $kennzahlen_main .= '"><a class="nav-link" href="' . $url_lang . 'Kennzahlen/"><span>' . menu('kennzahlen_info') . '</span></a></li>';

            $kennzahlen_main .= '<li class="nav-item';
            if ($filename == 'kennzahlen_chair') {
                $kennzahlen_main .= ' active';
            }
            $kennzahlen_main .= '"><a class="nav-link" href="' . $url_lang . 'Kennzahlen/Lehrstuhlueberblick/"><span>' . menu('chair_overview') . '</span></a></li>';
            if (in_array(14, $userrights) || $user_type > 4) {
                $kennzahlen_main .= '<li class="nav-item ';
                if ($subdir == 'mgmt') {
                    $kennzahlen_main .= ' navsub_active';
                } else {
                    $kennzahlen_main .= ' navsub';
                }
                $kennzahlen_main .= '"><a class="nav-link" href="' . $url_lang . 'Kennzahlen/Verwaltung/"><span>' . menu('kennzahlen_mgmt') . '</span></a>';

                if ($subdir == 'mgmt') {
                    $kennzahlen_main .= '<ul class="nav flex-column">';
                    $kennzahlen_main .= '<li class="nav-item';
                    if ($filename == 'kennzahlen_lehre') {
                        $kennzahlen_main .= ' active';
                    }
                    $kennzahlen_main .= '"><a class="nav-link" href="' . $url_lang . 'Kennzahlen/Verwaltung/Lehre/"><span>' . menu('kennzahlen_lehre') . '</span></a></li>';

                    $kennzahlen_main .= '<li class="nav-item';
                    if ($filename == 'kennzahlen_forschung') {
                        $kennzahlen_main .= ' active';
                    }
                    $kennzahlen_main .= '"><a class="nav-link" href="' . $url_lang . 'Kennzahlen/Verwaltung/Forschung/"><span>' . menu('kennzahlen_forschung') . '</span></a></li>';

                    $kennzahlen_main .= '<li class="nav-item';
                    if ($filename == 'kennzahlen_antragsrunden') {
                        $kennzahlen_main .= ' active';
                    }
                    $kennzahlen_main .= '"><a class="nav-link" href="' . $url_lang . 'Kennzahlen/Verwaltung/Antragsrunden/"><span>' . menu('kennzahlen_antragsrunden') . '</span></a></li>';

                    $kennzahlen_main .= '<li class="nav-item';
                    if ($filename == 'kennzahlen_import') {
                        $kennzahlen_main .= ' active';
                    }
                    $kennzahlen_main .= '"><a class="nav-link" href="' . $url_lang . 'Kennzahlen/Verwaltung/Import/"><span>' . menu('kennzahlen_import') . '</span></a></li>';

                    $kennzahlen_main .= '</ul>';
                }
                $kennzahlen_main .= '</li>';
            }
            $kennzahlen_main .= '</ul>';
        }
        $kennzahlen_main .= '</li>';
    }

    # EXTERNE LEHRAUFTRÄGE
    if (module_active('lehrauftraege') and $user_type > 1) {
        $lehrauftraege_main .= '<li class="nav-item ';
        if ($dir == 'lst_extla') {
            $lehrauftraege_main .= ' navsub_active';
        } else {
            $lehrauftraege_main .= ' navsub';
        }
        $lehrauftraege_main .= '"><a class="nav-link" href="' . $url_lang . 'Lehrauftraege"><span>' . menu('lst_extla') . '</span></a>';

        if ($dir == 'lst_extla') {
            $lehrauftraege_main .= '<ul class="nav flex-column">';

            # Lehraufträge Info
            $lehrauftraege_main .= '<li class="nav-item';
            if ($filename == 'lehrauftraege') {
                $lehrauftraege_main .= ' active';
            }
            $lehrauftraege_main .= '"><a class="nav-link" href="' . $url_lang . 'Lehrauftraege"><span>' . menu('time_tracking_info') . '</span></a></li>';

            # Lehrausträge Lehrstuhlübersicht
            if (isUserExternalDozent($userdata['username'])) {
                $lehrauftraege_main .= '<li class="nav-item';
                if ($filename == 'lehrauftraege_lehrbeauftragteuebersicht') {
                    $lehrauftraege_main .= ' active';
                }
                $lehrauftraege_main .= '"><a class="nav-link" href="' . $url_lang . 'Lehrauftraege/Lehrbeauftragteuebersicht"><span>' . menu('lehrauftraege_lehrbeauftragteuebersicht') . '</span></a></li>';
            }
            # Lehraufträge Genehmigung
            $lehrauftraege_main .= '<li class="nav-item ';
            if ($filename == 'lehrauftraege_genehmigung') {
                $lehrauftraege_main .= ' active';
            }
            $lehrauftraege_main .= '"><a class="nav-link" href="' . $url_lang . 'Lehrauftraege/Genehmigung"><span>' . menu('lehrauftraege_genehmigung') . '</span></a>';
            $lehrauftraege_main .= '</li>';
            # Verwaltung
            if (in_array(4, $userrights) or $user_type > 4) {
                $lehrauftraege_main .= '<li class="nav-item ';
                if ($subdir == 'lehrauftraege_mgmt') {
                    $lehrauftraege_main .= ' navsub_active';
                } else {
                    $lehrauftraege_main .= ' navsub';
                }
                $lehrauftraege_main .= '"><a class="nav-link" href="' . $url_lang . 'Lehrauftraege/Verwaltung/mgmt"><span>' . menu('management') . '</span></a>';
                if ($subdir == 'lehrauftraege_mgmt') {
                    $lehrauftraege_main .= '<ul class="nav flex-column">';

                    $lehrauftraege_main .= '<li class="nav-item';
                    if ($filename == 'lehrauftraege_mgmt') {
                        $lehrauftraege_main .= ' active';
                    }
                    $lehrauftraege_main .= '"><a class="nav-link" href="' . $url_lang . 'Lehrauftraege/Verwaltung/Uebersicht"><span>' . menu('lehrauftraege_mgmt') . '</span></a></li>';

                    $lehrauftraege_main .= '<li class="nav-item';
                    if ($filename == 'lehrauftraege_export') {
                        $lehrauftraege_main .= ' active';
                    }
                    $lehrauftraege_main .= '"><a class="nav-link" href="' . $url_lang . 'Lehrauftraege/Verwaltung/Export"><span>' . menu('lehrauftraege_export') . '</span></a></li>';

                    $lehrauftraege_main .= '<li class="nav-item';
                    if ($filename == 'lehrauftraege_antragsrunden') {
                        $lehrauftraege_main .= ' active';
                    }
                    $lehrauftraege_main .= '"><a class="nav-link" href="' . $url_lang . 'Lehrauftraege/Antragsrunden"><span>' . menu('lehrauftraege_antragsrunden') . '</span></a></li>';

                    $lehrauftraege_main .= '<li class="nav-item';
                    if ($filename == 'lehrauftraege_config') {
                        $lehrauftraege_main .= ' active';
                    }
                    $lehrauftraege_main .= '"><a class="nav-link" href="' . $url_lang . 'Lehrauftraege/Verwaltung/Config/"><span>' . menu('lehrauftraege_config') . '</span></a></li>';

                    $lehrauftraege_main .= '</ul>';
                }
                $lehrauftraege_main .= '</li>';
            }
            $lehrauftraege_main .= '</ul>';
        }
        $lehrauftraege_main .= '</li>';
    }

    # EVALUATION
    if (module_active('evaluation') and $user_type > 1) {
        //        if ($user_type < 4) {
        //            # EVALUATION
        //            $evaluation_main.= '<li class="nav-item';
        //            if ($filename == 'lehrevaluation') {
        //                $evaluation_main.= ' active';
        //            }
        //            $evaluation_main.= '"><a class="nav-link" href="' . $url_lang . 'Lehrevaluation/info"><span>' . menu('lehrevaluation') . '</span></a></li>';
        //        }

        //        if (in_array(5, $userrights) or $user_type > 4) {
        $evaluation_main .= '<li class="nav-item ';
        if ($dir == 'evaluation') {
            $evaluation_main .= ' navsub_active';
        } else {
            $evaluation_main .= ' navsub';
        }
        $evaluation_main .= '"><a class="nav-link" href="' . $url_lang . 'Lehrevaluation/info"><span>' . menu('lehrevaluation') . '</span></a>';
        if ($dir == 'evaluation') {
            $evaluation_main .= '<ul class="nav flex-column">';
            #info
            $evaluation_main .= '<li class="nav-item';
            if ($filename == 'lehrevaluation_info') {
                $evaluation_main .= ' active';
            }
            $evaluation_main .= '"><a class="nav-link" href="' . $url_lang . 'Lehrevaluation/info"><span>' . menu('lehrdeputat_info') . '</span></a></li>';

            # EVALUATION
            $evaluation_main .= '<li class="nav-item';
            if ($filename == 'lehrevaluation') {
                $evaluation_main .= ' active';
            }
            $evaluation_main .= '"><a class="nav-link" href="' . $url_lang . 'Lehrevaluation"><span>' . menu('chair_overview') . '</span></a></li>';

            if (in_array(5, $userrights) or $user_type > 4) {
                # EVALUATION MGMT
                $evaluation_main .= '<li class="nav-item ';
                if ($subdir == 'LE_mgmt') {
                    $evaluation_main .= ' navsub_active';
                } else {
                    $evaluation_main .= ' navsub';
                }
                $evaluation_main .= '"><a class="nav-link" href="' . $url_lang . 'Lehrevaluation/Verwaltung/mgmt"><span>' . menu('lehrevaluation_mgmt') . '</span></a>';
                if ($subdir == 'LE_mgmt') {
                    $evaluation_main .= '<ul class="nav flex-column">';
                    # Overview
                    $evaluation_main .= '<li class="nav-item';
                    if ($filename == 'lehrevaluation_list') {
                        $evaluation_main .= ' active';
                    }
                    $evaluation_main .= '"><a class="nav-link" href="' . $url_lang . 'Lehrevaluation/Evaluationsrunden/"><span>' . menu('rotation_overview') . '</span></a></li>';
                    # EVALUATION ROUNDS
                    $evaluation_main .= '<li class="nav-item';
                    if ($filename == 'lehrevaluation_antragsrunden') {
                        $evaluation_main .= ' active';
                    }
                    $evaluation_main .= '"><a class="nav-link" href="' . $url_lang . 'Lehrevaluation/Antragsrunden"><span>' . menu('lehrevaluation_antragsrunden') . '</span></a></li>';

                    # EVALUATION LISTS
                    $evaluation_main .= '<li class="nav-item';
                    if ($filename == 'lehrevaluation_mgmt') {
                        $evaluation_main .= ' active';
                    }
                    $evaluation_main .= '"><a class="nav-link" href="' . $url_lang . 'Lehrevaluation/Verwaltung/"><span>' . menu('import_export') . '</span></a></li>';
                    $evaluation_main .= '</ul>';
                }
                $evaluation_main .= '</li>';
            }

            $evaluation_main .= '</ul>';
        }
        $evaluation_main .= '</li>';
        //        }
    }

    # LEHRDEPUTATE
    if (module_active('deputate') and $user_type > 1) {
        $deputate_main .= '<li class="nav-item ';
        if ($dir == 'lst_deputat') {
            $deputate_main .= ' navsub_active';
        } else {
            $deputate_main .= ' navsub';
        }
        $deputate_main .= '"><a class="nav-link" href="' . $url_lang . 'Lehrdeputate/"><span>' . menu('lst_deputat') . '</span></a>';
        if ($dir == 'lst_deputat') {
            $deputate_main .= '<ul class="nav flex-column">';
            # Lehrdeputat Info
            $deputate_main .= '<li class="nav-item';
            if ($filename == 'lehrdeputat_info') {
                $deputate_main .= ' active';
            }
            $deputate_main .= '"><a class="nav-link" href="' . $url_lang . 'Lehrdeputate/"><span>' . menu('lehrdeputat_info') . '</span></a></li>';

            # Erfassung
            $deputate_main .= '<li class="nav-item ';
            if ($subdir == 'ld_erfassung') {
                $deputate_main .= ' navsub_active';
            } else {
                $deputate_main .= ' navsub';
            }
            $deputate_main .= '"><a class="nav-link" href="' . $url_lang . 'Lehrdeputate/Erfassung/Verpflichtete"><span>' . menu('ld_erfassung') . '</span></a>';
            if ($subdir == 'ld_erfassung') {
                $deputate_main .= '<ul class="nav flex-column">';

                $deputate_main .= '<li class="nav-item';
                if ($filename == 'lehrdeputat_personen') {
                    $deputate_main .= ' active';
                }
                $deputate_main .= '"><a class="nav-link" href="' . $url_lang . 'Lehrdeputate/Erfassung/Verpflichtete"><span>' . menu('lehrdeputat_personen') . '</span></a></li>';

                $deputate_main .= '<li class="nav-item';
                if ($filename == 'lehrdeputat_veranstaltungen') {
                    $deputate_main .= ' active';
                }
                $deputate_main .= '"><a class="nav-link" href="' . $url_lang . 'Lehrdeputate/Erfassung/Veranstaltungen"><span>' . menu('lehrdeputat_veranstaltungen') . '</span></a></li>';

                $deputate_main .= '<li class="nav-item';
                if ($filename == 'lehrdeputat_arbeiten') {
                    $deputate_main .= ' active';
                }
                $deputate_main .= '"><a class="nav-link" href="' . $url_lang . 'Lehrdeputate/Erfassung/Arbeiten"><span>' . menu('lehrdeputat_arbeiten') . '</span></a></li>';

                $deputate_main .= '</ul>';
            }
            $deputate_main .= '</li>';

            # Prüfung
            $deputate_main .= '<li class="nav-item ';
            if ($subdir == 'ld_pruefung') {
                $deputate_main .= ' navsub_active';
            } else {
                $deputate_main .= ' navsub';
            }
            $deputate_main .= '"><a class="nav-link" href="' . $url_lang . 'Lehrdeputate/Freigabe/Uebermittlung"><span>' . menu('ld_pruefung') . '</span></a>';
            if ($subdir == 'ld_pruefung') {
                $deputate_main .= '<ul class="nav flex-column">';

                $deputate_main .= '<li class="nav-item';
                if ($filename == 'lehrdeputat_uebermittlung') {
                    $deputate_main .= ' active';
                }
                $deputate_main .= '"><a class="nav-link" href="' . $url_lang . 'Lehrdeputate/Freigabe/Uebermittlung"><span>' . menu('lehrdeputat_uebermittlung') . '</span></a></li>';

                $deputate_main .= '<li class="nav-item';
                if ($filename == 'lehrdeputat_bestaetigung') {
                    $deputate_main .= ' active';
                }
                $deputate_main .= '"><a class="nav-link" href="' . $url_lang . 'Lehrdeputate/Freigabe/Bestaetigung"><span>' . menu('lehrdeputat_bestaetigung') . '</span></a></li>';

                $deputate_main .= '<li class="nav-item';
                if ($filename == 'lehrdeputat_export_ls') {
                    $deputate_main .= ' active';
                }
                $deputate_main .= '"><a class="nav-link" href="' . $url_lang . 'Lehrdeputate/Freigabe/Export"><span>' . menu('lehrdeputat_export_ls') . '</span></a></li>';

                $deputate_main .= '</ul>';
            }
            $deputate_main .= '</li>';

            # Verwaltung
            if (in_array(3, $userrights) or $user_type > 4) {
                $deputate_main .= '<li class="nav-item ';
                if ($subdir == 'mgmt_deputat') {
                    $deputate_main .= ' navsub_active';
                } else {
                    $deputate_main .= ' navsub';
                }
                $deputate_main .= '"><a class="nav-link" href="' . $url_lang . 'Lehrdeputate/Verwaltung"><span>' . menu('management') . '</span></a>';
                if ($subdir == 'mgmt_deputat') {
                    $deputate_main .= '<ul class="nav flex-column">';

                    $deputate_main .= '<li class="nav-item';
                    if ($filename == 'deputat_mgmt_lehrstuhl') {
                        $deputate_main .= ' active';
                    }
                    $deputate_main .= '"><a class="nav-link" href="' . $url_lang . 'Lehrdeputate/Verwaltung/Lehrstuhl"><span>' . menu('deputat_mgmt_lehrstuhl') . '</span></a></li>';

                    $deputate_main .= '<li class="nav-item';
                    if ($filename == 'deputat_mgmt_user') {
                        $deputate_main .= ' active';
                    }
                    $deputate_main .= '"><a class="nav-link" href="' . $url_lang . 'Lehrdeputate/Verwaltung/Verpflichtete"><span>' . menu('deputat_mgmt_user') . '</span></a></li>';

                    $deputate_main .= '<li class="nav-item';
                    if ($filename == 'deputat_mgmt_deficit') {
                        $deputate_main .= ' active';
                    }
                    $deputate_main .= '"><a class="nav-link" href="' . $url_lang . 'Lehrdeputate/Verwaltung/Deficit"><span>' . menu('deputat_mgmt_deficit') . '</span></a></li>';

                    $deputate_main .= '<li class="nav-item';
                    if ($filename == 'deputat_mgmt_cross_check') {
                        $deputate_main .= ' active';
                    }
                    $deputate_main .= '"><a class="nav-link" href="' . $url_lang . 'Lehrdeputate/Verwaltung/Cross-Check-Courses"><span>' . menu('deputat_mgmt_cross_check') . '</span></a></li>';

                    $deputate_main .= '<li class="nav-item';
                    if ($filename == 'deputat_mgmt') {
                        $deputate_main .= ' active';
                    }
                    $deputate_main .= '"><a class="nav-link" href="' . $url_lang . 'Lehrdeputate/Verwaltung/Manuelle-Erfassung"><span>' . menu('Manuelle_Erfassung') . '</span></a></li>';

                    $deputate_main .= '<li class="nav-item';
                    if ($filename == 'deputat_export') {
                        $deputate_main .= ' active';
                    }
                    $deputate_main .= '"><a class="nav-link" href="' . $url_lang . 'Lehrdeputate/Verwaltung/Export"><span>' . menu('deputat_export') . '</span></a></li>';

                    $deputate_main .= '<li class="nav-item';
                    if ($filename == 'lehrdeputat_antragsrunden') {
                        $deputate_main .= ' active';
                    }
                    $deputate_main .= '"><a class="nav-link" href="' . $url_lang . 'Lehrdeputate/Antragsrunden"><span>' . menu('lehrdeputat_antragsrunden') . '</span></a></li>';

                    $deputate_main .= '<li class="nav-item';
                    if ($filename == 'lehrdeputat_import') {
                        $deputate_main .= ' active';
                    }
                    $deputate_main .= '"><a class="nav-link" href="' . $url_lang . 'Lehrdeputate/Verwaltung/Import"><span>' . menu('lehrdeputat_import') . '</span></a></li>';


                    $deputate_main .= '</ul>';
                }
                $deputate_main .= '</li>';
            }

            $deputate_main .= '</ul>';
        }
        $deputate_main .= '</li>';
    }

    # SPECIALIZATION CIVIL ENG
    if (module_active('masterbi') and $user_type > 1) {
        # Specialization Civil Eng
        $masterbi_main .= '<li class="nav-item ';
        if ($subdir == 'lehre_bimaster') {
            $masterbi_main .= ' navsub_active';
        } else {
            $masterbi_main .= ' navsub';
        }
        $masterbi_main .= '"><a class="nav-link" href="' . $url_lang . 'Lehrverwaltung/Master-Vertiefung-BI"><span>' . menu('lehre_bimaster') . '</span></a>';
        if ($subdir == 'lehre_bimaster') {
            $masterbi_main .= '<ul class="nav flex-column">';

            $masterbi_main .= '<li class="nav-item';
            if ($filename == 'lehre_bimaster') {
                $masterbi_main .= ' active';
            }
            $masterbi_main .= '"><a class="nav-link" href="' . $url_lang . 'Lehrverwaltung/Master-Vertiefung-BI"><span>' . menu('bi_notification') . '</span></a></li>';

            if (in_array(8, $userrights) or $user_type > 4) {
                $masterbi_main .= '<li class="nav-item';
                if ($filename == 'lehre_bimaster_antragsrunden') {
                    $masterbi_main .= ' active';
                }
                $masterbi_main .= '"><a class="nav-link" href="' . $url_lang . 'Lehrverwaltung/Master-Vertiefung-BI/Verwaltung"><span>' . menu('deputat_mgmt') . '</span></a></li>';
            }

            $masterbi_main .= '</ul>';
        }
        $masterbi_main .= '</li>';
    }

    #MODULE MANAGEMENT
    if (module_active('modulemanagement') and $user_type > 1) {
        $modulemanagement_main .= '<li class="nav-item ';
        if ($dir == 'study_modul') {
            $modulemanagement_main .= ' navsub_active';
        } else {
            $modulemanagement_main .= ' navsub';
        }
        $modulemanagement_main .= '"><a class="nav-link" href="' . $url_lang . 'Module-Management/"><span>' . menu('module_management') . '</span></a>';
        if ($dir == 'study_modul') {
            $modulemanagement_main .= '<ul class="nav flex-column">';
            $modulemanagement_main .= '<li class="nav-item';
            if ($filename == 'study_modul_info') {
                $modulemanagement_main .= ' active';
            }
            $modulemanagement_main .= '"><a class="nav-link" href="' . $url_lang . 'Module-Management/"><span>' . menu('time_tracking_info') . '</span></a></li>';

            $modulemanagement_main .= '<li class="nav-item';
            if ($filename == 'study_modul_submit_module') {
                $modulemanagement_main .= ' active';
            }
            $modulemanagement_main .= '"><a class="nav-link" href="' . $url_lang . 'Module-Management/Submit-Module"><span>' . menu('study_modul_new_module') . '</span></a></li>';

            $modulemanagement_main .= '<li class="nav-item';
            if ($filename == 'study_modul_edit') {
                $modulemanagement_main .= ' active';
            }
            $modulemanagement_main .= '"><a class="nav-link" href="' . $url_lang . 'Module-Management/Change-Module"><span>' . menu('study_modul_change_module') . '</span></a></li>';


            if (in_array(12, $userrights) or $user_type > 4) {
                $modulemanagement_main .= '<li class="nav-item ';
                if ($subdir == 'study_modul_admin') {
                    $modulemanagement_main .= ' navsub_active';
                } else {
                    $modulemanagement_main .= ' navsub';
                }
                $modulemanagement_main .= '"><a class="nav-link" href="' . $url_lang . 'Module-Management/study_modul_admin/mgmt"><span>' . menu('lehrevaluation_mgmt') . '</span></a>';
                if ($subdir == 'study_modul_admin') {
                    $modulemanagement_main .= '<ul class="nav flex-column">';
                    # Overview
                    $modulemanagement_main .= '<li class="nav-item';
                    if ($filename == 'study_modul_admin') {
                        $modulemanagement_main .= ' active';
                    }
                    $modulemanagement_main .= '"><a class="nav-link" href="' . $url_lang . 'Module-Management/study_modul_admin"><span>' . menu('rotation_overview') . '</span></a></li>';
                    # export
                    $modulemanagement_main .= '<li class="nav-item';
                    if ($filename == 'study_modul_export') {
                        $modulemanagement_main .= ' active';
                    }
                    $modulemanagement_main .= '"><a class="nav-link" href="' . $url_lang . 'Module-Management/study_modul_admin/export"><span>' . menu('deputat_export') . '</span></a></li>';

                    $modulemanagement_main .= '<li class="nav-item';
                    if ($filename == 'study_modul_application_round') {
                        $modulemanagement_main .= ' active';
                    }
                    $modulemanagement_main .= '"><a class="nav-link" href="' . $url_lang . 'Module-Management/Application-Rounds"><span>' . menu('study_modul_application_round') . '</span></a></li>';

                    $modulemanagement_main .= '<li class="nav-item';
                    if ($filename == 'study_modul_questionnaire_aol') {
                        $modulemanagement_main .= ' active';
                    }
                    $modulemanagement_main .= '"><a class="nav-link" href="' . $url_lang . 'Module-Management/Questionnaire-AoL"><span>' . menu('study_modul_questionnaire_aol') . '</span></a></li>';

                    $modulemanagement_main .= '<li class="nav-item';
                    if ($filename == 'study_modul_aol_results') {
                        $modulemanagement_main .= ' active';
                    }
                    $modulemanagement_main .= '"><a class="nav-link" href="' . $url_lang . 'Module-Management/AoL_results"><span>' . menu('study_modul_aol_results') . '</span></a></li>';

                    $modulemanagement_main .= '</ul>';
                }
                $modulemanagement_main .= '</li>';

            }
            $modulemanagement_main .= '</ul>';
        }
        $modulemanagement_main .= '</li>';
    }

    # INTERNSHIP
    if (module_active('praktikum') and $user_type > 0) {
        $praktikum_main .= '<li class="nav-item ';
        if ($subdir == 'prak') {
            $praktikum_main .= ' navsub_active';
        } else {
            $praktikum_main .= ' navsub';
        }
        if ($user_type > 1) {
            $praktikum_main .= '"><a class="nav-link" href="' . $url_lang . 'Praktikum/Admin"><span>' . menu('praktikum') . '</span></a>';
        }
        if ($user_type == 1) {
            $praktikum_main .= '"><a class="nav-link" href="' . $url_lang . 'Praktikum/Student"><span>' . menu('praktikum') . '</span></a>';

        }
        if ($subdir == 'prak') {
            $praktikum_main .= '<ul class="nav flex-column">';
            if ($user_type > 1) {
                $praktikum_main .= '<li class="nav-item';

                $praktikum_main .= ' active';

                $praktikum_main .= '"><a class="nav-link" href="' . $url_lang . 'Praktikum/Admin"><span>' . menu('praktikum') . '</span></a>';

                $praktikum_main .= '<ul class="nav flex-column">';
                $praktikum_main .= '<li class="nav-item';
                if ($filename == 'praktikum_admin') {
                    $praktikum_main .= ' active';
                }
                $praktikum_main .= '"><a class="nav-link" href="' . $url_lang . 'Praktikum/Admin"><span>' . menu('praktikum_admin') . '</span></a></li>';

                $praktikum_main .= '<li class="nav-item';
                if ($filename == 'praktikum_field') {
                    $praktikum_main .= ' active';
                }
                $praktikum_main .= '"><a class="nav-link" href="' . $url_lang . 'Praktikum/Field"><span>' . menu('praktikum_field') . '</span></a></li>';

                if (in_array(17, $userrights) || $user_type > 1) {
                    $praktikum_main .= '<li class="nav-item';
                    if ($filename == 'praktikum_export') {
                        $praktikum_main .= ' active';
                    }
                    $praktikum_main .= '"><a class="nav-link" href="' . $url_lang . 'Praktikum/Export"><span>' . menu('praktikum_export') . '</span></a></li>';
                }
                $praktikum_main .= '</ul>';

                $praktikum_main .= '</li>';
            }

            if ($user_type == 1) {
                $praktikum_main .= '<li class="nav-item';
                if ($filename == 'praktikum_student') {
                    $praktikum_main .= ' active';
                }
                $praktikum_main .= '"><a class="nav-link" href="' . $url_lang . 'Praktikum/Student"><span>' . menu('praktikum') . '</span></a>';

                $praktikum_main .= '<ul class="nav flex-column">';
                $praktikum_main .= '<li class="nav-item';
                if ($filename == 'praktikum_student') {
                    $praktikum_main .= ' active';
                }
                $praktikum_main .= '"><a class="nav-link" href="' . $url_lang . 'Praktikum/Student"><span>' . menu('praktikum_student') . '</span></a></li>';
                $praktikum_main .= '</ul>';

                $praktikum_main .= '</li>';
            }
            $praktikum_main .= '</ul>';
        }
    }

    # PROJECT STUDIES
    if (module_active('project_studies') and $user_type > 0) {
        if (!in_array(22, $userrights) and $user_type < 4) {
            $project_studies_main .= '<li class="nav-item ';
            if ($dir == 'project_studies') {
                $project_studies_main .= ' navsub_active';
            } else {
                $project_studies_main .= ' navsub';
            }
            $project_studies_main .= '"><a class="nav-link" href="' . $url_lang . 'Projectstudies/Info"><span>' . menu('lehre_projectstudies') . '</span></a>';
            if ($dir == 'project_studies') {
                $project_studies_main .= '<ul class="nav flex-column">';
                #info
                $project_studies_main .= '<li class="nav-item';
                if ($filename == 'lehre_projectstudies_info') {
                    $project_studies_main .= ' active';
                }
                $project_studies_main .= '"><a class="nav-link" href="' . $url_lang . 'Projectstudies/Info"><span>' . menu('lehrdeputat_info') . '</span></a></li>';

                $project_studies_main .= '<li class="nav-item';
                if ($filename == 'thesis_project_offer') {
                    $project_studies_main .= ' active';
                }
                $project_studies_main .= '"><a class="nav-link" href="' . $url_lang . 'Theses/Projects/"><span>' . menu('thesis_project_offer') . '</span></a></li>';
                $project_studies_main .= '<li class="nav-item';
                if ($filename == 'lehre_projectstudies') {
                    $project_studies_main .= ' active';
                }
                $project_studies_main .= '"><a class="nav-link" href="' . $url_lang . 'Projectstudies"><span>' . menu('lehre_projectstudies') . '</span></a></li>';
                $project_studies_main .= '</ul>';
            }
            $project_studies_main .= '</li>';
        }

        if (in_array(22, $userrights) or $user_type > 4) {
            $project_studies_main .= '<li class="nav-item ';
            if ($dir == 'project_studies') {
                $project_studies_main .= ' navsub_active';
            } else {
                $project_studies_main .= ' navsub';
            }
            $project_studies_main .= '"><a class="nav-link" href="' . $url_lang . 'Projectstudies/Info"><span>' . menu('lehre_projectstudies') . '</span></a>';
            if ($dir == 'project_studies') {
                $project_studies_main .= '<ul class="nav flex-column">';
                #info
                $project_studies_main .= '<li class="nav-item';
                if ($filename == 'lehre_projectstudies_info') {
                    $project_studies_main .= ' active';
                }
                $project_studies_main .= '"><a class="nav-link" href="' . $url_lang . 'Projectstudies/Info"><span>' . menu('lehrdeputat_info') . '</span></a></li>';

                # PROJECT STUDIES OFFERS
                if (module_active('projectstudiesoffer')) {
                    $project_studies_main .= '<li class="nav-item';
                    if ($filename == 'thesis_project_offer') {
                        $project_studies_main .= ' active';
                    }
                    $project_studies_main .= '"><a class="nav-link" href="' . $url_lang . 'Theses/Projects/"><span>' . menu('lehre_projectstudies_offer') . '</span></a></li>';
                }

                # PROJECT STUDIES
                $project_studies_main .= '<li class="nav-item';
                if ($filename == 'lehre_projectstudies') {
                    $project_studies_main .= ' active';
                }
                $project_studies_main .= '"><a class="nav-link" href="' . $url_lang . 'Projectstudies"><span>' . menu('chair_overview') . '</span></a></li>';


                # PROJECT STUDIES MGMT
                $project_studies_main .= '<li class="nav-item ';
                if ($subdir == 'project_mgmt') {
                    $project_studies_main .= ' navsub_active';
                } else {
                    $project_studies_main .= ' navsub';
                }
                $project_studies_main .= '"><a class="nav-link" href="' . $url_lang . 'Projectstudies/Verwaltung/Info"><span>' . menu('lehre_projectstudies_mgmt') . '</span></a>';
                if ($subdir == 'project_mgmt') {
                    $project_studies_main .= '<ul class="nav flex-column">';
                    # Overview
                    $project_studies_main .= '<li class="nav-item';
                    if ($filename == 'lehre_projectstudies_mgmt') {
                        $project_studies_main .= ' active';
                    }
                    $project_studies_main .= '"><a class="nav-link" href="' . $url_lang . 'Projectstudies/Verwaltung/"><span>' . menu('rotation_overview') . '</span></a></li>';
                    # Configration
                    $project_studies_main .= '<li class="nav-item';
                    if ($filename == 'lehre_projectstudies_mgmt_config') {
                        $project_studies_main .= ' active';
                    }
                    $project_studies_main .= '"><a class="nav-link" href="' . $url_lang . 'Projectstudies/Verwaltung/Einstellungen"><span>' . menu('thesis_config') . '</span></a></li>';

                    # export
                    $project_studies_main .= '<li class="nav-item';
                    if ($filename == 'lehre_projectstudies_export') {
                        $project_studies_main .= ' active';
                    }
                    $project_studies_main .= '"><a class="nav-link" href="' . $url_lang . 'Projectstudies/Verwaltung/Export"><span>' . menu('deputat_export') . '</span></a></li>';

                    if (module_active('aol')) {
                        # PROJECT STUDIES AOL
                        $project_studies_main .= '<li class="nav-item';
                        if ($filename == 'lehre_questionnaire_ps_mgmt') {
                            $project_studies_main .= ' active';
                        }
                        $project_studies_main .= '"><a class="nav-link" href="' . $url_lang . 'Projectstudies/Verwaltung/AoL/Fragen"><span>' . menu('lehre_questionnaire_ps_mgmt') . '</span></a></li>';

                        # PROJECT STUDIES AOL EXPORT
                        $project_studies_main .= '<li class="nav-item';
                        if ($filename == 'lehre_questionnaire_ps_results') {
                            $project_studies_main .= ' active';
                        }
                        $project_studies_main .= '"><a class="nav-link" href="' . $url_lang . 'Projectstudies/Verwaltung/AoL/Results"><span>' . menu('lehre_questionnaire_ps_results') . '</span></a></li>';
                    }
                    $project_studies_main .= '</ul>';
                }
                $project_studies_main .= '</li>';

                $project_studies_main .= '</ul>';
            }
            $project_studies_main .= '</li>';
        }
    }

    # RIGHTS
    if (module_active('rights') and $user_type > 1) {
        $rights_main .= '<li class="nav-item';
        if ($subdir == 'rights') {
            $rights_main .= ' navsub_active';
        } else {
            $rights_main .= ' navsub';
        }
        $rights_main .= '"><a class="nav-link" href="' . $url_lang . 'Verwaltung/Rollen/Informationen"><span>' . menu('rights') . '</span></a>';

        if ($subdir == 'rights' || $subdir == 'rights_management') {
            $rights_main .= '<ul class="nav flex-column">';

            # RIGHTS INFORMATION
            $rights_main .= '<li class="nav-item';
            if ($filename == 'rights_info') {
                $rights_main .= ' active';
            }
            $rights_main .= '"><a class="nav-link" href="' . $url_lang . 'Verwaltung/Rollen/Informationen"><span>' . menu('rights_info') . '</span></a></li>';

            # RIGHTS REQUESTS
            $rights_main .= '<li class="nav-item';
            if ($filename == 'rights') {
                $rights_main .= ' active';
            }
            $rights_main .= '"><a class="nav-link" href="' . $url_lang . 'Verwaltung/Rollen"><span>' . menu('rights_requests') . '</span></a></li>';

            # RIGHTS MANAGEMENT
            if (in_array(17, $userrights) || $user_type > 4) {
                $rights_main .= '<li class="nav-item';
                if ($subdir == 'rights_management') {
                    $rights_main .= ' navsub_active';
                } else {
                    $rights_main .= ' navsub';
                }
                $rights_main .= '"><a class="nav-link" href="' . $url_lang . 'Verwaltung/Rollen/Verwaltung/Dashboard"><span>' . menu('rights_management') . '</span></a>';

                if ($subdir == 'rights_management') {
                    $rights_main .= '<ul class="nav flex-column">';

                    # RIGHTS APPROVAL
                    $rights_main .= '<li class="nav-item';
                    if ($filename == 'rights_approval') {
                        $rights_main .= ' active';
                    }
                    $rights_main .= '"><a class="nav-link" href="' . $url_lang . 'Verwaltung/Rollen/Approval"><span>' . menu('rights_overview') . '</span></a></li>';

                    # RIGHTS CONFIG
                    $rights_main .= '<li class="nav-item';
                    if ($filename == 'rights_mgmt') {
                        $rights_main .= ' active';
                    }
                    $rights_main .= '"><a class="nav-link" href="' . $url_lang . 'Verwaltung/Rollen/Mgmt"><span>' . menu('rights_config') . '</span></a></li>';

                    # RIGHTS EXPORT
                    $rights_main .= '<li class="nav-item';
                    if ($filename == 'rights_export') {
                        $rights_main .= ' active';
                    }
                    $rights_main .= '"><a class="nav-link" href="' . $url_lang . 'Verwaltung/Rollen/Verwaltung/Export"><span>' . menu('rights_export') . '</span></a></li>';

                    $rights_main .= '</ul>';
                }

                $rights_main .= '</li>';
            }

            $rights_main .= '</ul>';
        }
        $rights_main .= '</li>';
    }

    # ROTATION LIST
    if (module_active('rotationlists') and $user_type > 1) {
        # ROTATION LIST
        $rotationlists_main .= '<li class="nav-item ';
        if ($subdir == 'lehre_rotation') {
            $rotationlists_main .= ' navsub_active';
        } else {
            $rotationlists_main .= ' navsub';
        }
        $rotationlists_main .= '"><a class="nav-link" href="' . $url_lang . 'Lehrverwaltung/Rotationslisten/Uebersicht"><span>' . menu('lehre_rotation') . '</span></a>';
        if ($subdir == 'lehre_rotation') {
            $rotationlists_main .= '<ul class="nav flex-column">';

            $rotationlists_main .= '<li class="nav-item ';
            if ($filename == 'rotation_overview') {
                $rotationlists_main .= 'active';
            }
            $rotationlists_main .= '"><a class="nav-link" href="' . $url_lang . 'Lehrverwaltung/Rotationslisten/Uebersicht"><span>' . menu('rotation_overview') . '</span></a>';

            $rotationlists_main .= '</li>';

            if (in_array(14, $userrights) or $user_type > 4) {
                $rotationlists_main .= '<li class="nav-item ';
                if ($filename == 'rotation_assign') {
                    $rotationlists_main .= 'active';
                }
                $rotationlists_main .= '"><a class="nav-link" href="' . $url_lang . 'Lehrverwaltung/Rotationslisten/Zuteilung/"><span>' . menu('rotation_assign') . '</span></a>';
                $rotationlists_main .= '</li>';

                $rotationlists_main .= '<li class="nav-item ';
                if ($filename == 'rotation_lists') {
                    $rotationlists_main .= 'active';
                }
                $rotationlists_main .= '"><a class="nav-link active" href="' . $url_lang . 'Lehrverwaltung/Rotationslisten/Aufgaben/"><span>' . menu('rotation_lists') . '</span></a>';
                $rotationlists_main .= '</li>';
            }

            $rotationlists_main .= '</ul>';
        }
        $rotationlists_main .= '</li>';
    }

    # STUDY AWARDS
    if (module_active('awards') and $user_type > 1) {
        $awards_main .= '<li class="nav-item ';
        if ($subdir == 'lehre_preise') {
            $awards_main .= ' navsub_active';
        } else {
            $awards_main .= ' navsub';
        }
        $awards_main .= '"><a class="nav-link" href="' . $url_lang . 'Lehrverwaltung/Studienpreise"><span>' . menu('lehre_preise') . '</span></a>';
        if ($subdir == 'lehre_preise') {
            $awards_main .= '<ul class="nav flex-column">';

            $awards_main .= '<li class="nav-item';
            if ($filename == 'lehre_preise') {
                $awards_main .= ' active';
            }
            $awards_main .= '"><a class="nav-link" href="' . $url_lang . 'Lehrverwaltung/Studienpreise"><span>' . menu('lehre_preise') . '</span></a></li>';

            if (in_array(9, $userrights) or $user_type > 4) {
                $awards_main .= '<li class="nav-item';
                if ($filename == 'lehre_preise_mgmt') {
                    $awards_main .= ' active';
                }
                $awards_main .= '"><a class="nav-link" href="' . $url_lang . 'Lehrverwaltung/Studienpreise/Verwaltung"><span>' . menu('deputat_mgmt') . '</span></a></li>';

                $awards_main .= '<li class="nav-item';
                if ($filename == 'lehre_preise_antragsrunden') {
                    $awards_main .= ' active';
                }
                $awards_main .= '"><a class="nav-link" href="' . $url_lang . 'Lehrverwaltung/Studienpreise/Semester"><span>' . menu('lehre_preise_antragsrunden') . '</span></a></li>';
            }
            $awards_main .= '</ul>';
        }
    }

    # STUDENT ASSISTANTS
    if (module_active('hiwis') and $user_type > 0) {
        $time_tracking_main .= '<li class="nav-item ';
        if ($dir == 'time_tracking') {
            $time_tracking_main .= ' navsub_active';
        } else {
            $time_tracking_main .= ' navsub';
        }
        $time_tracking_main .= '"><a class="nav-link" href="' . $url_lang . 'Zeiterfassung"><span>' . menu('hiwi') . '</span></a>';

        if ($dir == 'time_tracking') {
            $time_tracking_main .= '<ul class="nav flex-column">';

            $time_tracking_main .= '<li class="nav-item';
            if ($filename == 'time_tracking_info') {
                $time_tracking_main .= ' active';
            }
            $time_tracking_main .= '"><a class="nav-link" href="' . $url_lang . 'Zeiterfassung"><span>' . menu('time_tracking_info') . '</span></a></li>';
            $time_tracking_main .= '<li class="nav-item ';
            if ($subdir == 'time_tracking') {
                $time_tracking_main .= ' navsub_active';
            } else {
                $time_tracking_main .= ' navsub';
            }
            if (in_array(20, $userrights) || isUserSupervisor()) {
                $time_tracking_main .= '"><a class="nav-link" href="' . $url_lang . 'Zeiterfassung/Verwaltung/"><span>' . menu('management') . '</span></a>';
            } else {
                $time_tracking_main .= '"><a class="nav-link" href="' . $url_lang . 'Zeiterfassung/Uebersicht/"><span>' . menu('student_overview') . '</span></a>';
            }
            if ($subdir == 'time_tracking') {
                $time_tracking_main .= '<ul class="nav flex-column">';
                if (in_array(20, $userrights) || isUserSupervisor()) {
                    $time_tracking_main .= '<li class="nav-item';
                    if ($filename == 'time_tracking_chair_overview') {
                        $time_tracking_main .= ' active';
                    }
                    $time_tracking_main .= '"><a class="nav-link" href="' . $url_lang . 'Zeiterfassung/Lehrstuhlüberblick"><span>' . menu('time_tracking_chair_overview') . '</span></a></li>';
                    $time_tracking_main .= '<li class="nav-item';
                    if ($filename == 'time_tracking_chair_export') {
                        $time_tracking_main .= ' active';
                    }
                    $time_tracking_main .= '"><a class="nav-link" href="' . $url_lang . 'Zeiterfassung/Lehrstuhlüberblick/Export"><span>' . menu('time_tracking_chair_export') . '</span></a></li>';

                } else {
                    $time_tracking_main .= '<li class="nav-item';
                    if ($filename == 'time_tracking_attendance' || $filename == 'time_tracking_calendar_view') {
                        $time_tracking_main .= ' active';
                    }
                    $time_tracking_main .= '"><a class="nav-link" href="' . $url_lang . 'Zeiterfassung/Anwesenheiten"><span>' . menu('time_tracking_attendance') . '</span></a></li>';

                    $time_tracking_main .= '<li class="nav-item';
                    if ($filename == 'time_tracking_absence') {
                        $time_tracking_main .= ' active';
                    }
                    $time_tracking_main .= '"><a class="nav-link" href="' . $url_lang . 'Zeiterfassung/Abwesenheiten/"><span>' . menu('time_tracking_absence') . '</span></a></li>';

                    $time_tracking_main .= '<li class="nav-item';
                    if ($filename == 'time_tracking_contract_overview') {
                        $time_tracking_main .= ' active';
                    }
                    $time_tracking_main .= '"><a class="nav-link" href="' . $url_lang . 'Zeiterfassung/Vertrag/"><span>' . menu('time_tracking_contract_overview') . '</span></a></li>';
                }

                if (isUserSupervisor()) {
                    // The user is a supervisor
                    $time_tracking_main .= '<li class="nav-item';
                    if ($filename == 'time_tracking_chair_leave_request') {
                        $time_tracking_main .= ' active';
                    }
                    $time_tracking_main .= '"><a class="nav-link" href="' . $url_lang . 'Zeiterfassung/Lehrstuhlüberblick/Abwesenheiten"><span>' . menu('time_tracking_chair_leave_request') . '</span></a></li>';
                }

                if (in_array(20, $userrights)) {
                    $time_tracking_main .= '<li class="nav-item';
                    if ($filename == 'time_tracking_contract_management') {
                        $time_tracking_main .= ' active';
                    }
                    $time_tracking_main .= '"><a class="nav-link" href="' . $url_lang . 'Zeiterfassung/Verwaltung/Vertragmanagement"><span>' . menu('time_tracking_contract_management') . '</span></a></li>';
                }
                $time_tracking_main .= "</ul></li>";
            }

            $time_tracking_main .= '</ul>';
        }
        $time_tracking_main .= '</li>';
    }


    $navigation_section = ['code_of_conduct_main' => $code_of_conduct_main, 'thesis_main' => $thesis_main, 'third_party_funding_main' => $third_party_funding_main, 'kennzahlen_main' => $kennzahlen_main, 'lehrauftraege_main' => $lehrauftraege_main, 'evaluation_main' => $evaluation_main, 'deputate_main' => $deputate_main, 'masterbi_main' => $masterbi_main, 'modulemanagement_main' => $modulemanagement_main, 'praktikum_main' => $praktikum_main, 'project_studies_main' => $project_studies_main, 'rights_main' => $rights_main, 'rotationlists_main' => $rotationlists_main, 'awards_main' => $awards_main, 'time_tracking_main' => $time_tracking_main];




    if ($_SESSION['language'] == 'de') {

        echo $navigation_section['thesis_main'];

        echo $navigation_section['code_of_conduct_main'];

        echo $navigation_section['third_party_funding_main'];

        echo $navigation_section['kennzahlen_main'];

        echo $navigation_section['lehrauftraege_main'];

        echo $navigation_section['evaluation_main'];

        echo $navigation_section['deputate_main'];

        echo $navigation_section['masterbi_main'];

        echo $navigation_section['modulemanagement_main'];

        echo $navigation_section['praktikum_main'];

        echo $navigation_section['project_studies_main'];

        echo $navigation_section['rights_main'];

        echo $navigation_section['rotationlists_main'];

        echo $navigation_section['awards_main'];

        echo $navigation_section['time_tracking_main'];

    } elseif ($_SESSION['language'] == 'en') {

        echo $navigation_section['code_of_conduct_main'];

        echo $navigation_section['praktikum_main'];

        echo $navigation_section['kennzahlen_main'];

        echo $navigation_section['modulemanagement_main'];

        echo $navigation_section['project_studies_main'];

        echo $navigation_section['rights_main'];

        echo $navigation_section['rotationlists_main'];

        echo $navigation_section['masterbi_main'];

        echo $navigation_section['awards_main'];

        echo $navigation_section['lehrauftraege_main'];

        echo $navigation_section['evaluation_main'];

        echo $navigation_section['deputate_main'];

        echo $navigation_section['thesis_main'];

        echo $navigation_section['third_party_funding_main'];

        echo $navigation_section['time_tracking_main'];
    }
}

echo '</ul>';
echo '</div>';
echo '</nav>';
echo '</div>';
