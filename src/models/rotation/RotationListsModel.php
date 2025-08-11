<?php

class RotationListsModel
{
    public function __construct(private readonly mysqli $db)
    {
    }


    public function getChairs()
    {
        $query = "SELECT l.id,l.shortname,l.lrz,f.title_short FROM lehrstuhl l JOIN department f ON l.department=f.id WHERE l.active ORDER BY f.id ASC, l.lrz ASC";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function checkAssignment($chairId, $orgId)
    {
        $query = "SELECT * FROM rotation__assigned WHERE lehrstuhl_id=? AND rotation_id=?";
        return $this->db->execute_query($query, [$chairId, $orgId])->num_rows > 0;
    }

    public function addRotation($name, $tag, $faktor, $slots)
    {
        $sql = "INSERT INTO rotation__lists (text, tag, faktor, amount) VALUES (?, ?, ?, ?)";
        return $this->db->execute_query($sql, [$name, $tag, $faktor, $slots]);
    }

    public function getRotationById($id)
    {
        $stmt = $this->db->prepare("SELECT * FROM rotation__lists WHERE active AND id = ?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->num_rows === 1 ? $result->fetch_assoc() : null;
    }

    public function updateRotation($name, $tag, $faktor, $slots, $editID)
    {
        $sql = "UPDATE rotation__lists SET text = ?, tag = ?, faktor = ?, amount = ? WHERE id = ?";
        return $this->db->execute_query($sql, [$name, $tag, $faktor, $slots, $editID]);
    }

    public function assignChairToRotation(int $chairId, int $rotationId): bool
    {
        $sql = "INSERT INTO rotation__assigned (lehrstuhl_id, rotation_id) VALUES (?, ?)";
        return $this->db->execute_query($sql, [$chairId, $rotationId]);
    }

    public function removeChairFromRotation(int $chairId, int $rotationId): bool
    {
        $sql = "DELETE FROM rotation__assigned WHERE lehrstuhl_id = ? AND rotation_id = ?";
        return $this->db->execute_query($sql, [$chairId, $rotationId]);
    }

    public function deactivateRotation($id)
    {
        $stmt = $this->db->prepare("UPDATE rotation__lists SET active=0 WHERE id=?");
        $stmt->bind_param('i', $id);
        return $stmt->execute();
    }

    public function deleteAssignedRotations($rotationId)
    {
        $stmt = $this->db->prepare("DELETE FROM rotation__assigned WHERE rotation_id=?");
        $stmt->bind_param('i', $rotationId);
        return $stmt->execute();
    }

    public function getRotationLists(): mysqli_result|bool
    {
        $query = "SELECT * FROM rotation__lists WHERE active";
        return $this->db->execute_query($query);
    }

    public function getAssignmentCountByRotationId(int $rotationId): int
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) as sum FROM rotation__assigned WHERE rotation_id = ?");
        $stmt->bind_param('i', $rotationId);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();

        return (int)($row['sum'] ?? 0);
    }


}
