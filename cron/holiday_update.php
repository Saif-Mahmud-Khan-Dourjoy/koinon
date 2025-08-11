<?php
global $db, $time;
if (!defined('koinon_cms')) {
    die('no access!');
}

function checkSite($url, $timeout = 80): bool
{
    $curl = curl_init($url);
    curl_setopt($curl, CURLOPT_TIMEOUT, $timeout);
    curl_setopt($curl, CURLOPT_CONNECTTIMEOUT, $timeout);
    curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);

    curl_exec($curl);
    $response = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);

    /**
     * Check if error ranges between 200 and 300
     */
    return $response >= 200 && $response < 300;
}

// Function to validate the structure
function validateStructure($data, $expectedStructure): bool
{
    foreach ($expectedStructure as $value) {
        foreach ($data as $item) {
            if (!is_array($item)) {
                return false;
            }
            foreach ($value as $subKey => $subValue) {
                if (!array_key_exists($subKey, $item)) {
                    return false;
                }
                if (is_array($subValue) && !validateStructure($item[$subKey], $subValue)) {
                    return false;
                }
            }
        }
    }
    return true;
}

function getHoliday($year, $region): array
{

    $public_holiday_api_url = "https://feiertage-api.de/api/?jahr=$year&nur_land=$region";
    if (checkSite($public_holiday_api_url)) {
        // Define the expected structure
        $expectedStructure = [
            "holiday_name" => [
                "datum" => "",
                "hinweis" => ""
            ]
        ];
        $response = file_get_contents($public_holiday_api_url);
        $data = json_decode($response, true);

        if (validateStructure($data, $expectedStructure)) {
            $holidays = [];

            foreach ($data as $holiday => $info) {
                if (!isset($info['datum'])) {
                    continue;
                }
                $holidays[] = [
                    'land' => $region,
                    'feiertag' => $holiday,
                    'datum' => $info['datum'],
                    'hinweis' => $info['hinweis']
                ];

            }

            return $holidays;
        } else {
            return [];
        }
    } else {
        return [];
    }

}

function insertHolidaysIntoDB($holidays): bool|Exception
{
    global $db;

    try {

        foreach ($holidays as $holiday) {
            if ($holiday['feiertag'] == 'Augsburger Friedensfest' or
                $holiday['feiertag'] == 'Buß- und Bettag' or
                $holiday['feiertag'] == 'Gründonnerstag' or
                $holiday['feiertag'] == 'Fronleichnam' or
                $holiday['feiertag'] == 'Reformationstag') {
                continue;
            }
            if (!isset($holiday['datum']) or strlen((string)$holiday['datum']) == 0) {
                continue;
            }
            $db->query("INSERT INTO feiertage (land, feiertag, datum, hinweis) VALUES ('" . $holiday['land'] . "','" . $holiday['feiertag'] . "','" . $holiday['datum'] . "','" . $holiday['hinweis'] . "');");
        }
        return true;
    } catch (Exception $e) {
        return $e;
    }


}

function checkDataExist($year, $region): bool
{
    global $db;
    $qry = $db->query("SELECT * FROM feiertage WHERE YEAR(datum) = $year AND land = '$region'");
    if ($qry->num_rows > 0) {
        return true;
    } else {
        return false;
    }
}

function fetchHolidays($year, $region): void
{
    if (checkDataExist($year, $region)) {
        return;
    }
    $holidays = getHoliday($year, $region);
    if ($holidays == null) {
        cronWarn("Database update failed with the following error: There was an error with the API for year $year and region $region");
        return;
    }
    $result = insertHolidaysIntoDB($holidays);
    if ($result !== true) {
        cronWarn("Database update failed with the following error: $result with year $year and region $region");
    }
}


$end = intval(date("Y")) + 3;
$result = null;
foreach (range(2018, $end) as $year) {
    foreach (["BY", "BW", "BE", "BB", "HB", "HH", "HE", "MV", "NI", "NW", "RP", "SL", "SN", "ST", "SH", "TH"] as $region) {
        fetchHolidays($year, $region);
    }
}
