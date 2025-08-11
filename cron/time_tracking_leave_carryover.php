<?php
global $db;

$from_year = date('Y', strtotime('-1 year'));
$to_year = date('Y');

// Step 1: Get username for past year that are not in the carryover table
$query = "SELECT username, year, available_days, carryover_days
          FROM time_tracking_contract_leave_balances
          WHERE year = ?
          AND username NOT IN (SELECT username FROM time_tracking_leave_carryover)";
$past_year_leave_balance_result = $db->execute_query($query,[$from_year]);

while ($contract = $past_year_leave_balance_result->fetch_assoc()) {
    $contract_username = $contract['username'];
    $leaveEntitlement = (int)$contract['available_days'];
    $carryoverLeave = (int)$contract['carryover_hours'];
    $leaveTaken = (int)$contract['leave_taken_hours'];

    $pendingLeaveHours = $leaveEntitlement + $carryoverLeave - $leaveTaken;
    $contractEndDate = $contract['contract_end_date'];
    $expiryDate = "{$to_year}-12-31";

    // Step 2: Insert Contract details into the carryover table
    $insertQuery = "INSERT INTO time_tracking_leave_carryover (username, from_year, leave_expiry_date, carryover_days, is_transferred, created_at, updated_at)
                    VALUES (?, ?, ?, ?, 0, NOW(), NOW())";
    $stmt = $db->prepare($insertQuery);
    $stmt->execute([$contract_username, $from_year, $expiryDate, max($leaveEntitlement, 0)]);
}

// Step 3: If pending leave hours are more than 0, transfer to new contract
$query = 'SELECT id, username, carryover_days, leave_expiry_date FROM time_tracking_leave_carryover WHERE is_transferred = 0';
$carryoverLeaveHours = $db->query($query);
if ($data = $carryoverLeaveHours->fetch_assoc()) {
    $contract_id = $data['id'];
    $contract_username = $data['username'];
    $pendingLeaveHours = $data['carryover_days'];
    $leaveExpiryDate = $data['leave_expiry_date'];
    if($pendingLeaveHours > 0) {

        // Get the new contract details (if available)
        $newContractQuery = "SELECT id FROM time_tracking_contract_leave_balances WHERE username = ? AND year = ? LIMIT 1";
        $stmt = $db->prepare($newContractQuery);
        $stmt->execute([$contract_username, $to_year]);
        $newContract = $stmt->get_result()->fetch_assoc();

        if ($newContract) {
            $new_contract_id = $newContract['id'];

            // Update the new contract with the pending leave hours
            $updateQuery = "UPDATE time_tracking_contract_leave_balances SET carryover_days = ? WHERE id = ?";
            $stmt = $db->prepare($updateQuery);
            $stmt->execute([$pendingLeaveHours, $new_contract_id]);

            if($stmt->affected_rows > 0) {
                // update is_transferred to 1 and set the new contract_id if successful
                $updateQuery = "UPDATE time_tracking_leave_carryover SET is_transferred = 1, transferred_leave_balance_id = ?, to_year = ? WHERE id = ?";
                $stmt = $db->prepare($updateQuery);
                $stmt->execute([$new_contract_id, $to_year, $contract_id]);
                if($stmt->affected_rows > 0) {
                    echo "Leave hours transferred successfully for $contract_username.";
                }
            }
        }
    } else {
        // update is_transferred to 1 if no pending leave hours
        $updateQuery = "UPDATE time_tracking_leave_carryover SET is_transferred = 1, transferred_leave_balance_id = 0 WHERE contract_id = ?";
        $stmt = $db->prepare($updateQuery);
        $stmt->execute([$contract_id]);
    }
}

echo "Leave carryover process completed.";
