<?php

class ModuleSubmitModelAE
{
    /**
     * @param array<string, mixed> $userdata
    */
    public function __construct(private readonly mysqli_ext $db, private array $userdata)
    {
    }

    public function getNextModuleId(): int
    {
        $gen_id_query = $this->db->execute_query("SELECT MAX(id) as max FROM modules__module", []);
        if (!$gen_id_query instanceof \mysqli_result) {
            return 1;
        }
        $row = $gen_id_query->fetch_assoc();
        $max = isset($row['max']) ? (int)$row['max'] : 0;

        return $max + 1;
    }

    /**
     * @param int|string $orgId
     * @return array<string, string>
    */
    public function getChairInfo(int|string $orgId): array
    {
        $result = [
            'name' => '',
            'department_title' => '',
            'incharge_firstname' => '',
            'incharge_lastname' => ''
        ];

        $query_chair_req = $this->db->execute_query("SELECT l.name, d.title, u.firstname, u.lastname 
            FROM `lehrstuhl` AS l 
            LEFT JOIN `department` AS d ON l.department = d.id 
            LEFT JOIN `user` AS u ON l.leitung_id = u.id
            WHERE l.`id` = ?", [$orgId]);

        if (!$query_chair_req instanceof \mysqli_result || $query_chair_req->num_rows !== 1) {
            return $result;
        }

        $query_chair = $query_chair_req->fetch_assoc();
        if (!is_array($query_chair)) {
            return $result;
        }

        $result['name'] = (string) ($query_chair['name'] ?? '');
        $result['department_title'] = (string) ($query_chair['title'] ?? '');
        $result['incharge_firstname'] = (string) ($query_chair['firstname'] ?? '');
        $result['incharge_lastname'] = (string) ($query_chair['lastname'] ?? '');

        return $result;
    }

    /**
     * @param array<string, mixed> $moduleData
     * @return mysqli_result|bool
    */
    public function createNewModule(array $moduleData): mysqli_result|bool
    {
        $stmt = "INSERT INTO `modules__module` (`id`, `user_id`, `lehrstuhl_id`, `page`)
          VALUES (?, ?, ?, ?)";

        $params = [
            $moduleData['id'],
            $this->userdata['id'],
            $this->userdata['org'],
            $moduleData['page']
        ];

        $stmt_execute = $this->db->execute_query($stmt, $params);

        $sdg_init_query = "INSERT INTO modules__sdg_entries (`id`) VALUES (?)";
        $sdg_init_query_execution = $this->db->execute_query($sdg_init_query, [$moduleData['id']]);

        return $this->updateModule($moduleData);
    }

    /**
     * @param array<string, mixed> $moduleData
     * @return mysqli_result|bool
    */
    public function updateModule(array $moduleData): mysqli_result|bool
    {
        $editquery = "UPDATE `modules__module` SET 
            `module_name_en` = ?,
            `module_name_de` = ?,
            `module_nr` = ?,
            `in_charge` = ?,
            `prop_round` = ?,
            `credits` = ?,
            `sprache` = ?,
            `page` = ?
            WHERE `id` = ?";

        $params = [
            $moduleData['module_name_en'],
            $moduleData['module_name_de'],
            $moduleData['module_nr'],
            $moduleData['in_charge'],
            $moduleData['prop_round'],
            $moduleData['credits'],
            $moduleData['course_lang'],
            $moduleData['page'],
            $moduleData['id'],
        ];

        return $this->db->execute_query($editquery, $params);
    }


    /**
     * @param int|string $id
     * @return array<string, mixed>|null
     */
    public function getModuleById(int|string $id): ?array
    {
        $query = $this->db->execute_query("SELECT * FROM modules__module WHERE active and `id` = ?", [$id]);

        if (!$query instanceof \mysqli_result || $query->num_rows !== 1) {
            return null;
        }

        $row = $query->fetch_assoc();
        return $row !== false ? $row : null;
    }
}
