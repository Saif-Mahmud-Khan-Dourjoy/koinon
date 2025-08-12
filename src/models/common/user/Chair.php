<?php

namespace koinon\models\common\user;

use koinon\models\common\CacheAll;
use mysqli_stmt;
use mysqli_result;
use Override;

class Chair extends CacheAll
{
    public function __construct(
        public int        $id,
        public string     $org_id,
        public ?string     $web,
        public int        $org_num,
        public ?string     $kostenstelle,
        public ?int        $organisationseinheit,
        public ?int        $orgeinheit_kuerzel,
        public ?int        $mediatumid,
        public Department $department,
        public string     $name,
        public string     $shortname,
        public ?string     $leitung,
        public ?int        $leitung_id,
        public ?int        $manager,
        public int        $central_teaching,
        public int        $deputat_req,
        public int        $kennzahlen_req,
        public int        $kennzahlen_delegate,
        public float      $weight_rotation,
        public int|null   $drittmittelantraege_req,
        public int        $codeofconduct,
        public ?string    $mailpattern,
        public ?string    $dns_zone,
        public ?string    $comment,
        public bool       $praktikum,
        public bool       $masterbi,
        public bool       $project_studies,
        public bool       $projectstudiesoffer,
        public bool       $rights,
        public bool       $awards,
        public bool       $lehrauftraege,
        public bool       $evaluation,
        public bool       $thesis,
        public bool       $thesisoffer,
        public bool       $hiwis,
        public bool       $rotationlists,
    ) {
    }

    /**
     * @param array{
     *     id: int,
     *     lrz: string,
     *     web: string|null,
     *     tumonline_orgid: int,
     *     kostenstelle: string|null,
     *     organisationseinheit: int|null,
     *     orgeinheit_kuerzel: int|null,
     *     mediatumid: int|null,
     *     department: int,
     *     name: string,
     *     shortname: string,
     *     leitung: string|null,
     *     leitung_id: int|null,
     *     manager: int|null,
     *     central_teaching: int,
     *     deputat_req: int,
     *     kennzahlen_req: int,
     *     kennzahlen_delegate: int,
     *     weight_rotation: float,
     *     drittmittelantraege_req: int,
     *     codeofconduct: int,
     *     mailpattern: string|null,
     *     dns_zone: string|null,
     *     comment: string|null,
     *     praktikum: bool,
     *     masterbi: bool,
     *     project_studies: bool,
     *     projectstudiesoffer: bool,
     *     rights: bool,
     *     awards: bool,
     *     lehrauftraege: bool,
     *     evaluation: bool,
     *     thesis: bool,
     *     thesisoffer: bool,
     *     hiwis: bool,
     *     rotationlists: bool
     * } $row
     * @return Chair
     */
    public static function fromRow(array $row): Chair
    {
        return new Chair(
            $row['id'],
            $row['lrz'],
            $row['web'],
            $row['tumonline_orgid'],
            $row['kostenstelle'],
            $row['organisationseinheit'],
            $row['orgeinheit_kuerzel'],
            $row['mediatumid'],
            Department::fromId($row['department']),
            $row['name'],
            $row['shortname'],
            $row['leitung'],
            $row['leitung_id'],//userid
            $row['manager'],
            $row['central_teaching'],
            $row['deputat_req'],
            $row['kennzahlen_req'],
            $row['kennzahlen_delegate'],
            $row['weight_rotation'],
            $row['drittmittelantraege_req'],
            $row['codeofconduct'],
            $row['mailpattern'],
            $row['dns_zone'],
            $row['comment'],
            $row['praktikum'],
            $row['masterbi'],
            $row['project_studies'],
            $row['projectstudiesoffer'],
            $row['rights'],
            $row['awards'],
            $row['lehrauftraege'],
            $row['evaluation'],
            $row['thesis'],
            $row['thesisoffer'],
            $row['hiwis'],
            $row['rotationlists'],
        );
    }

    public static function newShort(int $org_num, string $org_id, Department $department, string $name, string $shortname): void
    {
        // used by the import function, does not set all values
        global $db;
        $db->execute_query(
            "INSERT INTO lehrstuhl (lrz,tumonline_orgid,department,name,shortname) VALUES (?,?,?,?,?)",
            [
                $org_id, $org_num, $department->id, $name, $shortname
            ]
        );
    }


    /**
     * Loads a Chair instance by its ID.
     *
     * @param int $chairId
     * @return Chair|null
     */
    public static function loadById(int $chairId): ?Chair
    {
        global $db;
        $query = 'SELECT * FROM lehrstuhl WHERE id = ?';
        $stmt = $db->prepare($query);

        if (!$stmt instanceof mysqli_stmt) {
            return null;
        }

        $stmt->bind_param('i', $chairId);
        $stmt->execute();

        $result = $stmt->get_result();

        if (!$result instanceof mysqli_result) {
            return null;
        }

        /** @var array<string, mixed>|false $row */
        $row = $result->fetch_assoc();

        return is_array($row) ? self::fromRow($row) : null;
    }

    #[Override]
    protected static function fetchAll(): array
    {
        global $db;
        $query_result = $db->query("SELECT * FROM lehrstuhl WHERE active ORDER BY lrz");
        $result = [];
        while ($row = $query_result->fetch_assoc()) {
            $chair = Chair::fromRow($row);
            $result[$chair->id] = $chair;
        }
        return $result;
    }
}
