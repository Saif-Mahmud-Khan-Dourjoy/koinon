<?php
global $time, $db;
if(!defined('koinon_cms')) {die('no access!');}

echo "\n" . date('Y-m-d H:i', $time) . ": Examiners ";

$dn = "OU=Groups,OU=TU,OU=IAM,DC=ads,DC=mwn,DC=de";
$attributes = ['member'];

$ds = ldap_connect(LDAPMWNDS) or die("Keine Verbindung zum LDAP server möglich.");
ldap_set_option($ds, LDAP_OPT_PROTOCOL_VERSION, 3);
if ($ds)
{
    // binding to ldap server
    $ldapbind = ldap_bind($ds, LDAPMWNRDN, LDAPMWNPASS);
    // verify binding
    if ($ldapbind)
    {
        $db->query("TRUNCATE TABLE lehre__pruefberechtigte");
        $study_req = $db->query("SELECT id, pruefberechtigte FROM studiengang WHERE active AND pruefberechtigte IS NOT NULL AND pruefberechtigte <> ''");
        while($studyprogram = $study_req->fetch_assoc()) {
            if(!empty($studyprogram['pruefberechtigte'])) {
                $filter = sprintf("(CN=%s)", $studyprogram['pruefberechtigte']);
                $sid = $studyprogram['id'];

                $search = ldap_search($ds, $dn, $filter, $attributes);
                $results = ldap_get_entries($ds, $search);
                if (count($results) > 0 AND isset($results[0]['member'])) {
                    $statement = $db->prepare("INSERT INTO lehre__pruefberechtigte SET user_id=?,studiengang_id=?");
                    $statement->bind_param('ii', $uid, $sid);
                    $uid = 0;
                    if(is_array($results[0]['member'])) {
                        foreach ($results[0]['member'] as $key => $member) {
                            if ($key != 'count') {
                                $member = explode(',', (string) $member);
                                $tumid = substr($member[0], 3);
                                $uid = validate_ldap_user($tumid . '@mytum.de');
                                if ($uid) {
                                    $statement->execute();
                                }
                            }
                        }
                    }
                    $statement->close();
                    echo ' ' . $results[0]['member']['count'] . ' added for study program ID '.$sid;
                }
            }
        }
    }
    ldap_close($ds);
}