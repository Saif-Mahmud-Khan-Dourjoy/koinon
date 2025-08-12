<?php /** @noinspection PhpUnhandledExceptionInspection */
/**
 * SHORT DOCUMENTATION
 * View full documentation here: https://public.api.campusonline.community/public/app/openapi/org
 *
 * Here system fetches data from the API and inserts it into the source__role_namespace, source__role and source__role2person tables.
 *
 * Here is what API we have used
 *  co-auth/auth/api/role-names?role_namespace=
 *  co-auth/auth/api/person-uids?role_name=
 *  co-auth/auth/api/person-roles?person_uid=&role_name=&role_namespace=
 *
 **/
global $db;

require_once("cron-utils.php");

$roleNamespaces = tumApiQuery('co-auth/auth/api/role-namespaces');

if (!is_array($roleNamespaces) || !isset($roleNamespaces['items'])) {
    cronError("Invalid response from role namespaces API");
}

foreach ($roleNamespaces['items'] as $namespace) {

    $name = $namespace['name'];
    $valueEn = $namespace['label']['value']['en'] ?? '';
    $valueDe = $namespace['label']['value']['de'] ?? '';

    // Insert into source__role_namespace
    $stmt = $db->prepare("INSERT INTO source__role_namespace (name, value_en, value_de) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id)");

    if (!$stmt) {
        cronError("Failed to prepare statement for role_namespace: " . $db->error);
    }

    if (!$stmt->bind_param("sss", $name, $valueEn, $valueDe)) {
        cronError("Failed to bind parameters for role_namespace: " . $stmt->error);
    }

    if (!$stmt->execute()) {
        cronError("Failed to execute statement for role_namespace: $name - " . $stmt->error);
    }

    $namespaceId = $db->insert_id;

    // Fetch roles for the namespace
    $roles = tumApiQuery("co-auth/auth/api/role-names?role_namespace=" . urlencode((string) $name));

    if (!is_array($roles) || !isset($roles['items']) || !count($roles['items'])) {
        echo "No roles found for namespace: $name\n";
        continue;
    }

    foreach ($roles['items'] as $role) {
        $roleName = $role['name'];
        $roleValueEn = $role['label']['value']['en'] ?? '';
        $roleValueDe = $role['label']['value']['de'] ?? '';

        // Insert into source__role
        $stmt = $db->prepare("INSERT INTO source__role (role_namespace_id, name, value_en, value_de) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id)");

        if (!$stmt) {
            cronError("Failed to prepare statement for role: " . $db->error);
        }

        if (!$stmt->bind_param("isss", $namespaceId, $roleName, $roleValueEn, $roleValueDe)) {
            cronError("Failed to bind parameters for role: " . $stmt->error);
        }

        if (!$stmt->execute()) {
            cronError("Failed to execute statement for role: $roleName - " . $stmt->error);
        }

        $roleId = $db->insert_id;

        // Fetch person UIDs for the role
        $personUids = tumApiQuery("co-auth/auth/api/person-uids?role_name=" . urlencode((string) $roleName));

        if (!is_array($personUids) || !isset($personUids['items']) || !count($personUids['items'])) {
            echo "No person UIDs found for role: $roleName";
            continue;
        }

        foreach ($personUids['items'] as $personUid) {
            // Insert into source__role2person
            $stmt = $db->prepare("INSERT INTO source__role2person (role_id, person_uid) VALUES (?, ?) ON DUPLICATE KEY UPDATE role_id = role_id");

            if (!$stmt) {
                cronError("Failed to prepare statement for role2person: " . $db->error);
            }

            if (!$stmt->bind_param("is", $roleId, $personUid)) {
                cronError("Failed to bind parameters for role2person: " . $stmt->error);
            }

            if (!$stmt->execute()) {
                cronError("Failed to execute statement for role2person with role_id: $roleId, person_uid: $personUid - " . $stmt->error);
            }
        }
    }
}
