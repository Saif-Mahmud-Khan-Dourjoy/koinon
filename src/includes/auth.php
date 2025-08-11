<?php

global $db, $ip, $time, $url, $userright_cat,$module;
if (!defined('koinon_cms')) {
    die('no access!');
}
if (!isset($access)) {
    die('access not defined');
}
if (!isset($rights)) {
    die('rights not defined');
}

# initialize guest status
$user_type      = 0;
$userrights[]   = 0;

# check for further rights
if ((!defined('logging_in') and $access > 0) || isset($request['sess']['user_id'])) {
    if (empty($request['sess']['user_id']) ||
            empty($request['sess']['uniq_session'])) {
        unset($_SESSION['user_id'], $_SESSION['uniq_session'], $_SESSION['user_type']);
        $_SESSION['error'] = 'Session abgelaufen - Bitte erneut einloggen!';
        $redir	= base64_encode(substr((string) $_SERVER['REQUEST_URI'], 1));
        redirect($url.'login.php?r='.$redir);
    } else {
        $userdata = [];
        /* STUDENT & CHAIR */
        $statement_qry = "SELECT id, username, user_type, last_active, firstname, lastname, contact_mail, contact_phone, contact_name, matrikel FROM user WHERE id=? AND user_session=? LIMIT 1";
        $statement = $db->prepare($statement_qry);
        $statement->bind_param('is', $request['db']['user_id'], $request['db']['uniq_session']);
        $statement->execute();
        $statement->bind_result($userdata['id'], $userdata['username'], $userdata['user_type'], $userdata['last_active'], $userdata['firstname'], $userdata['lastname'], $userdata['contact_mail'], $userdata['contact_phone'], $userdata['contact_name'], $userdata['matrikel']);
        if ($statement->fetch()) {
            /* CHAIR MGMT */
            $statement->close();
            $chair_qry = "SELECT o.org, l.shortname, l.name 
                            FROM user__org o JOIN lehrstuhl l ON o.org=l.id JOIN department d ON l.department=d.id  
                            WHERE o.active AND (l.active OR d.title_short = 'SP') 
                              AND o.last_used AND o.user_id=?";
            if ($result = $db->execute_query($chair_qry, [$userdata['id']])) {
                if ($result->num_rows == 1) {
                    if ($chairdata = $result->fetch_assoc()) {
                        $userdata['org'] = $chairdata['org'];
                        $userdata['org_short'] = $chairdata['shortname'];
                        $userdata['org_name'] = $chairdata['name'];
                    }
                    $result->close();
                } else {
                    # Fallback to MAIN org
                    $result->close();
                    $chair_qry = "SELECT o.org, l.shortname, l.name 
                                    FROM user__org o 
                                        JOIN lehrstuhl l 
                                            ON o.org=l.id 
                                        JOIN department d 
                                            ON l.department=d.id 
                                    WHERE o.active 
                                      AND (l.active OR d.title_short = 'SP') 
                                      AND o.main AND o.user_id=?   ";
                    if ($result = $db->execute_query($chair_qry, [$userdata['id']])) {
                        if ($result->num_rows == 1) {
                            if ($chairdata = $result->fetch_assoc()) {
                                $userdata['org'] = $chairdata['org'];
                                $userdata['org_short'] = $chairdata['shortname'];
                                $userdata['org_name'] = $chairdata['name'];
                                $result->close();
                                $update_query = "UPDATE user__org SET last_used=1 WHERE main AND active AND user_id=?";
                                $db->execute_query($update_query, [$userdata['id']]);
                            }
                        }
                    }
                }
            }

            /* RIGHTSMANAGEMENT */
            $user_type	=	$userdata['user_type'];
            $userrights = [0];
            $userdata['study_responsible'] = [];
            $userdata['study_responsible_str'] = '';
            /* assign special rights to authed users */
            $query = "SELECT user_type, rights, study_responsible FROM user__admin WHERE user_id=? AND active AND user_type<7 AND user_type>1";
            if ($result = $db->execute_query($query, [$userdata['id']])) {
                if ($result->num_rows == 1 and $admindata = $result->fetch_assoc()) {
                    $user_type	= (int)$admindata['user_type'];
                    $userdata['user_type'] = (int)$admindata['user_type'];

                    if (!empty($admindata['rights'])) {
                        $userrights = explode(',', (string) $admindata['rights']);
                        $userrights[] = 0;
                    }
                    if (!empty($admindata['study_responsible'])) {
                        $userdata['study_responsible'] = explode(',', (string) $admindata['study_responsible']);
                        $userdata['study_responsible_str'] = $admindata['study_responsible'];
                    }
                }
                $result->close();
            }

            if (!in_array($rights, $userrights) and $userdata['user_type'] < 5) {
                $_SESSION['error'] = 'Für einen Zugriff auf diese Seite benötigen Sie die Berechtigung für den Bereich <strong>'.$userright_cat[$rights].'</strong>!<br />Fordern Sie diese ggf. bei der Administration an.';
                $_SESSION['required_rights'] = $rights;
                $_SESSION['required_user_type'] = $access;
                $_SESSION['current_rights']  = implode(', ', $userrights);
                $_SESSION['accessed_module'] = $module;
                redirect($url . 'Errors/Permission');
            }

            if ($user_type < $access) {
                $_SESSION['error'] = 'Für einen Zugriff auf diese Seite sind höhere Benutzerrechte erforderlich. Die Sitzung wurde beendet.';
                $_SESSION['required_rights'] = $rights;
                $_SESSION['required_user_type'] = $access;
                $_SESSION['current_rights']  = implode(', ', $userrights);
                $_SESSION['accessed_module'] = $module;
                // unset($_SESSION['user_id'], $_SESSION['uniq_session'], $_SESSION['user_type']);
                redirect($url . 'Errors/Permission');
            }
            $userdata['ip'] = $ip;
            $update_query2 = "UPDATE user SET last_active = ?, last_ip = ? 
                              WHERE id = ? AND user_session = ?";
            $db->execute_query($update_query2, [
                $time,
                $ip,
                $userdata['id'],
                $request['db']['uniq_session'],
            ]);

            $request['sess']['contact_name']	= empty($userdata['firstname']) ? $userdata['username'] : $userdata['firstname'].' '.$userdata['lastname'];
        } else {
            $_SESSION['error'] = 'Die Session ist abgelaufen und die Sitzung wurde beendet.<br />Bitte erneut einloggen.';
            $_SESSION['error'] .= '<br />'.$statement->error;
            unset($_SESSION['user_id'], $_SESSION['uniq_session'], $_SESSION['user_type']);
            redirect($url.'login.php');
        }
    }
}
# DO NOT USE - ONLY INITIALIZED FOR ERROR HANDLING
# $user_type, $_SESSION['user_type'] and $userdata['user_type'] can be used interchangeably.
# However, $userdata['user_type'] will only be set if the user is logged in
$_SESSION['user_type'] = $user_type;
