<?php
global $db, $url_lang, $url, $ip, $time;
const koinon_cms = true;
const logging_in = true;
$access	=	0;
$rights = 0;

require_once('includes/global.php');

$filename	= 'login';
$dir 		= 'index';
$config['box_right'] = content(2);

# only for docker environments. Redirect for all other systems.
if (!isset($_ENV['DOCKER'])) {
    redirect($url_lang.'Login');
}

/* REDIRECT LOGGED IN USERS */
if (isset($request['sess']['user_id'])) {
    if (isset($request['get']['r'])) {
        $redir	= base64_decode((string) $request['get']['r']);
        redirect($url.$redir);
    } else {
        redirect($url_lang.'Startseite');
    }
}

# DISABLE DEPRECATED RIGHTS
$db->query("UPDATE user__admin a JOIN user__org o ON a.user_id=o.user_id SET a.active=0, o.active=0 WHERE a.right_until<CURDATE()");

$request['post']['login'] ??= '';
$_SESSION['login_error'] ??= 0;
$wrong_login = $request['sess']['login_error'] ?? 0;


if ($request['post']['login'] == 'true') {
    $username = $request['post']['username'];
    $pwd = $_POST['password'];
    $auth_type = 'ldap';

    if (!$request['post']['csrf_token'] or $request['post']['csrf_token'] !== $_SESSION['csrf_token']) {
        // return 405 http status code
        header($_SERVER['SERVER_PROTOCOL'] . ' 405 Method Not Allowed');
        exit;
    }

    /* CHECK LOGIN TIMES */
    /* LDAP */
    if ($auth_type == 'ldap') {
        if (empty($username) or empty($pwd) or (!valid_email($username) and strlen((string) $username) != 7)) {
            $request['sess']['error'] = vars('wrong_login');
            $request['post']['login'] = '';
            $_SESSION['login_error']++;
        } else {
            $ds = ldap_connect(LDAPDS) or die("TUM-Login-Server im Moment nicht erreichbar.");
            ldap_set_option($ds, LDAP_OPT_PROTOCOL_VERSION, 3);

            if ($ds) {
                // binding to ldap server
                $ldapbind = ldap_bind($ds, LDAPRDN, LDAPPASS);
                //verify
                if ($ldapbind) {
                    // search for user
                    if (valid_email($username)) {
                        $result = ldap_search($ds, 'dc=tum,dc=de', 'imEmailAdressen=' . $username);
                    } else {
                        $result = ldap_search($ds, 'dc=tum,dc=de', 'uid=' . $username);
                    }
                    if ($result) {
                        $info = ldap_get_entries($ds, $result);
                        if (ldap_count_entries($ds, $result) == 1) {
                            $userrdn = $info[0]['dn'];
                            $ldapbind = @ldap_bind($ds, $userrdn, $pwd);

                            if ($ldapbind) {
                                $user_org = $info[0]['imorgzug'][0];
                                $user_orgs = $info[0]['imorgzug'];

                                // Escape organization IDs and prepare a comma-separated list
                                $org_ids = array_map(fn ($org) => "'" . $db->real_escape_string($org) . "'", $user_orgs);
                                $org_ids_list = implode(',', $org_ids);
                                //Select active or "hidden fake chairs" that have one dedicated hidden(inactive) department Study Programs with title_short 'SP'
                                $auth_org = $db->query("SELECT lrz FROM lehrstuhl l JOIN department d ON l.department = d.id WHERE lrz IN ($org_ids_list) AND (l.active OR d.title_short = 'SP')");

                                $authed_org = false;
                                $user_auth_org = '';
                                if ($auth_org->num_rows == 1) {
                                    $authed_org = true;
                                    $user_auth_org = $user_org;
                                }

                                if (isset($info[0]['imorgzug'][1]) and !$authed_org) {
                                    $user_org2 = $info[0]['imorgzug'][1];
                                    $auth_org2 = $db->query("SELECT * FROM lehrstuhl WHERE lrz='" . $user_org2 . "' AND active");

                                    if ($auth_org2->num_rows == 1) {
                                        $authed_org = true;
                                        $user_auth_org = $user_org2;
                                    }
                                }

                                $uid = $info[0]['uid'][0];
                                if (!$authed_org) {
                                    /* WORKAROUND FOR EXTERNAL USERS */
                                    $get_predef_org = $db->query("SELECT u.id, a.org FROM user as u JOIN user__org as a ON u.id = a.user_id WHERE u.username='" . $uid . "' AND a.active AND a.main");
                                    if ($get_predef_org->num_rows == 1) {
                                        $authed_org = true;
                                        $lst = $get_predef_org->fetch_assoc(); #to check: org stored in DB?
                                        $auth_org_ext = $db->query("SELECT lrz FROM lehrstuhl WHERE id='" . $lst['org'] . "' AND active");
                                        $ext_org_get = $auth_org_ext->fetch_assoc();
                                        $user_auth_org = $ext_org_get['lrz'];
                                    } else {
                                        $request['sess']['error'] = vars('org_not_authed') . '<strong>' . $user_org . '</strong>';
                                        $request['post']['login'] = '';
                                        $_SESSION['login_error']++;
                                    }
                                }

                                if ($authed_org) {
                                    $user_type_ldap = $info[0]['imaffiliationprim'][0];

                                    $user_type_login = match ($user_type_ldap) {
                                        'employee' => 2,
                                        default => 1,
                                    };

                                    /* WORKAROUND PROMOTIONSSTUDENTEN */
                                    if ($user_type_login == 1 and !in_array($info[0]['imorgzug'][0], $config['default_org'])) {
                                        if ($info[0]['imedupersonfeaturesofstudy']['count'] > 0) {
                                            $prom = false;
                                            for ($i = 0; $i < $info[0]['imedupersonfeaturesofstudy']['count']; $i++) {
                                                $this_study = explode('$', (string) $info[0]['imedupersonfeaturesofstudy'][$i]);
                                                if ((int)$this_study[0] == 6 and $this_study[4] == '0000-00-00') {
                                                    $prom = true;
                                                }
                                            }
                                            if ($prom) {
                                                $user_type_login = 2;
                                                $user_auth_org = $info[0]['imorgzug'][0];
                                            }
                                        }
                                    }

                                    /* WORKAROUND PROMOTIONSSTUDENTEN */
                                    /*
                                    if($user_type_login==1 AND !empty(array_intersect($config['grad_org'], $info[0]['imorgzug'])) AND !in_array($info[0]['imorgzug'][0],$config['default_org']))
                                    {
                                        $user_type_login=2;
                                        $user_auth_org=$info[0]['imorgzug'][0];
                                    }*/

                                    # set session
                                    session_regenerate_id();
                                    $_SESSION['uniq_session'] = gen_code(80);
                                    $mymatrikel = (isset($info[0]['immatrikelnr'][0]) and $info[0]['immatrikelnr'][0] != 0) ? ", matrikel='" . $db->real_escape_string($info[0]['immatrikelnr'][0]) . "'" : '';

                                    $get_user = $db->query("SELECT * FROM user WHERE username='" . $uid . "'");
                                    if ($get_user->num_rows == 1) {
                                        $user_data = $get_user->fetch_assoc();

                                        # update to actual user-state
                                        $user_data['user_type'] = $user_type_login;

                                        # set session
                                        $_SESSION['last_login'] = $user_data['last_active'];
                                        $db->query("
                                            UPDATE
                                                user
                                            SET
                                                org='" . $user_auth_org . "',
                                                user_type='" . $user_data['user_type'] . "',
                                                last_ip='" . $ip . "',
                                                user_session='" . $_SESSION['uniq_session'] . "',
                                                last_active='" . $time . "',
                                                firstname='" . $db->real_escape_string($info[0]['imvorname'][0]) . "',
                                                lastname='" . $db->real_escape_string($info[0]['sn'][0]) . "',
                                                contact_mail='" . $db->real_escape_string($info[0]['imhauptemail'][0]) . "',
                                                contact_name='" . $db->real_escape_string($info[0]['imanzeigename'][0]) . "'
                                                " . $mymatrikel . "
                                            WHERE
                                                id='" . $user_data['id'] . "'");
                                        if (isset($_SESSION['bugreport'])) {
                                            $last_active_day = new DateTime();
                                            $last_active_day->setTimestamp($_SESSION['last_login']);
                                            $today = new DateTime();
                                            if ($last_active_day->format("Y-m-d") < $today->format("Y-m-d")) {
                                                $_SESSION['bugreport'] = 0;
                                            }
                                        }
                                        $_SESSION['user_id'] = $user_data['id'];
                                    } # user exists
                                    else {
                                        $db->query("
                                            INSERT INTO
                                                user
                                            SET
                                                username='" . $uid . "',
                                                firstname='" . $db->real_escape_string($info[0]['imvorname'][0]) . "',
                                                lastname='" . $db->real_escape_string($info[0]['sn'][0]) . "',
                                                contact_name='" . $db->real_escape_string($info[0]['imanzeigename'][0]) . "',
                                                contact_mail='" . $db->real_escape_string($info[0]['imhauptemail'][0]) . "',
                                                org='" . $user_auth_org . "',
                                                user_type='" . $user_type_login . "',
                                                last_ip='" . $ip . "',
                                                user_session='" . $_SESSION['uniq_session'] . "',
                                                last_active='" . $time . "'
                                                " . $mymatrikel);
                                        $user_data = $db->query("SELECT * FROM user WHERE username='" . $uid . "'")->fetch_assoc();
                                        $_SESSION['user_id'] = $user_data['id'];

                                    } # user never logged in

                                    # BEGIN org management
                                    $org_check_req = $db->query("SELECT * FROM user__org WHERE user_id='" . $user_data['id'] . "' AND active");
                                    $chair = $db->query("SELECT id FROM lehrstuhl WHERE lrz='" . $user_auth_org . "'")->fetch_assoc();

                                    # check for overwritten org
                                    $opt_org_check_req = $db->query("SELECT u.opt_org FROM user__admin u JOIN lehrstuhl l ON u.opt_org=l.id WHERE u.user_id='" . $user_data['id'] . "' AND u.active AND l.active");
                                    if ($opt_org_check_req->num_rows == 1) {
                                        $opt_org_check = $opt_org_check_req->fetch_assoc();
                                        $chair['id'] = $opt_org_check['opt_org'] != 0 ? $opt_org_check['opt_org'] : $chair['id'];
                                    }
                                    if ($org_check_req->num_rows < 1) {
                                        $db->query("INSERT INTO user__org SET user_id='" . $user_data['id'] . "', org='" . $chair['id'] . "', last_used=1, main=1");
                                    } else {
                                        $mainorg = '';
                                        $in_org_list = false;
                                        while ($org_check = $org_check_req->fetch_assoc()) {
                                            if ($org_check['main'] == 1) {
                                                $mainorg = $org_check['org'];
                                            }
                                            if ($org_check['org'] == $chair['id']) {
                                                $in_org_list = true;
                                            }
                                        }
                                        if (!$in_org_list) {
                                            $db->query("UPDATE user__org SET main=0 WHERE user_id='" . $user_data['id'] . "' AND active");
                                            $db->query("INSERT INTO user__org SET user_id='" . $user_data['id'] . "', org='" . $chair['id'] . "', last_used=1, main=1");
                                        }
                                        if ($in_org_list and $mainorg != $chair['id']) {
                                            $db->query("UPDATE user__org SET main=0 WHERE user_id='" . $user_data['id'] . "' AND active");
                                            $db->query("UPDATE user__org SET main=1, last_used=1 WHERE user_id='" . $user_data['id'] . "' AND org='" . $chair['id'] . "'");
                                        }
                                    }
                                    # END org management

                                    $_SESSION['success'] = vars('logged_in');
                                    $_SESSION['login'] = 'logged_in';
                                    if (isset($request['post']['r'])) {
                                        $redir = base64_decode((string) $request['post']['r']);
                                        redirect($url . $redir);
                                    } else {
                                        redirect($url_lang . 'Startseite');
                                    }
                                } # org authenticated!
                            } # user authenticated!
                            else {
                                $request['sess']['error'] = vars('wrong_login');
                                $_SESSION['login'] = '';
                                $_SESSION['login_error']++;
                            } # wrong PWD
                        } else {
                            $request['sess']['error'] = vars('wrong_login');
                            $_SESSION['login'] = '';
                            $_SESSION['login_error']++;
                        }
                    } else {
                        $request['sess']['error'] = vars('wrong_login');
                        $request['post']['login'] = '';
                        $_SESSION['login_error']++;
                    }
                } # LDAP bind successful
                else {
                    $request['sess']['error'] = vars('ldap_failed');
                    $request['post']['login'] = '';
                } # LDAP bind failed
            } # LDAP connect successful
        } # username & pwd not empty
    } # auth_type == ldap


} # POST=login

/* LOGIN FORM */
if ($request['post']['login'] == '') {
    $config['js']	= '<script type="text/javascript"> function setFocus() { document.getElementById("username").focus();}</script>';
    $config['body_onload']	= 'onload="setFocus()"';
    require_once(__DIR__ . '/templates/top.php');
    echo content(12);
    echo '<h3>'.vars('logon').'</h3>';
    ?>
    <form action="<?php echo $url_lang.'Login-Docker'; ?>" method="post" class="form-horizontal">
        <input type="hidden" name="login" value="true" />
        <?php
        if (isset($request['get']['r'])) {
            echo '<input type="hidden" name="r" value="'.$request['get']['r'].'" />';
        }
    $_SESSION['csrf_token'] = gen_code(50);
    echo '<input type="hidden" name="csrf_token" value="'.$_SESSION['csrf_token'].'">';
    ?>
        <div class="form-group">
            <label for="username" class="col-sm-4 control-label"><?php echo vars('mytum_account'); ?>:</label>
            <div class="col-sm-4">
                <input type="text" class="form-control" id="username"  name="username">
            </div>
        </div>

        <div class="form-group">
            <label for="password" class="col-sm-4 control-label"><?php echo vars('password'); ?>:</label>
            <div class="col-sm-4">
                <input type="password" class="form-control" name="password" id="password">
            </div>
        </div>
        <div class="form-group">
            <div class="col-sm-offset-4 col-sm-4">
                <button type="submit" class="btn btn-primary"><?php echo vars('login'); ?></button>
            </div>
        </div>
    </form>

    <?php
    require_once(__DIR__ . '/templates/bottom.php');
}
