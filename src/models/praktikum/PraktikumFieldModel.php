<?php

class PraktikumFieldModel
{
    public function __construct(private readonly mysqli $db)
    {
    }
    public function getFieldById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM internship__fields WHERE active and id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc() ?: null;
    }

    public function deleteField(int $id): bool
    {
        $stmt = $this->db->prepare("UPDATE internship__fields SET active = 0 WHERE id = ?");
        $stmt->bind_param("i", $id);
        return $stmt->execute();
    }

    public function insertField(string $fieldName, string $field_name_en, string $short): bool
    {
        $stmt = $this->db->prepare("INSERT INTO internship__fields (field_name, field_name_en, short) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $fieldName, $field_name_en, $short);
        return $stmt->execute();
    }
    public function updateField(int $id, string $fieldName, string $fieldNameEn, string $short): bool
    {
        $stmt = $this->db->prepare("UPDATE internship__fields SET field_name = ?, field_name_en = ?, short = ? WHERE id = ?");
        $stmt->bind_param("sssi", $fieldName, $fieldNameEn, $short, $id);
        return $stmt->execute();
    }

    public function getAllActiveFields(string $lang): array
    {
        $sql = "
      SELECT
        id,
        CASE
          WHEN ? = 'en' THEN field_name_en
          ELSE field_name
        END AS field_name,
        short
      FROM internship__fields
      WHERE active = 1
      ORDER BY field_name
    ";

        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('s', $lang);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_all(MYSQLI_ASSOC);
    }
}
