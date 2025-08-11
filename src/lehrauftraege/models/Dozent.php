<?php

namespace koinon\lehrauftraege\models;

use koinon\models\common\CacheAll;

/**
 * @phpstan-type DozentRow array{
 *     id: int,
 *     active: int,
 *     gender: int|null,
 *     titel: string|null,
 *     personal_name: string,
 *     family_name: string,
 *     birth_place: string|null,
 *     birth_country: string|null,
 *     current_citizenships_ccn3: string|null,
 *     former_citizenships_ccn3: string|null,
 *     dozent_without_degree: int,
 *     private_email: string|null,
 *     tum_username: string|null,
 *     tum_previously: string|null,
 *     honorar_prof: int|null,
 *     tum_lehrerfahrung: int|null,
 *     lehrerfahrung: int|null,
 *     lehrdeputate_erf: int|null,
 *     weitere_la: int|null,
 *     agreement: int|null,
 *     country: string|null,
 *     city: string|null,
 *     zip: string|null,
 *     street: string|null,
 *     house_number: string|null,
 *     phone_country_code: string|null,
 *     phone_number: string|null,
 *     iban_encrypted: string|null,
 *     account_number: string|null,
 *     routing_number: string|null,
 *     bank_name: string|null,
 *     bic_encrypted: string|null,
 *     files: string|null,
 *     timestamp_files: int|null,
 *     dozent_tax_identification_number: string|null,
 *     dozent_responsible_tax_office: string|null,
 *     birth_date: string|null,
 *     titel_course: int,
 *     tum_affiliation: int,
 *     dozent_tax_identification_number_encrypted: string
 * }
 */
class Dozent extends CacheAll
{
    public function __construct(
        public int $id,
        public int $active,
        public ?int $gender,
        public ?string $titel,
        public string $personal_name,
        public string $family_name,
        public ?string $birth_place,
        public ?string $birth_country,
        /**
         * @var array<string>
         * */
        public array $current_citizenships,
        /**
         * @var array<string>
         * */
        public array $former_citizenships,
        public int $dozent_without_degree,
        public ?string $private_email,
        public ?string $tum_username,
        public ?string $tum_previously,
        public ?int $honorar_prof,
        public ?int $tum_lehrerfahrung,
        public ?int $lehrerfahrung,
        public ?int $lehrdeputate_erf,
        public ?int $weitere_la,
        public ?int $agreement,
        public ?string $country,
        public ?string $city,
        public ?string $zip,
        public ?string $street,
        public ?string $house_number,
        public ?string $phone_country_code,
        public ?string $phone_number,
        public ?string $iban_encrypted,
        public ?string $account_number,
        public ?string $routing_number,
        public ?string $bank_name,
        public ?string $bic_encrypted,
        public ?string $files,
        public ?int $timestamp_files,
        public ?string $dozent_tax_identification_number,
        public ?string $dozent_responsible_tax_office,
        public ?string $birth_date,
        public int $titel_course,
        public int $tum_affiliation,
        public string $dozent_tax_identification_number_encrypted,
    ) {
    }

    /**
     * @param DozentRow $row
     * @return Dozent
     */
    public static function fromRow(array $row): Dozent
    {
        return new Dozent(
            $row['id'],
            $row['active'],
            $row['gender'],
            $row['titel'],
            $row['personal_name'],
            $row['family_name'],
            $row['birth_place'],
            $row['birth_country'],
            ($row['current_citizenships_ccn3'] ? explode(',', $row['current_citizenships_ccn3']) : []),
            ($row['former_citizenships_ccn3'] ? explode(',', $row['former_citizenships_ccn3']) : []),
            $row['dozent_without_degree'],
            $row['private_email'],
            $row['tum_username'],
            $row['tum_previously'],
            $row['honorar_prof'],
            $row['tum_lehrerfahrung'],
            $row['lehrerfahrung'],
            $row['lehrdeputate_erf'],
            $row['weitere_la'],
            $row['agreement'],
            $row['country'],
            $row['city'],
            $row['zip'],
            $row['street'],
            $row['house_number'],
            $row['phone_country_code'],
            $row['phone_number'],
            $row['iban_encrypted'] !== null ? bin2hex($row['iban_encrypted']) : null,
            $row['account_number'],
            $row['routing_number'],
            $row['bank_name'],
            $row['bic_encrypted'] !== null ? bin2hex($row['bic_encrypted']) : null,
            $row['files'],
            $row['timestamp_files'],
            $row['dozent_tax_identification_number'],
            $row['dozent_responsible_tax_office'],
            $row['birth_date'],
            $row['titel_course'],
            $row['tum_affiliation'],
            bin2hex($row['dozent_tax_identification_number_encrypted']),
        );
    }

    public static function byId(int $id): Dozent
    {
        global $db;
        $row = $db->execute_query("SELECT d.*,
                    GROUP_CONCAT(CASE WHEN c.relation_id = 'F' THEN sc.ccn3 END SEPARATOR ', ') AS former_citizenships_ccn3,
                    GROUP_CONCAT(CASE WHEN c.relation_id = 'C' THEN sc.ccn3 END SEPARATOR ', ') AS current_citizenships_ccn3,
                    MAX(CASE WHEN c.relation_id = 'R' THEN sc.ccn3 END) AS residence_country_ccn3,
                    MAX(CASE WHEN c.relation_id = 'P' THEN sc.phone_code END) AS phone_country_code
                FROM lehrauftraege__dozent__new d
                LEFT JOIN lehrauftraege__dozent__country c 
                    ON d.id = c.dozent_id
                LEFT JOIN source__country sc 
                    ON c.country_ccn3 = sc.ccn3
                WHERE d.id = ?
        ", [$id])->fetch_assoc();
        return self::fromRow($row);
    }

    #[\Override]
    protected static function fetchAll(): array
    {
        global $db;
        $res = $db->execute_query("SELECT * FROM dozent WHERE active = 1");
        $dozenten = [];
        while ($row = $res->fetch_assoc()) {
            $dozenten[$row['id']] = self::fromRow($row);
        }
        return $dozenten;
    }
}
