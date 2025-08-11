<?php

namespace koinon\models\common\user;

use koinon\models\common\CacheAll;
use Override;

class School extends CacheAll
{
    public function __construct(
        public int $id,
        public string $name,
        public string $abbreviation,
        public int $org_num,
        public string $org_id,
        public string $email
    ) {

    }
    public static function new(
        string $name,
        string $abbreviation,
        int $org_num,
        string $org_id,
        string $email,
    ): School {
        global $db;

        // Insert new school
        $db->execute_query("INSERT INTO school_mgmt (name, abbreviation, org_num, org_id, email)
                VALUES (?,?,?,?,?)", [
            $name,
            $abbreviation,
            $org_num,
            $org_id,
            $email
        ]);
        self::invalidateCache();
        $schoolId = $db->insert_id;
        $result = self::byId($schoolId);
        assert($result != null);

        // Check if config__school_menu table is empty
        $data = $db->execute_query("SELECT COUNT(*) AS total FROM config__school_menu");
        $row = $data->fetch_assoc();

        if (!($row['total'] > 0)) {
            // Table is empty: insert all combinations
            $db->execute_query("
            INSERT IGNORE INTO config__school_menu (school_id, menu_id)
            SELECT 
                school_mgmt.id AS school_id, 
                config__menu.id AS menu_id
            FROM 
                school_mgmt, 
                config__menu;
        ");
        } else {
            // Table not empty: insert only for newly added school_id
            $db->execute_query("
            INSERT IGNORE INTO config__school_menu (school_id, menu_id)
            SELECT ?, config__menu.id
            FROM config__menu;
        ", [$schoolId]);
        }

        return $result;
    }

    /**
     * @return School[]
     */
    public static function userManagedSchools(): array
    {
        global $user_type, $db, $userdata;
        if ($user_type < 5) {
            return [];
        }
        if ($user_type == 6) {
            return static::all();
        }
        $result = [];
        $query_result = $db->execute_query("SELECT school_id FROM user__school WHERE user_id=?", [$userdata['id']]);
        while ($row = $query_result->fetch_assoc()) {
            $school = static::all()[$row['school_id']];
            $result[$school->id] = $school;
        }
        return $result;
    }

    /**
     * @return School[]
     */
    #[Override]
    protected static function fetchAll(): array
    {
        global $db;
        $query_result = $db->execute_query("SELECT * FROM school_mgmt WHERE active = ?", [1]);
        $result = [];
        while ($row = $query_result->fetch_assoc()) {
            $result[$row['id']] = new School($row['id'], $row['name'], $row['abbreviation'], $row['org_num'], $row['org_id'], $row['email']);
        }
        return $result;
    }

    public static function byId(int $id): ?School
    {
        return static::all()[$id] ?? null;
    }
    public static function byChairId(int $id): ?School
    {
        global $db;
        $query_result = $db->execute_query("SELECT s.* FROM school_mgmt s
                INNER JOIN department d on s.id = d.school_id
                INNER JOIN lehrstuhl l on l.department = d.id 
                WHERE s.active AND d.active AND l.active AND l.id = ?", [$id]);
        $row = $query_result->fetch_assoc();
        return $row ? new School($row['id'], $row['name'], $row['abbreviation'], $row['org_num'], $row['org_id'], $row['email']) : null;
    }

    /**
     * @var Department[]|null
     */
    private ?array $departments = null;

    /**
     * @return Department[]
     */
    public function departments(): array
    {
        if ($this->departments != null) {
            return $this->departments;
        }
        global $db;
        $query_result = $db->execute_query("SELECT * FROM department WHERE school_id=? AND active", [$this->id]);
        $this->departments = [];
        while ($row = $query_result->fetch_assoc()) {
            $department = Department::fromRow($row);
            $this->departments[$department->id] = $department;
        }
        return $this->departments;
    }

    /**
     * Updates this School instance with the given values.
     *
     * @param string $name
     * @param string $abbreviation
     * @param int $org_num
     * @param string $org_id
     * @param string $email
     * @return bool True on success, false on failure
     */
    public function update(
        string $name,
        string $abbreviation,
        int $org_num,
        string $org_id,
        string $email
    ): bool {
        global $db;

        $this->name = $name;
        $this->abbreviation = $abbreviation;
        $this->org_num = $org_num;
        $this->org_id = $org_id;
        $this->email = $email;

        $success = $db->execute_query(
            "UPDATE school_mgmt SET name = ?, abbreviation = ?, org_num = ?, org_id = ?, email = ? WHERE id = ?",
            [$this->name, $this->abbreviation, $this->org_num, $this->org_id, $this->email, $this->id]
        );

        if ($success) {
            self::invalidateCache();
        }

        return $success === true;
    }

}
