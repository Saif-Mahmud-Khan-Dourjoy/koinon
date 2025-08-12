<?php

// global $user_type, $filename, $url_lang, $dir, $subdir, $userrights, $config,$db, $userdata, $active_modules;
global $user_type, $filename, $url_lang, $dir, $subdir, $userrights, $config,$db, $userdata;

if (!defined('koinon_cms')) {
    die('no access');
}

// # get active modules for portal
// $module_config_db = $db->query("SELECT module, active FROM config__menu");
// $active_modules = [];
// while ($module_tmp = $module_config_db->fetch_assoc()) {
//     $active_modules[$module_tmp['module']] = $module_tmp['active'];
// }
// function module_active(string $title): bool
// {
//     global $active_modules, $db;
//     if (isset($active_modules[$title])) {
//         return ($active_modules[$title] == 1);
//     } else {
//         $db->query("INSERT INTO config__menu (module, active) VALUES ('".$title."', 0)");
//         return false;
//     }
// }


function module_active(string $title): bool
{
    global $db, $userdata;

    $sql = "SELECT s.id
        FROM school_mgmt as s
        JOIN department as d on d.school_id = s.id
        JOIN lehrstuhl as l on l.department = d.id
        JOIN user__org as uo ON uo.org = l.id
        WHERE uo.active AND uo.last_used = 1 AND uo.user_id = ?";

    $user_school_req = $db->execute_query($sql, [$userdata['id']])->fetch_assoc();
    if ($user_school_req) {
        $school_id = $user_school_req['id'];

        # get active modules for school
        $active_modules = [];
        $sql = "SELECT config__menu.module, config__school_menu.active 
                    FROM config__school_menu 
                        JOIN config__menu on config__menu.id = config__school_menu.menu_id 
                    WHERE config__school_menu.school_id = ?";
        $module_config_db = $db->execute_query($sql, [$school_id]);
        while ($module_tmp = $module_config_db->fetch_assoc()) {
            $active_modules[$module_tmp['module']] = $module_tmp['active'];
        }

        if (isset($active_modules[$title])) {
            return ($active_modules[$title] == 1);
        } else {
            $sql = "SELECT id FROM config__menu WHERE module = ?";
            $menu_id_req = $db->execute_query($sql, [$title]);
            $menu_id_data = $menu_id_req->fetch_assoc();

            if (!$menu_id_data) {
                return false;
            }

            $menu_id = $menu_id_data['id'];

            // $db->query("INSERT INTO config__menu (module, active) VALUES ('".$title."', 0)");
            $insertQuery = "INSERT INTO config__school_menu (school_id, menu_id, active) VALUES (?, ?, 0)";
            $db->execute_query($insertQuery, [$school_id, $menu_id]);

            return false;
        }

    } else {
        $_SESSION['error'] = vars('no_school_error');
        return false;
    }
}

function chair_req_module(string $title): bool
{
    global $db, $userdata;

    $title = $db->real_escape_string($title);

    $sql = "SELECT l.`$title`
        FROM lehrstuhl as l
        JOIN user__org as uo ON uo.org = l.id
        WHERE uo.active AND uo.last_used AND uo.user_id = ?";
    $active_req = $db->execute_query($sql, [$userdata['id']]);

    if ($row = $active_req->fetch_assoc()) {
        return ($row[$title] == 1);
    }

    return false;
}
