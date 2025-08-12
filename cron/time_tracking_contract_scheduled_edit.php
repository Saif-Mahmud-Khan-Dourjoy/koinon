<?php

require_once (__DIR__."/cron-utils.php");
require_once (__DIR__."/../src/time_tracking/helpers/TimeTrackingHelper.php");
/**
 * @throws Exception
 */
function applyScheduledEdits(): void
{
    global $db;
    $today = date('Y-m-d');

    $stmt = $db->execute_query("SELECT * FROM time_tracking_scheduled_edits 
                           WHERE effective_date <= ? AND applied = 0",[$today]);
    $edits = $stmt->fetch_all(MYSQLI_ASSOC);

    foreach ($edits as $edit) {
        $hiwiId = $edit['contract_id'];
        $configurations = getContractConfigurations($hiwiId);
        $changes = json_decode((string) $edit['fields_to_update'], true);
        $totalLeaveHours = 0;
        for ($i = 0; $i < count($configurations); $i++) {
            $start = new DateTime($configurations[$i]['start_date']);
            $end = new DateTime($configurations[$i]['end_date']);
            $months = calculateFullMonths($start->format('Y-m-d'), $end->format('Y-m-d'));

            $workingHours = $configurations[$i]['working_hours'];
            $annualLeaveHours = (20 * $workingHours) / 5; // 20 days per year
            $entitlement = ($months / 12) * $annualLeaveHours;

            $totalLeaveHours += $entitlement;
        }
        $changes['leave_entitlement_hours'] = $totalLeaveHours;

        $setParts = [];
        $params = [];
        foreach ($changes as $field => $value) {
            $setParts[] = "`$field` = ?";
            $params[] = $value;
        }
        $params[] = $hiwiId;
        $sql = "UPDATE time_tracking_contracts SET " . implode(', ', $setParts) . " WHERE id = ?";
        $stmtUpdate = $db->execute_query($sql,$params);


        if ($stmtUpdate) {
            // Mark as applied
            $db->execute_query("UPDATE time_tracking_scheduled_edits SET applied = 1 WHERE id = ?",[$edit['id']]);
            // 0 means Cronjob
            $db->execute_query("INSERT INTO time_tracking_logs (contract_id, changes, edited_by, edited_on) VALUES (?, ?, ?, NOW())", [$hiwiId, json_encode($changes), 0]);
            echo "Applied scheduled edit for Contract ID $hiwiId" . PHP_EOL;
        } else {
            echo "Failed to apply scheduled edit for Contract ID $hiwiId" . PHP_EOL;
        }
    }
}

try {
    applyScheduledEdits();
} catch (Exception $e) {
    cronError("Error applying scheduled edits: " . $e->getMessage());
}

