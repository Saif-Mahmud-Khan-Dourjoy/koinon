<?php

global $db, $url_lang, $url, $ip, $time, $url_Oauth, $request;
const koinon_cms = true;
const logging_in = true;
$access = 0;
$rights = 0;

require_once('includes/global.php');

$filename = 'login';
$dir = 'index';
$config['box_right'] = content(2);
$user_lang	=	$request['db']['language'];
$url_auth = $url_Oauth.$user_lang.'/';
$_CONF['scopes'] = ['openid', 'uid'];
$_CONF['response_types'] = ['code'];
$_CONF['url'] = $url_auth.'Login';
$_CONF['url_auth'] = 'https://login.tum.de/idp/profile/oidc/authorize';
$_CONF['url_token'] = 'https://login.tum.de/idp/profile/oidc/token';
$_CONF['url_userinfo'] = 'https://login.tum.de/idp/profile/oidc/userinfo';
$_CONF['url_introspect'] = 'https://login.tum.de/idp/profile/oauth2/introspection';


// Function to redirect
$request['post']['login'] ??= '';
$_SESSION['login_error'] ??= 0;
$wrong_login = $request['sess']['login_error'] ?? 0;
$username = '';

// Redirect logged-in users
if (isset($request['sess']['user_id'])) {
    if (isset($request['get']['r'])) {
        $redir = base64_decode((string) $request['get']['r']);
        redirect($url . $redir);
    } else {
        redirect($url_lang . 'Startseite');
    }
}

// store redirect URL in session to keep it even after shibboleth redirect
if (isset($request['get']['r'])) {
    $_SESSION['redirect_url'] = $request['get']['r'];
}
if (isset($request['sess']['redirect_url'])) {
    $my_redirect_url = $request['sess']['redirect_url'];
}

// Disable deprecated rights
$db->query("UPDATE user__admin a JOIN user__org o ON a.user_id=o.user_id SET a.active=0, o.active=0 WHERE a.right_until<CURDATE()");

// Handle OAuth2 callback
if (isset($request['get']['code']) && isset($request['get']['state'])) {

    // Validate the state to prevent CSRF attacks
    if ($request['get']['state'] !== $_SESSION['csrf_token']) {
        // Return 405 HTTP status code
        header($_SERVER['SERVER_PROTOCOL'] . ' 405 Method Not Allowed');
        exit;
    }

    // Exchange the authorization code for an access token
    $_SESSION['oa2_auth']['code'] = $request['get']['code'];
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $_CONF['url_token']);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, "grant_type=authorization_code&code=" . urlencode((string) $_SESSION['oa2_auth']['code']) . "&scope=" . urlencode('openid uid') . "&redirect_uri=" . urlencode((string) $_CONF['url']));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/x-www-form-urlencoded']);
    curl_setopt($ch, CURLOPT_USERPWD, LDAP_CLIENT_ID . ":" . LDAP_CLIENT_SECRET);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $res = curl_exec($ch);
    curl_close($ch);
    $dat = json_decode($res, true);
    if (isset($dat['access_token'])) {
        $_SESSION['oa2_auth'] = $dat;

        // Fetch user data
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $_CONF['url_userinfo']);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: Bearer ' . $_SESSION['oa2_auth']['access_token']]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $res = curl_exec($ch);
        curl_close($ch);
        $dat = json_decode($res, true);
        $_SESSION['userinfo'] = $dat;
        $username = $dat['preferred_username'];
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

                    $authed_org = false;
                    $user_auth_org = '';
                    $user_orgs_raw = $info[0]['imorgzug'] ?? null;

                    // If it's already an array, use it; if it's a single value, wrap it in an array; if null, use an empty array
                    $user_orgs = is_array($user_orgs_raw)
                        ? $user_orgs_raw
                        : ($user_orgs_raw != null ? [$user_orgs_raw] : []);

                    $user_org = $user_orgs[0] ?? null;

                    if (!empty($user_orgs)) {
                        // Escape organization IDs and prepare a comma-separated list
                        $org_ids = array_map(fn ($org) => "'" . $db->real_escape_string($org) . "'", $user_orgs);
                        $org_ids_list = implode(',', $org_ids);

                        // Query to fetch active organizations
                        //Select active or "hidden fake chairs" that have one dedicated hidden(inactive) department Study Programs with title_short 'SP'
                        $query = "SELECT lrz FROM lehrstuhl l JOIN department d ON l.department = d.id WHERE lrz IN ($org_ids_list) AND (l.active OR d.title_short = 'SP')";
                        $result = $db->query($query);


                        if ($result && $result->num_rows > 0) {
                            // Fetch all active organizations
                            $active_orgs = array_column($result->fetch_all(MYSQLI_ASSOC), 'lrz');

                            // Find the first matching active organization
                            foreach ($user_orgs as $user_org) {
                                if (in_array($user_org, $active_orgs)) {
                                    $authed_org = true;
                                    $user_auth_org = $user_org;
                                    break;
                                }
                            }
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
                            $result = $db->execute_query("SELECT c.email, school.name 
                                FROM config__school_staff_role_contact AS c
                                JOIN staff_role AS s ON c.staff_role_id = s.id  
                                JOIN school_mgmt AS school ON school.id = c.school_id
                                WHERE s.name = 'support'");

                            $support_emails = "";
                            while ($row = $result->fetch_assoc()) {
                                $entry = $row['name'] . ": " . $row['email'];

                                if (!empty($support_emails)) {
                                    $support_emails .= ", ";
                                }

                                $support_emails .= $entry;
                            }

                            $request['sess']['error'] = vars('org_not_authed') . ': '.$support_emails.'<strong>' . $user_org . '</strong>';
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


                        session_regenerate_id();
                        # set session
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
                            # reset bugreport counter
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
                        // Redirect to the desired page after successful login
                        if (isset($my_redirect_url)) {
                            $redir = base64_decode((string) $my_redirect_url);
                            redirect($url . $redir);
                        } else {
                            redirect($url_lang . 'Startseite');
                        }
                        exit;
                    } # org authenticated!
                } else {
                    $request['sess']['error'] = vars('wrong_login');
                    $_SESSION['login_error']++;
                }
            } # LDAP bind successful
            else {
                $request['sess']['error'] = vars('ldap_failed');
            } # LDAP bind failed
        }
    } else {
        // Handle token exchange error
        $_SESSION['server_token_response'] = $res;
        $request['sess']['error'] = 'Token exchange failed.<br>' . vars('token_exchange_err_msg') . 'Response: ' . htmlspecialchars($res) . '<br>';
    }
}

// Handle form submission for login
if ($request['post']['login'] == 'true') {
    if (!isset($_SESSION['csrf_token'])) {
        header($_SERVER['SERVER_PROTOCOL'] . ' 405 Method Not Allowed');
        header('Content-Type: text/html; charset=utf-8');
        $msg = "⚠️ <strong>Session Error Detected / Sitzungsfehler erkannt</strong><br><br>" .
               "It looks like you're logged in from multiple windows, tabs, or devices, and your session couldn't be verified correctly.<br>" .
               "To fix this:<br><br>" .
               "  - Close other browser tabs or devices where you're logged in.<br>" .
               "  - Then refresh this page or log in again.<br><br>" .
               "If the problem continues, please clear your browser's cookies and cache, or contact support for help.<br>" .
               "Thank you for your understanding!<br><br>" .
               "Es scheint, dass Sie auf mehreren Fenstern, Tabs oder Geräten gleichzeitig angemeldet sind, wodurch Ihre Sitzung nicht korrekt überprüft werden konnte.<br>" .
               "So können Sie das Problem beheben:<br><br>" .
               "  - Schließen Sie andere Browser-Tabs oder Geräte, auf denen Sie angemeldet sind.<br>" .
               "  - Aktualisieren Sie dann diese Seite oder melden Sie sich erneut an.<br><br>" .
               "Wenn das Problem weiterhin besteht, löschen Sie bitte die Cookies und den Cache Ihres Browsers oder wenden Sie sich an den Support.<br>" .
               "Vielen Dank für Ihr Verständnis!<br>";

        echo $msg;
        exit;
    }

    if (!isset($request['post']['csrf_token']) || $request['post']['csrf_token'] !== $_SESSION['csrf_token']) {
        // Return 405 HTTP status code
        header($_SERVER['SERVER_PROTOCOL'] . ' 405 Method Not Allowed');
        exit;
    }
    $auth_url = $_CONF['url_auth'] . '?client_id=' . LDAP_CLIENT_ID . '&scope=' . urlencode('openid,uid') . '&response_type=' . urlencode('code') . '&state=' . urlencode((string) $_SESSION['csrf_token']) . '&nonce=' . urlencode((string) $_SESSION['csrf_token']) . "&redirect_uri=" . urlencode((string) $_CONF['url']);
    redirect($auth_url);
}

// Display login form
if ($request['post']['login'] == '') {
    // Generate CSRF token if not already set
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = gen_code(50);
    }

    require_once(__DIR__ . '/templates/top.php');
    echo content(12);
    echo '<h3>' . vars('logon') . '</h3>';
    ?>
    <form action="<?php echo $url_lang . 'Login'; ?>" method="post" class="form-horizontal">
        <input type="hidden" name="login" value="true">
        <?php
        echo '<input type="hidden" name="csrf_token" value="' . $_SESSION['csrf_token'] . '">';
    ?>
        <div class="row mb-3 justify-content-center">
            <div class="col-sm-offset-4 col-sm-4">
                <button type="submit" class="btn btn-primary"><span class="glyphicon glyphicon-chevron-right" aria-hidden="true"></span> <?php echo vars('go_to_login'); ?></button>
            </div>
        </div>
    </form>
    <?php
    require_once(__DIR__ . '/templates/bottom.php');
}
