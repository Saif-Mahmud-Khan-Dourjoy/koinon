<?php

global $db;
require_once("cron-utils.php");

$baseUrl = "co-cm-core/modules/api/module-node-descriptions";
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
        echo 'Processing curriculum item: ' . json_encode($item) . "\n";

        try {
            // Process main item
            $uid = $item['uid'] ?? null;
            $nodeUid = $item['nodeUid'] ?? null;
            $semesterKeyValidFrom = $item['semesterKeyValidFrom'] ?? null;
            $status = $item['status'] ?? null;

            $stmt = $db->prepare("
                INSERT INTO source__curriculum_node_descriptions
                    (uid, node_uid, semester_key_valid_from, status)
                VALUES
                    (?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    node_uid = VALUES(node_uid),
                    semester_key_valid_from = VALUES(semester_key_valid_from),
                    status = VALUES(status)
            ");

            if (!$stmt) {
                cronError("Prepare failed for main item: (" . $db->errno . ") " . $db->error);
            }

            $stmt->bind_param("ssss",
                $uid, $nodeUid, $semesterKeyValidFrom, $status
            );

            if (!$stmt->execute()) {
                cronError("Execute failed for main item: (" . $stmt->errno . ") " . $stmt->error);
            }
            $stmt->close();

            if (isset($item['fields']) && is_array($item['fields'])) {
                foreach ($item['fields'] as $field) {
                    $item_uid = $uid;
                    $grouping = $field['grouping'] ?? null;
                    $i18nValueDe = $field['i18nValue']['value']['de'] ?? null;
                    $i18nValueEn = $field['i18nValue']['value']['en'] ?? null;
                    $key = $field['key'] ?? null;
                    $labelDe = $field['label']['value']['de'] ?? null;
                    $labelEn = $field['label']['value']['en'] ?? null;
                    $order = $field['order'] ?? null;
                    $type = $field['type'] ?? null;
                    $value = $field['value'] ?? null;

                    $stmt = $db->prepare("
                        INSERT INTO source__curriculum_node_field
                            (item_uid, `grouping`, i18n_value_de, i18n_value_en,
                             `key`, label_de, label_en, `order`, `type`, `value`)
                        VALUES
                            (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                        ON DUPLICATE KEY UPDATE
                            `grouping` = VALUES(`grouping`),
                            i18n_value_de = VALUES(i18n_value_de),
                            i18n_value_en = VALUES(i18n_value_en),
                            `key` = VALUES(`key`),
                            label_de = VALUES(label_de),
                            label_en = VALUES(label_en),
                            `order` = VALUES(`order`),
                            `type` = VALUES(`type`),
                            `value` = VALUES(`value`)
                    ");

                    if (!$stmt) {
                        cronError("Prepare failed for field: (" . $db->errno . ") " . $db->error);
                    }

                    $stmt->bind_param("sssssssiss",
                        $item_uid, $grouping, $i18nValueDe, $i18nValueEn,
                        $key, $labelDe, $labelEn, $order, $type, $value
                    );

                    if (!$stmt->execute()) {
                        cronError("Execute failed for field: (" . $stmt->errno . ") " . $stmt->error);
                    }
                    $stmt->close();
                }
            }

            $totalProcessed++;

        } catch (Exception $e) {
            cronError("Error processing item $uid: " . $e->getMessage());
        }
    }

    $offset += $limit;

    if (isset($data['total'])) {
        echo "Progress: $totalProcessed/{$data['total']} records\n";
    }

} while (!empty($data['items']));

echo "Completed. Total node descriptions processed: $totalProcessed\n";

