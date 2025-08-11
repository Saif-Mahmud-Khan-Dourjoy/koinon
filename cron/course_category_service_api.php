<?php /** @noinspection PhpUnhandledExceptionInspection */

global $db;
require_once("cron-utils.php");

$semester_array = $db->query("SELECT tumonline_short FROM semester");

if ($semester_array === false) {
    cronError("Query failed: " . $db->error);
}

$semesters = [];
while ($row = $semester_array->fetch_assoc()) {
    $semesters[] = $row['tumonline_short'];
}

$url = "co-tm-core/course/api/course-categories";  // API URL for fetching course categories

// Loop through all categories fetched from the API
foreach (tumApiFollowCursor($url) as $categoryData) {
    echo 'Fetching category: ' . json_encode($categoryData) . "\n";

    // Loop through each course category element in the category
    foreach ($categoryData['courseCategoryElements'] as $courseCategoryElement) {
        echo 'Fetching data for courseCategoryElement: ' . json_encode($courseCategoryElement) . "\n";

        // Extract data for category element
        $element_uid = $courseCategoryElement['uid'] ?? null;
        $element_key = $courseCategoryElement['key'] ?? null;
        $element_name_de = $courseCategoryElement['name']['value']['de'] ?? null;
        $element_name_en = $courseCategoryElement['name']['value']['en'] ?? null;

        // Loop through semesters and fetch corresponding courses for this category element
        foreach ($semesters as $semester) {
            echo "Fetching data for semester $semester\n"; // Debug: output semester data

            // Construct API URL for courses based on category element and semester
            $api_url = 'co-tm-core/course/api/courses/categories?course_category_element_keys=' . $element_key . '&semester_key=20' . $semester;

            // Fetch courses for the given category element and semester
            foreach (tumApiFollowCursor($api_url) as $element) {
                echo 'Fetching course: ' . json_encode($element) . "\n"; // Debug: output course data

                $course_uid = isset($element['courseUid']) ? (int)$element['courseUid'] : null;
                if (empty($course_uid)) {
                    cronError("Course UID missing for element: " . json_encode($element));
                }

                // Insert or update course category element data in the database
                $category_element_keys = isset($element['categoryElementKeys']) && is_array($element['categoryElementKeys']) ? $element['categoryElementKeys'][0] : null;

                $stmt = $db->prepare("
                        INSERT INTO source__course_category_element_key (course_uid, category_element_keys)
                        VALUES (?, ?)
                        ON DUPLICATE KEY UPDATE
                            category_element_keys = VALUES(category_element_keys)
                    ");

                if (!$stmt) {
                    cronError("Prepare failed: (" . $db->errno . ") " . $db->error);
                }

                if (!$stmt->bind_param("is", $course_uid, $category_element_keys)) {
                    cronError("Binding parameters failed: (" . $stmt->errno . ") " . $stmt->error);
                }

                if (!$stmt->execute()) {
                    cronError("Execute failed: (" . $stmt->errno . ") " . $stmt->error);
                }

                $stmt->close();
            }
        }

        // Insert or update category element data into the course__category_service table
        $stmt = $db->prepare("
                INSERT INTO source__course_category_service 
                (category_uid, category_internal, category_key, category_name_de, category_name_en, element_uid, element_key, element_name_de, element_name_en)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE 
                    category_internal = VALUES(category_internal),
                    category_key = VALUES(category_key),
                    category_name_de = VALUES(category_name_de),
                    category_name_en = VALUES(category_name_en),
                    element_key = VALUES(element_key),
                    element_name_de = VALUES(element_name_de),
                    element_name_en = VALUES(element_name_en);
        ");

        if (!$stmt) {
            cronError("Prepare failed: (" . $db->errno . ") " . $db->error);
        }

        // Extract category and element data to insert or update
        $category_uid = $categoryData['uid'] ?? null;
        $category_internal = isset($categoryData['internal']) ? (int)$categoryData['internal'] : 0;
        $category_key = $categoryData['key'] ?? null;
        $category_name_de = $categoryData['name']['value']['de'] ?? null;
        $category_name_en = $categoryData['name']['value']['en'] ?? null;

        if (!$stmt->bind_param("sisssssss", $category_uid, $category_internal, $category_key, $category_name_de, $category_name_en, $element_uid, $element_key, $element_name_de, $element_name_en)) {
            cronError("Binding parameters failed: (" . $stmt->errno . ") " . $stmt->error);
        }

        if (!$stmt->execute()) {
            cronError("Execute failed: (" . $stmt->errno . ") " . $stmt->error);
        }

        $stmt->close();
    }
}
