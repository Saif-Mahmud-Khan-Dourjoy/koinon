<?php

global $db;
require_once("cron-utils.php");

function insertData($element, $isParent = true) {

    global $db;
    $element_uid = $element['uid'] ?? null;
    $element_bringForwardOption = intval($element['bringForwardOption'] ?? 0);
    $element_code = $element['code'] ?? null;
    $element_comment_de = $element['comment']['value']['de'] ?? null;
    $element_comment_en = $element['comment']['value']['en'] ?? null;
    $element_curriculumVersionUid = $element['curriculumVersionUid'] ?? null;
    $element_order = $element['order'] ?? null;
    $element_partOfCurriculum = isset($element['partOfCurriculum']) && $element['partOfCurriculum'] !== ''
        ? intval($element['partOfCurriculum'])
        : 0;
    $element_title_en = $element['title']['value']['en'] ?? null;
    $element_type = $element['type'] ?? null;
    $element_created_at = $element['creation']['modifiedAt'] ?? null;
    $element_updated_at = $element['lastUpdate']['modifiedAt'] ?? null;
    $parent_uid = ($isParent && isset($element['parentUid'])) ? $element['parentUid'] : null;

    $stmt = $db->prepare("
        INSERT INTO source__curriculum_structure_children
            (element_uid, bring_forward_option, parent_uid, code, comment_de, comment_en, curriculum_version_uid, `order`, part_of_curriculum, title_de, title_en, `type`, created_at, updated_at)
        VALUES
            (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            bring_forward_option = VALUES(bring_forward_option),
            parent_uid = VALUES(parent_uid),
            code = VALUES(code),
            comment_de = VALUES(comment_de),
            comment_en = VALUES(comment_en),
            curriculum_version_uid = VALUES(curriculum_version_uid),
            `order` = VALUES(`order`),
            part_of_curriculum = VALUES(part_of_curriculum),
            title_de = VALUES(title_de),
            title_en = VALUES(title_en),
            `type` = VALUES(`type`),
            updated_at = VALUES(updated_at)
             ");

    if (!$stmt) {
        cronError("Prepare failed: (" . $db->errno . ") " . $db->error);
    }

    if (!$stmt->bind_param(
        "sisssssiisssss",
        $element_uid, $element_bringForwardOption, $parent_uid, $element_code, $element_comment_de, $element_comment_en,
        $element_curriculumVersionUid, $element_order, $element_partOfCurriculum, $element_title_de, $element_title_en,
        $element_type, $element_created_at, $element_updated_at
    )) {
        cronError("Binding parameters failed: (" . $stmt->errno . ") " . $stmt->error);
    }

    if (!$stmt->execute()) {
        cronError("Execute failed: (" . $stmt->errno . ") " . $stmt->error);
    }
    $stmt->close();
}

function fechChildrenCurrculum($curriculumVersionUid, $elementUid) {

    $url = "co-cm-core/curriculum/api/curriculum-structure/{$curriculumVersionUid}/elements/{$elementUid}";

    $response = tumApiQuery($url);
    if ($response === false || isset($response['status']) && $response['status'] == 404) {
        cronError("Skipping UID {$elementUid} - Not found (404).");
    }
    $element = $response['element'] ?? null;

    if(isset($response['children']) && is_array($response['children'])) {
        foreach ($response['children'] as $child) {
            if (!isset($child['curriculumVersionUid']) || !isset($child['uid'])) {
                cronError("Skipping child due to missing curriculumUid or uid: " . json_encode($child));
            }
            echo 'Fetching children: ' . json_encode($child) . "\n";

            $curriculumVersionUid = $child['curriculumVersionUid'] ?? null;
            $elementUid = $child['uid'] ?? null;
            fechChildrenCurrculum($curriculumVersionUid, $elementUid);
        }
    }
    insertData($element);
}


$url = "co-cm-core/curriculum/api/curriculum-versions?limit=1000";

$db->query("TRUNCATE TABLE source__curriculum_organisation_uids;");

foreach (tumApiFollowCursor($url) as $item) {
    echo 'Fetching curriculum version service: ' . json_encode($item) . "\n";

    $curriculumVersionUid = $item['uid'] ?? null;
    $code = $item['code'] ?? null;
    $curriculumUid = $item['curriculumUid'] ?? null;
    $name = $item['name'] ?? null;
    $validFrom = !empty($item['validFrom']) ? date('Y-m-d', strtotime((string) $item['validFrom'])) : null;
    $validUntil = !empty($item['validUntil']) ? date('Y-m-d', strtotime((string) $item['validUntil'])) : null;
    $continuedUntil = !empty($item['continuedUntil']) ? date('Y-m-d', strtotime((string) $item['continuedUntil'])) : null;
    $createdAt = !empty($item['createdAt']) ? date('Y-m-d H:i:s', strtotime((string) $item['createdAt'])) : date('Y-m-d H:i:s');
    $updatedAt = !empty($item['updatedAt']) ? date('Y-m-d H:i:s', strtotime((string) $item['updatedAt'])) : date('Y-m-d H:i:s');

    $stmt = $db->prepare("
        INSERT INTO source__curriculum_version_service
            (curriculum_version_uid, code, curriculum_uid, name, valid_from, valid_until, continued_until, created_at, updated_at)
        VALUES
            (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            code = VALUES(code),
            curriculum_uid = VALUES(curriculum_uid),
            `name` = VALUES(`name`),
            valid_from = VALUES(valid_from),
            valid_until = VALUES(valid_until),
            continued_until = VALUES(continued_until),
            updated_at = VALUES(updated_at)
    ");

    if (!$stmt) {
        cronError("Prepare failed: source__curriculum_version_service(" . $db->errno . ") " . $db->error);
    }

    if (!$stmt->bind_param(
        "sssssssss",
        $curriculumVersionUid, $code, $curriculumUid, $name, $validFrom, $validUntil, $continuedUntil, $createdAt, $updatedAt
    )) {
        cronError("Binding parameters failed: source__curriculum_version_service(" . $stmt->errno . ") " . $stmt->error);
    }

    if (!$stmt->execute()) {
        cronError("Execute failed: source__curriculum_version_service(" . $stmt->errno . ") " . $stmt->error);
    }

    $stmt->close();

    if (!empty($item['organisationUids']) && is_array($item['organisationUids'])) {
        foreach ($item['organisationUids'] as $organisationUid) {
            $stmt = $db->prepare("
                INSERT INTO source__curriculum_organisation_uids
                    (curriculum_version_uid, organisation_uid)
                VALUES
                    (?, ?)
                ON DUPLICATE KEY UPDATE
                    curriculum_version_uid = VALUES(curriculum_version_uid),
                    organisation_uid = VALUES(organisation_uid)
            ");

            if (!$stmt) {
                cronError("Prepare failed: source__curriculum_organisation_uids(" . $db->errno . ") " . $db->error);
            }

            if (!$stmt->bind_param("ss", $curriculumVersionUid, $organisationUid)) {
                cronError("Binding parameters failed: source__curriculum_organisation_uids(" . $stmt->errno . ") " . $stmt->error);
            }

            if (!$stmt->execute()) {
                cronError("Execute failed: source__curriculum_organisation_uids(" . $stmt->errno . ") " . $stmt->error);
            }

            $stmt->close();
        }
    }



    $url1 = "co-cm-core/curriculum/api/curriculum-elements/modules?curriculum_version_uid=$curriculumVersionUid";
    foreach (tumApiFollowCursor($url1) as $module) {
        echo 'Fetching module: ' . json_encode($module) . "\n";

        $module_uid = $module['uid'] ?? null;
        $module_bringForwardOption = intval($module['bringForwardOption'] ?? 0);
        $module_code = $module['code'] ?? null;
        $module_curriculumVersionUid = $module['curriculumVersionUid'] ?? null;
        $module_organisationUid = $module['organisationUid'] ?? null;
        $module_parentUid = $module['parentUid'] ?? null;
        $module_partOfCurriculum = (isset($module['partOfCurriculum']) && $module['partOfCurriculum'] !== '')
            ? (int)$module['partOfCurriculum']
            : 0;
        $module_validUntil = $module['validUntil'] ?? null;
        $module_type = $module['type'] ?? null;
        $module_credits = $module['credits'] ?? null;
        $module_moduleDetailsUILink = $module['moduleDetailsUILink'] ?? null;
        $module_requirement = intval($module['requirement'] ?? 0);
        $module_templateUid = $module['templateUid'] ?? null;
        $module_weight = $module['weight'] ?? 1;
        $module_title_de = $module['title']['value']['de'] ?? null;
        $module_title_en = $module['title']['value']['en'] ?? null;
        $module_comment_de = $module['comment']['value']['de'] ?? null;
        $module_comment_en = $module['comment']['value']['en'] ?? null;
        $module_created_at = $module['creation']['modifiedAt'] ?? null;
        $module_updated_at = $module['lastUpdate']['modifiedAt'] ?? null;

        $stmt = $db->prepare("
            INSERT INTO source__curriculum_modules_elements
                (module_uid, bring_forward_option, code, curriculum_version_uid, organisation_uid, parent_uid, part_of_curriculum, valid_from, valid_until, `type`, credits, module_details_link, requirement, template_uid, weight, title_de, title_en, comment_de, comment_en, created_at, updated_at)
            VALUES
                (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                bring_forward_option = VALUES(bring_forward_option),
                code = VALUES(code),
                curriculum_version_uid = VALUES(curriculum_version_uid),
                organisation_uid = VALUES(organisation_uid),
                parent_uid = VALUES(parent_uid),
                part_of_curriculum = VALUES(part_of_curriculum),
                valid_from = VALUES(valid_from),
                valid_until = VALUES(valid_until),
                `type` = VALUES(`type`),
                credits = VALUES(credits),
                module_details_link = VALUES(module_details_link),
                requirement = VALUES(requirement),
                template_uid = VALUES(template_uid),
                weight = VALUES(weight),
                title_de = VALUES(title_de),
                title_en = VALUES(title_en),
                comment_de = VALUES(comment_de),
                comment_en = VALUES(comment_en),
                updated_at = VALUES(updated_at)
        ");

        if (!$stmt) {
            cronError("Prepare failed: source__curriculum_modules_elements(" . $db->errno . ") " . $db->error);
        }

        if (!$stmt->bind_param(
            "sissssisssisssissssss",
            $module_uid, $module_bringForwardOption, $module_code, $module_curriculumVersionUid, $module_organisationUid, $module_parentUid, $module_partOfCurriculum, $module_validFrom, $module_validUntil, $module_type, $module_credits, $module_moduleDetailsUILink, $module_requirement, $module_templateUid, $module_weight, $module_title_de, $module_title_en, $module_comment_de, $module_comment_en, $module_created_at, $module_updated_at
        )) {
            cronError("Binding parameters failed: source__curriculum_modules_elements(" . $stmt->errno . ") " . $stmt->error);
        }

        if (!$stmt->execute()) {
            cronError("Execute failed: source__curriculum_modules_elements (" . $stmt->errno . ") " . $stmt->error);
        }

        $stmt->close();

        if (isset($module['examElements']) && is_array($module['examElements'])) {
            foreach ($module['examElements'] as $exam) {
                $exam_uid = $exam['uid'] ?? null;
                $exam_bringForwardOption = intval($exam['bringForwardOption'] ?? 0);
                $exam_code = $exam['code'] ?? null;
                $exam_curriculumVersionUid = $exam['curriculumVersionUid'] ?? null;
                $exam_order = $exam['order'] ?? null;
                $exam_organisationUid = $exam['organisationUid'] ?? null;
                $exam_parentUid = $exam['parentUid'] ?? null;
                $exam_partOfCurriculum = isset($exam['partOfCurriculum']) && $exam['partOfCurriculum'] !== ''
                    ? intval($exam['partOfCurriculum'])
                    : 0;
                $exam_validFrom = $exam['validFrom'] ?? null;
                $exam_validUntil = $exam['validUntil'] ?? null;
                $exam_courseIdentityCodeUids = isset($exam['courseIdentityCodeUids']) ? implode(',', $exam['courseIdentityCodeUids']) : null;
                $exam_credits = $exam['credits'] ?? null;
                $exam_priority = $exam['priority'] ?? null;
                $exam_requirement = intval($exam['requirement'] ?? 0);
                $exam_weight = $exam['weight'] ?? 1;
                $exam_title_de = $exam['title']['value']['de'] ?? null;
                $exam_title_en = $exam['title']['value']['en'] ?? null;
                $exam_type = $exam['type'] ?? null;
                $exam_winter_order = $exam['semesterRecommendation']['WINTER']['order'] ?? null;
                $exam_winter_shortTitle_de = $exam['semesterRecommendation']['WINTER']['shortTitle']['value']['de'] ?? null;
                $exam_winter_shortTitle_en = $exam['semesterRecommendation']['WINTER']['shortTitle']['value']['en'] ?? null;
                $exam_winter_title_de = $exam['semesterRecommendation']['WINTER']['title']['value']['de'] ?? null;
                $exam_winter_title_en = $exam['semesterRecommendation']['WINTER']['title']['value']['en'] ?? null;
                $exam_summer_order = $exam['semesterRecommendation']['SUMMER']['order'] ?? null;
                $exam_summer_shortTitle_de = $exam['semesterRecommendation']['SUMMER']['shortTitle']['value']['de'] ?? null;
                $exam_summer_shortTitle_en = $exam['semesterRecommendation']['SUMMER']['shortTitle']['value']['en'] ?? null;
                $exam_summer_title_de = $exam['semesterRecommendation']['SUMMER']['title']['value']['de'] ?? null;
                $exam_summer_title_en = $exam['semesterRecommendation']['SUMMER']['title']['value']['en'] ?? null;
                $exam_comment_de = $exam['comment']['value']['de'] ?? null;
                $exam_comment_en = $exam['comment']['value']['en'] ?? null;
                $exam_created_at = $exam['creation']['modifiedAt'] ?? null;
                $exam_updated_at = $exam['lastUpdate']['modifiedAt'] ?? null;

                $stmt = $db->prepare("
                    INSERT INTO source__curriculum_exam_elements
                        (exam_uid, bring_forward_option, code, curriculum_version_uid, `order`, organisation_uid, parent_uid, 
                         part_of_curriculum, valid_from, valid_until, course_identity_code_uids, credits, priority, 
                         requirement, weight, title_de, title_en, `type`, winter_order, winter_shortTitle_de,
                         winter_shortTitle_en, winter_title_de, winter_title_en, summer_order, summer_shortTitle_de,
                         summer_shortTitle_en, summer_title_de, summer_title_en, comment_de, comment_en, created_at, updated_at)
                    VALUES
                        (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ON DUPLICATE KEY UPDATE
                        bring_forward_option = VALUES(bring_forward_option),
                        code = VALUES(code),
                        curriculum_version_uid = VALUES(curriculum_version_uid),
                        `order` = VALUES(`order`),
                        organisation_uid = VALUES(organisation_uid),
                        parent_uid = VALUES(parent_uid),
                        part_of_curriculum = VALUES(part_of_curriculum),
                        valid_from = VALUES(valid_from),
                        valid_until = VALUES(valid_until),
                        course_identity_code_uids = VALUES(course_identity_code_uids),
                        credits = VALUES(credits),
                        priority = VALUES(priority),
                        requirement = VALUES(requirement),
                        weight = VALUES(weight),
                        title_de = VALUES(title_de),
                        title_en = VALUES(title_en),
                        `type` = VALUES(`type`),
                        winter_order = VALUES(winter_order),
                        winter_shortTitle_de = VALUES(winter_shortTitle_de),
                        winter_shortTitle_en = VALUES(winter_shortTitle_en),
                        winter_title_de = VALUES(winter_title_de),
                        winter_title_en = VALUES(winter_title_en),
                        summer_order = VALUES(summer_order),
                        summer_shortTitle_de = VALUES(summer_shortTitle_de),
                        summer_shortTitle_en = VALUES(summer_shortTitle_en),
                        summer_title_de = VALUES(summer_title_de),
                        summer_title_en = VALUES(summer_title_en),
                        comment_de = VALUES(comment_de),
                        comment_en = VALUES(comment_en),
                        updated_at = VALUES(updated_at)
                ");

                if (!$stmt) {
                    cronError("Prepare failed: source__curriculum_exam_elements(" . $db->errno . ") " . $db->error);
                }

                if (!$stmt->bind_param(
                    "sissississsissssssssssssssssssss",
                    $exam_uid, $exam_bringForwardOption, $exam_code, $exam_curriculumVersionUid, $exam_order,
                    $exam_organisationUid, $exam_parentUid, $exam_partOfCurriculum, $exam_validFrom, $exam_validUntil,
                    $exam_courseIdentityCodeUids, $exam_credits, $exam_priority, $exam_requirement, $exam_weight,
                    $exam_title_de, $exam_title_en, $exam_type,
                    $exam_winter_order, $exam_winter_shortTitle_de, $exam_winter_shortTitle_en, $exam_winter_title_de, $exam_winter_title_en,
                    $exam_summer_order, $exam_summer_shortTitle_de, $exam_summer_shortTitle_en, $exam_summer_title_de, $exam_summer_title_en,
                    $exam_comment_de, $exam_comment_en, $exam_created_at, $exam_updated_at
                )) {
                    cronError("Binding parameters failed: source__curriculum_exam_elements(" . $stmt->errno . ") " . $stmt->error);
                }

                if (!$stmt->execute()) {
                    cronError("Execute failed: source__curriculum_exam_elements(" . $stmt->errno . ") " . $stmt->error);
                }

                $stmt->close();
            }
        }

        if (isset($module['opportunityElements']) && is_array($module['opportunityElements'])) {
            foreach ($module['opportunityElements'] as $opportunity) {

                $opportunity_uid = $opportunity['uid'] ?? null;
                $opportunity_bringForwardOption = intval($opportunity['bringForwardOption'] ?? 0);
                $opportunity_curriculumVersionUid = $opportunity['curriculumVersionUid'] ?? null;
                $opportunity_organisationUid = $opportunity['organisationUid'] ?? null;
                $opportunity_parentUid = $opportunity['parentUid'] ?? null;
                $opportunity_partOfCurriculum = isset($opportunity['partOfCurriculum']) && $opportunity['partOfCurriculum'] !== ''
                    ? intval($opportunity['partOfCurriculum'])
                    : 0;
                $opportunity_order = $opportunity['order'] ?? null;
                $opportunity_title_de = $opportunity['title']['value']['de'] ?? null;
                $opportunity_title_en = $opportunity['title']['value']['en'] ?? null;
                $opportunity_type = $opportunity['type'] ?? null;
                $opportunity_validFrom = $opportunity['validFrom'] ?? null;
                $opportunity_validUntil = $opportunity['validUntil'] ?? null;
                $opportunity_courseIdentityCodeUids = isset($opportunity['courseIdentityCodeUids']) ? implode(',', $opportunity['courseIdentityCodeUids']) : null;
                $opportunity_comment_de = $opportunity['comment']['value']['de'] ?? null;
                $opportunity_comment_en = $opportunity['comment']['value']['en'] ?? null;
                $opportunity_winter_order = $opportunity['semesterRecommendation']['WINTER']['order'] ?? null;
                $opportunity_winter_shortTitle_de = $opportunity['semesterRecommendation']['WINTER']['shortTitle']['value']['de'] ?? null;
                $opportunity_winter_shortTitle_en = $opportunity['semesterRecommendation']['WINTER']['shortTitle']['value']['en'] ?? null;
                $opportunity_winter_title_de = $opportunity['semesterRecommendation']['WINTER']['title']['value']['de'] ?? null;
                $opportunity_winter_title_en = $opportunity['semesterRecommendation']['WINTER']['title']['value']['en'] ?? null;
                $opportunity_summer_order = $opportunity['semesterRecommendation']['SUMMER']['order'] ?? null;
                $opportunity_summer_shortTitle_de = $opportunity['semesterRecommendation']['SUMMER']['shortTitle']['value']['de'] ?? null;
                $opportunity_summer_shortTitle_en = $opportunity['semesterRecommendation']['SUMMER']['shortTitle']['value']['en'] ?? null;
                $opportunity_summer_title_de = $opportunity['semesterRecommendation']['SUMMER']['title']['value']['de'] ?? null;
                $opportunity_summer_title_en = $opportunity['semesterRecommendation']['SUMMER']['title']['value']['en'] ?? null;
                $opportunity_created_at = $opportunity['creation']['modifiedAt'] ?? null;
                $opportunity_updated_at = $opportunity['lastUpdate']['modifiedAt'] ?? null;

                $stmt = $db->prepare("
                    INSERT INTO source__curriculum_opportunity_elements
                        (opportunity_uid, bring_forward_option, curriculum_version_uid, organisation_uid, parent_uid, part_of_curriculum, `order`,
                         title_de, title_en, type, valid_from, valid_until, course_identity_code_uids, comment_de, comment_en,
                         winter_order, winter_shortTitle_de, winter_shortTitle_en, winter_title_de, winter_title_en, summer_order,
                         summer_shortTitle_de, summer_shortTitle_en, summer_title_de, summer_title_en, created_at, updated_at)
                    VALUES
                        (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ON DUPLICATE KEY UPDATE
                        bring_forward_option = VALUES(bring_forward_option),
                        curriculum_version_uid = VALUES(curriculum_version_uid),
                        organisation_uid = VALUES(organisation_uid),
                        parent_uid = VALUES(parent_uid),
                        part_of_curriculum = VALUES(part_of_curriculum),
                        `order` = VALUES(`order`),
                        title_de = VALUES(title_de),
                        title_en = VALUES(title_en),
                        `type` = VALUES(`type`),
                        valid_from = VALUES(valid_from),
                        valid_until = VALUES(valid_until),
                        course_identity_code_uids = VALUES(course_identity_code_uids),
                        comment_de = VALUES(comment_de),
                        comment_en = VALUES(comment_en),
                        winter_order = VALUES(winter_order),
                        winter_shortTitle_de = VALUES(winter_shortTitle_de),
                        winter_shortTitle_en = VALUES(winter_shortTitle_en),
                        winter_title_de = VALUES(winter_title_de),
                        winter_title_en = VALUES(winter_title_en),
                        summer_order = VALUES(summer_order),
                        summer_shortTitle_de = VALUES(summer_shortTitle_de),
                        summer_shortTitle_en = VALUES(summer_shortTitle_en),
                        summer_title_de = VALUES(summer_title_de),
                        summer_title_en = VALUES(summer_title_en),
                        updated_at = VALUES(updated_at)
                ");

                if (!$stmt) {
                    cronError("Prepare failed: source__curriculum_opportunity_elements(" . $db->errno . ") " . $db->error);
                }

                if (!$stmt->bind_param(
                    "sisssisssssssssssssssssssss",
                    $opportunity_uid, $opportunity_bringForwardOption, $opportunity_curriculumVersionUid, $opportunity_organisationUid, $opportunity_parentUid, $opportunity_partOfCurriculum, $opportunity_order, $opportunity_title_de, $opportunity_title_en, $opportunity_type, $opportunity_validFrom, $opportunity_validUntil, $opportunity_courseIdentityCodeUids, $opportunity_comment_de, $opportunity_comment_en, $opportunity_winter_order, $opportunity_winter_shortTitle_de, $opportunity_winter_shortTitle_en, $opportunity_winter_title_de, $opportunity_winter_title_en, $opportunity_summer_order, $opportunity_summer_shortTitle_de, $opportunity_summer_shortTitle_en, $opportunity_summer_title_de, $opportunity_summer_title_en, $opportunity_created_at, $opportunity_updated_at
                )) {
                    cronError("Binding parameters failed: source__curriculum_opportunity_elements(" . $stmt->errno . ") " . $stmt->error);
                }

                if (!$stmt->execute()) {
                    cronError("Execute failed: source__curriculum_opportunity_elements(" . $stmt->errno . ") " . $stmt->error);
                }

                $stmt->close();
            }
        }

    }



    $url2 = 'co-cm-core/curriculum/api/curriculum-structure/' . $curriculumVersionUid . '/root';

    $structure = tumApiQuery($url2);

    if (!$structure || !isset($structure['element'])) {
        cronError("Invalid API response: " . json_encode($structure));
    } else {
        insertData($structure['element'], false);
    }

    echo 'Fetching structure: ' . json_encode($structure) . "\n";

    if(isset($structure['children']) && is_array($structure['children'])) {
        foreach ($structure['children'] as $child) {
            echo 'Fetching children: ' . json_encode($child) . "\n";
            $curriculumVersionUid = $child['curriculumVersionUid'] ?? null;
            $elementUid = $child['uid'] ?? null;
            fechChildrenCurrculum($curriculumVersionUid, $elementUid);
        }
    }
}
