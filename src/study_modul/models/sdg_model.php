<?php

class SDGModel
{
    public function __construct(protected mysqli_ext $db)
    {
    }


    /**
     * @return array<int, array<string, mixed>>
    */
    public function getSDGData(): array
    {
        $query = $this->db->execute_query("SELECT * FROM source__sdg ORDER BY id ASC", []);
        $data = [];
        if (!$query instanceof \mysqli_result) {
            return [];
        }
        while ($row = $query->fetch_assoc()) {
            $data[] = $row;
        }
        return $data;
    }


    /**
     * @return array<int, array<string, mixed>>
     */
    public function getSDGStates(): array
    {
        $query = $this->db->execute_query("SELECT * FROM modules__sdg_mgmt ORDER BY id ASC", []);
        $states = [];
        if (!$query instanceof \mysqli_result) {
            return [];
        }
        while ($row = $query->fetch_assoc()) {
            $states[(int)$row['id']] = $row;
        }
        return $states;
    }


    /**
     * @param int|string $id
     * @param string $sdg_name_en
     * @param string $sdg_name_de
    */
    public function insertSDGState(int|string $id, string $sdg_name_en, string $sdg_name_de): void
    {
        $sql = "INSERT INTO modules__sdg_mgmt (id, active, active_modul, sdg_name_en, sdg_name_de, edited_by, org)
        VALUES (?, 1, 1, ?, ?, '', '')";

        $params = [$id, $sdg_name_en, $sdg_name_de];

        $this->db->execute_query($sql, $params);
    }

    /**
     * @param int|string $id
     * @param int $active_modul
    */
    public function updateSDGState($id, $active_modul): void
    {
        $sql = "UPDATE modules__sdg_mgmt SET active_modul = ? WHERE id = ?";
        $params = [$active_modul, $id];

        $this->db->execute_query($sql, $params);

    }
}
