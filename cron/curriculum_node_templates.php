<?php

global $db;
require_once("cron-utils.php");

// Configure pagination settings
$baseUrl = "co-cm-core/modules/api/module-node-templates";
$limit = 1000;
$offset = 0;
$totalProcessed = 0;
$maxAttempts = 3;

do {
    $url = "$baseUrl?limit=$limit&offset=$offset";
    echo "Fetching: $url\n";

    $attempt = 0;
    do {
        try {
            $data = tumApiQuery($url);
            $attempt = $maxAttempts;
        } catch (Exception $e) {
            $attempt++;
            if ($attempt >= $maxAttempts) {
                cronError("API request failed after $maxAttempts attempts: " . $e->getMessage());
            }
            sleep(2);
        }
    } while ($attempt < $maxAttempts);

    if (!isset($data['items'])) {
        cronError("Invalid API response - missing 'items' key");
    }

    foreach ($data['items'] as $item) {
        echo 'Processing template: ' . json_encode($item) . "\n";

        // Extract main data
        $template_uid = $item['uid'];
        $template_code = $item['code'] ?? null;
        $template_name = $item['name'] ?? null;
        $template_organisationUid = $item['organisationUid'] ?? null;
        $template_status = $item['status'] ?? null;

        // Extract nested node data
        $node = $item['node'] ?? [];
        $nodeUid = $node['uid'] ?? null;
        $nodeNameDe = $node['name']['value']['de'] ?? null;
        $nodeNameEn = $node['name']['value']['en'] ?? null;
        $nodeCommentDe = $node['comment']['value']['de'] ?? null;
        $nodeCommentEn = $node['comment']['value']['en'] ?? null;
        $nodeCredits = $node['credits'] ?? null;
        $nodeDuration = $node['duration'] ?? null;
        $nodeTypeUid = $node['type']['uid'] ?? null;
        $nodeTypeKey = $node['type']['key'] ?? null;
        $nodeTypeDe = $node['type']['name']['value']['de'] ?? null;
        $nodeTypeEn = $node['type']['name']['value']['en'] ?? null;
        $nodeWeightingFactor = $node['weightingFactor'] ?? null;
        $validFrom = !empty($node['validFrom']) ? date('Y-m-d', strtotime((string) $node['validFrom'])) : null;
        $validUntil = !empty($node['validTo']) ? date('Y-m-d', strtotime((string) $node['validTo'])) : null;

        $stmt = $db->prepare("
            INSERT INTO source__curriculum_node_templates
                (template_uid, template_code, `template_name`, template_organisation_uid, template_status, node_uid,
                 node_name_de, node_name_en, node_comment_de, node_comment_en,
                 node_credits, node_duration, node_type_uid, node_type_key,
                 node_type_de, node_type_en, node_weighting_factor,
                 valid_from, valid_until)
            VALUES
                (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                template_code = VALUES(template_code),
                `template_name` = VALUES(`template_name`),
                template_organisation_uid = VALUES(template_organisation_uid),
                template_status = VALUES(template_status),
                node_uid = VALUES(node_uid),
                node_name_de = VALUES(node_name_de),
                node_name_en = VALUES(node_name_en),
                node_comment_de = VALUES(node_comment_de),
                node_comment_en = VALUES(node_comment_en),
                node_credits = VALUES(node_credits),
                node_duration = VALUES(node_duration),
                node_type_uid = VALUES(node_type_uid),
                node_type_key = VALUES(node_type_key),
                node_type_de = VALUES(node_type_de),
                node_type_en = VALUES(node_type_en),
                node_weighting_factor = VALUES(node_weighting_factor),
                valid_from = VALUES(valid_from),
                valid_until = VALUES(valid_until)
        ");

        if (!$stmt) {
            cronError("Prepare failed: (" . $db->errno . ") " . $db->error);
        }

        $stmt->bind_param("ssssssssssiissssiss",
            $template_uid, $template_code, $template_name, $template_organisationUid, $template_status, $nodeUid, $nodeNameDe,
            $nodeNameEn, $nodeCommentDe, $nodeCommentEn, $nodeCredits, $nodeDuration, $nodeTypeUid,
            $nodeTypeKey, $nodeTypeDe, $nodeTypeEn, $nodeWeightingFactor, $validFrom, $validUntil
        );

        if (!$stmt->execute()) {
            cronError("Execute failed: (" . $stmt->errno . ") " . $stmt->error);
        }

        $stmt->close();
        $totalProcessed++;
    }

    $offset += $limit;

    if (isset($data['total'])) {
        echo "Progress: $totalProcessed/{$data['total']} records\n";
    }

} while (!empty($data['items']));

echo "Completed. Total records processed: $totalProcessed\n";