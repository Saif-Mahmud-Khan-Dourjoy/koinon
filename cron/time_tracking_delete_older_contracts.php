<?php
global $db;
if (!defined('koinon_cms')) {
    die('no access!');
}

$currentDate = new DateTime();  // Get the current date
$threeYearsAgo = $currentDate->modify('-3 years')->format('Y-m-d'); // Get the date 3 years ago

// Fetch HiWi IDs where contract_end_date is older than 3 years
$query = "SELECT id FROM time_tracking_contracts WHERE contract_end_date < ?";
$result = $db->execute_query($query,[$threeYearsAgo]);

if ($result->num_rows > 0) {
    $contract_ids = [];

    // Collect HiWi IDs to delete
    while ($row = $result->fetch_assoc()) {
        $contract_ids[] = $row['id'];
    }

    // Convert HiWi IDs to a comma-separated string for use in the SQL query
    $contract_id_str = implode(',', $contract_ids);

    // Delete related data from time_tracking_leave_requests
    $delete_leave_requests_query = "DELETE FROM time_tracking_leave_requests WHERE contract_id IN ($contract_id_str)";
    if ($db->query($delete_leave_requests_query) === TRUE) {
        echo "Leave requests for HiWis older than 3 years deleted successfully.<br>";
    } else {
        echo "Error deleting leave requests: " . $db->error . "<br>";
    }

    // Delete related data from time_tracking_working_hours
    $delete_working_hours_query = "DELETE FROM time_tracking_working_hours WHERE hiwi_id IN ($contract_id_str)";
    if ($db->query($delete_working_hours_query) === TRUE) {
        echo "Working hours for HiWis older than 3 years deleted successfully.<br>";
    } else {
        echo "Error deleting working hours: " . $db->error . "<br>";
    }

    // Delete related data from time_tracking_logs
    $delete_log_query = "DELETE FROM time_tracking_logs WHERE hiwi_id IN ($contract_id_str)";
    if ($db->query($delete_log_query) === TRUE) {
        echo "Logs for HiWis older than 3 years deleted successfully.<br>";
    } else {
        echo "Error deleting Logs: " . $db->error . "<br>";
    }

    // Delete HiWi data from hiwis table
    $delete_contract_query = "DELETE FROM time_tracking_contracts WHERE id IN ($contract_id_str)";
    if ($db->query($delete_contract_query) === TRUE) {
        echo "Contracts older than 3 years deleted successfully.<br>";
    } else {
        echo "Error deleting Older Contracts: " . $db->error . "<br>";
    }
} else {
    echo "No Contracts older than 3 years found.";
}

