<?php

global $db, $config, $url_ftp, $url_lang, $url;
const koinon_cms = true;

$access	=	2;
$rights = 4;
$module = 4;
require_once('includes/global.php');


$filename	=	'lehrauftraege_export';
$dir		=	'lst_extla';
$subdir     =   'lehrauftraege_mgmt';
$file_url	=   'Lehrauftraege/Verwaltung/Export/';


use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

# define options
$req_studiengang	= $db->query("SELECT id, name FROM studiengang WHERE active");
$studiengang[-1] = vars('preselect_option');
while ($stud_tmp	= $req_studiengang->fetch_assoc()) {
    $studiengang[$stud_tmp['id']] = $stud_tmp['name'];
}
$req_department = $db->query("SELECT * FROM department WHERE active AND (internal OR title='School')");
$department[0] = vars('all_departments');
while ($dep_tmp = $req_department->fetch_assoc()) {
    $department[$dep_tmp['id']] = $dep_tmp['title'];
}
$vl_type = [0 => vars('all_course_types'), 1 => vars('lecture'), 2 => vars('Exercise'), 3 => 'Seminar', 4 => vars('tutorial'), 5 => vars('practical')];
$vl_art		= [0 => vars('all_vl_art'), 1 => vars('compulsory'), 2 => vars('elective_comp'), 3 => vars('elective'), 4 => vars('others')];
$besoldet	= [0 => vars('all_besoldet'), 2 => vars('unpaid'), 1 => vars('paid')];
$genehmigt	= [-1 => vars('No'), 0 => vars('pending2'), 1 => vars('Yes')];
$anrede = [-1 => vars('preselect_option'), 0 => vars('gender_not_defined'), 1 => vars('gender_male'), 2 => vars('gender_female')];
$bscmsc = [-1 => vars('preselect_option'), 0 => vars('undefined'), 1 => 'B.Sc.', 2 => 'M.Sc.'];
$yesno = [-1 => vars('preselect_option'), 0 => vars('undefined'), 1 => vars('Yes'), 2 => vars('No')];
$semester_options = [-1 => vars('preselect_option'), 'ws' => 'WS', 'ss' => 'SS', 'wsss' => vars('both')];
$sem_switch	= ['ws' => 'WS', 'ss' => 'SS', 'wsss' => 'WS & SS', '' => '( - )'];

$start_export_all_la	= isset($request['post']['init_export_all_la']) and $request['post']['init_export_all_la'] == 'true';
$start_export	= isset($request['post']['init_export']) and $request['post']['init_export'] == 'true';
$la_types = [1 => vars('la_all'), 2 => vars('la_not_renewal'), 3 => vars('la_renewal')];
enum Status: string
{
    case RENEWED_UPCOMING = 'renewed_upcoming';
    case RENEWED_FORMAL = 'renewed_formal';
    case RENEWED_SC = 'renewed_sc';
    case RENEWED_REJECTED = 'renewed_rejected';
    case RENEWED_APPROVED_2 = 'renewed_approved_2';
    case HANDED_IN = 'handed_in';
    case UPCOMING = 'upcoming';
    case FORMAL_APPROVE = 'formal_approve';
    case SC_APPROVE = 'sc_approve';
    case APPROVED_2 = 'approved_2';
    case REJECTED = 'rejected';
    case NA = 'N/A';
}

function determineStatus(array $data, string $fileType): Status
{
    if ($fileType === 'renewal') {
        return match (true) {
            (int)$data['vlg_genehmigt'] === 0 && (int)$data['vlg_sc_approved'] === 0 && (int)$data['vlg_formal_approved'] === 0 => Status::RENEWED_UPCOMING,
            (int)$data['vlg_genehmigt'] === 0 && (int)$data['vlg_sc_approved'] === 0 && (int)$data['vlg_formal_approved'] === 1 => Status::RENEWED_FORMAL,
            (int)$data['vlg_genehmigt'] === 0 && (int)$data['vlg_sc_approved'] === 1 && (int)$data['vlg_formal_approved'] === 1 => Status::RENEWED_SC,
            (int)$data['vlg_genehmigt'] === -1 => Status::RENEWED_REJECTED,
            (int)$data['vlg_genehmigt'] === 1 => Status::RENEWED_APPROVED_2,
            default => Status::NA,
        };
    }
    return match (true) {
        (int)$data['completed'] === 0 && (int)$data['genehmigt'] === 0 && (int)$data['sc_approved'] === 0 && (int)$data['formal_approved'] === 0 => Status::HANDED_IN,
        (int)$data['completed'] === 1 && (int)$data['genehmigt'] === 0 && (int)$data['sc_approved'] === 0 && (int)$data['formal_approved'] === 0 => Status::UPCOMING,
        (int)$data['completed'] === 1 && (int)$data['genehmigt'] === 0 && (int)$data['sc_approved'] === 0 && (int)$data['formal_approved'] === 1 => Status::FORMAL_APPROVE,
        (int)$data['completed'] === 1 && (int)$data['genehmigt'] === 0 && (int)$data['sc_approved'] === 1 && (int)$data['formal_approved'] === 1 => Status::SC_APPROVE,
        (int)$data['completed'] === 1 && (int)$data['genehmigt'] === 1 => Status::APPROVED_2,
        (int)$data['genehmigt'] === -1 => Status::REJECTED,
        default => Status::NA,
    };
}
if (isset($request['get']['department_id']) and array_key_exists($request['get']['department_id'], $department)) {
    $_SESSION['department_id'] = $request['sess']['department_id'] = $request['get']['department_id'];
}
$selected_department = (isset($request['sess']['department_id']) and $request['sess']['department_id'] != 0) ? " AND dd.id = " . $request['sess']['department_id'] : '';
$lst_req	= $db->query("SELECT l.id, l.name, l.shortname FROM lehrstuhl l JOIN department as dd on l.department = dd.id WHERE dd.active AND l.active $selected_department ORDER BY shortname ");
$stud_req	= $db->query("SELECT id, name, short FROM studiengang WHERE active");
/* prepare data */
$lst_short[0] = vars('all_chairs');
while ($lst_tmp = $lst_req->fetch_assoc()) {
    //$lst[$lst_tmp['id']]	= str_replace('Lehrstuhl für ','',$lst_tmp['name']);
    //$lst[$lst_tmp['id']]	= str_replace('Fachgebiet ','',$lst[$lst_tmp['id']]);
    //$lst[$lst_tmp['id']]	= str_replace('Lehrstuhl und Prüfamt für ','',$lst[$lst_tmp['id']]);
    $lst[$lst_tmp['id']]    = $lst_tmp['name'];
    $lst_short[$lst_tmp['id']]    = $lst_tmp['shortname'];
}
if (isset($request['get']['la_type']) and in_array($request['get']['la_type'], [1,2,3])) {
    $_SESSION['la_type'] = $request['sess']['la_type'] = $request['get']['la_type'];
}


if (isset($request['get']['lehrstuhl_id']) and array_key_exists($request['get']['lehrstuhl_id'], $lst_short)) {
    $_SESSION['lehrstuhl_id'] = $request['sess']['lehrstuhl_id'] = $request['get']['lehrstuhl_id'];
}
$selected_сhair = (isset($request['sess']['lehrstuhl_id']) and $request['sess']['lehrstuhl_id'] != 0) ? " AND l.id = " . $request['sess']['lehrstuhl_id'] : '';
if (isset($request['get']['vl_type_id']) and array_key_exists($request['get']['vl_type_id'], $vl_type)) {
    $_SESSION['vl_type_id'] = $request['sess']['vl_type_id'] = $request['get']['vl_type_id'];
}
$selected_type = (isset($request['sess']['vl_type_id']) and $request['sess']['vl_type_id'] != 0) ? " AND d.type = " . $request['sess']['vl_type_id'] : '';
if (isset($request['get']['vl_art_id']) and array_key_exists($request['get']['vl_art_id'], $vl_art)) {
    $_SESSION['vl_art_id'] = $request['sess']['vl_art_id'] = $request['get']['vl_art_id'];
}
$selected_art = (isset($request['sess']['vl_art_id']) and $request['sess']['vl_art_id'] != 0) ? " AND d.art = " . $request['sess']['vl_art_id'] : '';
if (isset($request['get']['besoldet_id']) and array_key_exists($request['get']['besoldet_id'], $besoldet)) {
    $_SESSION['besoldet_id'] = $request['sess']['besoldet_id'] = $request['get']['besoldet_id'];
}
$selected_besoldet = (isset($request['sess']['besoldet_id']) and $request['sess']['besoldet_id'] != 0) ? " AND d.besoldet = " . $request['sess']['besoldet_id'] : '';

function getRounds($query, $db): array
{
    $result = $db->query($query);
    $rounds = [0 => vars('all')];
    $rounds_sorted = [0 => vars('all')];

    while ($row = $result->fetch_assoc()) {
        $rounds[$row['id']] = $row['name'];
        $rounds_sorted[$row['id']] = $row['sorted_name'];
    }

    return [
        'rounds' => $rounds,
        'rounds_sorted' => $rounds_sorted
    ];
}

$round_data = getRounds("SELECT * FROM lehrauftrag__round WHERE active ORDER BY timelimit DESC", $db);
$round = $round_data['rounds'];
$round_sorted = $round_data['rounds_sorted'];

// $round for New LA.
$round_data_la = getRounds("SELECT r.* FROM lehrauftrag__round AS r JOIN lehrauftrag__dozenten AS d ON r.id=d.round_id WHERE r.active AND d.active ORDER BY timelimit DESC", $db);
$round_la = $round_data_la['rounds'];

// $round for All LA.
$round_data_all = getRounds("SELECT r.* FROM lehrauftrag__round AS r INNER JOIN lehrauftrag__dozenten AS d ON r.id=d.round_id INNER JOIN lehrauftrag__verlaengerung AS v ON d.id=v.dozent_id WHERE r.active = 1 AND d.active = 1 AND v.active = 1 AND r.id = d.round_id AND r.id = v.round_id ORDER BY timelimit DESC", $db);
$round_all = $round_data_all['rounds'];

$request['get']['r']	= isset($request['get']['r']) ? (int)$request['get']['r'] : '';
if ($request['get']['r'] != '' and isset($round[(int)$request['get']['r']])) {
    $get_round  = (int)$request['get']['r'];
    $_SESSION['la_roundselect'] = $get_round;
} elseif (isset($request['sess']['la_roundselect'])) {
    $get_round = $request['sess']['la_roundselect'];
} else {
    $get_round  = 0;//all
}
$filter_chain = '';
$filter_chain_renewal = '';
if ($get_round != 0) {
    $filter_chain = "AND d.round_id = '". $get_round ."'";
    $filter_chain_renewal = "AND v.round_id = '". $get_round ."'";
} else {
    // If "all" is selected (i.e., $get_round == 0), include records with null round_id or active rounds
    $filter_chain = "AND (d.round_id IS NULL OR r.active = 1)";
}
$query_renewal = "SELECT v.id as official_id, v.round_id, dd.id as department_id, d.id as dozent_id, d.tum_lehrerfahrung, v.teilnehmer, v.prueffaelle, v.file_personalbogen, v.file_additionaldata, v.id, d.genehmigt, d.lehrstuhl_id, d.studiengang_id, d.bsc_msc, d.veranstaltung, d.type, d.art, d.dauer_h, d.besoldet, d.finanzierung, d.modul_nr, d.tumonlinelv, d.fachsemester, d.semester, d.block, d.dozent_anrede, d.dozent_titel, d.dozent_name, d.dozent_vorname, d.dozent_mail, u.username, u.firstname, u.lastname, dd.title_short,d.completed,d.sc_approved, d.formal_approved, v.genehmigt as vlg_genehmigt, v.sc_approved as vlg_sc_approved,v.formal_approved as vlg_formal_approved
									FROM lehrauftrag__verlaengerung as v
									LEFT JOIN lehrauftrag__dozenten as d ON v.dozent_id = d.id
									LEFT JOIN lehrauftrag__round as r ON v.round_id = r.id
								    LEFT JOIN lehrstuhl as l ON d.lehrstuhl_id=l.id
									LEFT JOIN department as dd ON l.department=dd.id
                                    LEFT JOIN user u ON v.edit=u.id
									WHERE v.active and r.active $filter_chain_renewal $selected_department $selected_сhair $selected_type $selected_art $selected_besoldet";
$query_new = "SELECT d.id as official_id, d.round_id, dd.id as department_id, NULL as dozent_id, d.tum_lehrerfahrung, 0 AS teilnehmer, 0 AS prueffaelle, NULL AS file_personalbogen, NULL AS file_additionaldata, d.id, d.genehmigt, d.lehrstuhl_id, d.studiengang_id,  d.bsc_msc, d.veranstaltung, d.type, d.art, d.dauer_h, d.besoldet, d.finanzierung, d.modul_nr, d.tumonlinelv, d.fachsemester, d.semester, d.block, d.dozent_anrede, d.dozent_titel, d.dozent_name, d.dozent_vorname, d.dozent_mail, u.username, u.firstname, u.lastname, dd.title_short,d.completed,d.sc_approved, d.formal_approved,   NULL AS vlg_genehmigt, NULL AS vlg_sc_approved, NULL AS vlg_formal_approved
									FROM lehrauftrag__dozenten as d
								    LEFT JOIN lehrstuhl as l ON d.lehrstuhl_id=l.id
									LEFT JOIN lehrauftrag__round as r ON d.round_id = r.id
									LEFT JOIN department as dd ON l.department=dd.id
                                    LEFT JOIN user u ON d.edit=u.id
									WHERE d.active $filter_chain $selected_department $selected_сhair $selected_type $selected_art $selected_besoldet";

$query_all = $query_new . " UNION " . $query_renewal;
while ($stud_tmp = $stud_req->fetch_assoc()) {
    $stud[$stud_tmp['id']]	= $stud_tmp['short'];
}
$stud[0] = 'n/a';
$stud[-1] = 'n/a';
$lehrauftrag_renewal = [];
function transform_la_data(object $query_res): array
{
    $las = [];
    while ($prop_tmp = $query_res->fetch_assoc()) {
        if (isset($prop_tmp['dozent_id'])) {
            $la = transform_renewal_la($prop_tmp);
        } else {
            $la = transform_new_la($prop_tmp);
        }
        $las[$prop_tmp['id']] = $la;
    }
    return $las;
}
function handle_general_data(array $prop_tmp): array
{
    global $stud, $bscmsc, $besoldet, $sem_switch, $yesno, $anrede, $lst, $vl_art, $vl_type;
    if (strlen((string) $prop_tmp['official_id']) == 1) {
        $prop_tmp['official_id'] = '00'.$prop_tmp['official_id'];
    }
    if (strlen((string) $prop_tmp['official_id']) == 2) {
        $prop_tmp['official_id'] = '0'.$prop_tmp['official_id'];
    }
    $la = [
        'id' => $prop_tmp['id'],
        'official_id_short' => $prop_tmp['official_id'],
        'lehrstuhl' => $lst[$prop_tmp['lehrstuhl_id']] ?? '',
        'lehrstuhl_id' => $prop_tmp['lehrstuhl_id'],
        'department' => $prop_tmp['title_short'] ?? '',
        'department_id' => $prop_tmp['department_id'],
        'round_id' => $prop_tmp['round_id'],
        'completed' => $prop_tmp['completed'],
        'genehmigt' => $prop_tmp['genehmigt'],
        'sc_approved' => $prop_tmp['sc_approved'],
        'formal_approved' => $prop_tmp['formal_approved'],
        'studiengang' => $stud[$prop_tmp['studiengang_id']] ?? '' .' ' . $bscmsc[$prop_tmp['bsc_msc']] ?? '',
        'veranstaltung' => $prop_tmp['veranstaltung'],
        'vl_type' => $vl_type[$prop_tmp['type']] ?? '',
        'vl_type_id' => $prop_tmp['type'] ?? '',
        'vl_art' => $vl_art[$prop_tmp['art']] ?? '',
        'vl_art_id' => $prop_tmp['art'] ?? '',
        'dauer_h' => $prop_tmp['dauer_h'],
        'besoldet' => $besoldet[$prop_tmp['besoldet']],
        'besoldet_id' => $prop_tmp['besoldet'],
        'finanzierung' => $prop_tmp['finanzierung'] ?? 'No',
        'modul_nr' => $prop_tmp['modul_nr'],
        'tumonlinelv' => $prop_tmp['tumonlinelv'],
        'fachsemester' => $prop_tmp['fachsemester'],
        'semester' => $sem_switch[$prop_tmp['semester']],
        'block' => $yesno[$prop_tmp['block']],
        'anrede' => $anrede[$prop_tmp['dozent_anrede']],
        'titel' => $prop_tmp['dozent_titel'],
        'vorname' => $prop_tmp['dozent_vorname'],
        'tum_lehrerfahrung' => $prop_tmp['tum_lehrerfahrung'] == 1 ? 'Yes' : 'No',
        'nachname' => $prop_tmp['dozent_name'],
        'email' => $prop_tmp['dozent_mail'],
        'contact_mail' => $prop_tmp['username'] . '@mytum.de',
        'antragsteller' => $prop_tmp['lastname'] . ', ' . $prop_tmp['firstname'],

    ];
    return $la;
}
function transform_renewal_la(array $prop_tmp): array
{
    global $config, $round_sorted, $get_round, $round;
    $lehrauftrag_renewal = handle_general_data($prop_tmp);
    $lehrauftrag_renewal['round_name']			        = $round[$prop_tmp['round_id']];
    $lehrauftrag_renewal['type'] = 'Renewal';
    $lehrauftrag_renewal['official_id']				= $config['school'].'-LA-Renewal-'.$round_sorted[$get_round].'-'.$prop_tmp['official_id'];
    $lehrauftrag_renewal['dozent_id']			        = $prop_tmp['dozent_id'];//
    $lehrauftrag_renewal['vlg_formal_approved']		= $prop_tmp['vlg_formal_approved'];
    $lehrauftrag_renewal['vlg_sc_approved']		    = $prop_tmp['vlg_sc_approved'];
    $lehrauftrag_renewal['vlg_genehmigt']				= $prop_tmp['vlg_genehmigt'];
    $lehrauftrag_renewal['veranstaltung']				= $prop_tmp['veranstaltung'];
    $lehrauftrag_renewal['teilnehmer']					= $prop_tmp['teilnehmer'];
    $lehrauftrag_renewal['prueffaelle']				= $prop_tmp['prueffaelle'];
    $lehrauftrag_renewal['additional_data']     		= $prop_tmp['file_additionaldata'];
    return $lehrauftrag_renewal;
}


//for filtering of not renewal la
$lehrauftrag_new = [];
function transform_new_la(array $prop_tmp): array
{
    global $config, $round_sorted, $get_round, $round;
    $lehrauftrag_new = handle_general_data($prop_tmp);
    $lehrauftrag_new['type'] = 'New';
    $lehrauftrag_new['round_name']			        = $prop_tmp['round_id'] == null ? 'None' : $round[$prop_tmp['round_id']];
    $lehrauftrag_new['official_id']				= $config['school'].'-LA-New-'.$round_sorted[$get_round].'-'.$prop_tmp['official_id'];
    $lehrauftrag_new['teilnehmer']					= 0;
    $lehrauftrag_new['prueffaelle']				= 0;
    return $lehrauftrag_new;
}
$la_all = [];
foreach ($lehrauftrag_new as $la_new_id => $new_element) {
    $la_all[] = $new_element;
    foreach ($lehrauftrag_renewal as $renewal_element) {
        if ($renewal_element['dozent_id'] == $la_new_id) {
            $la_all[] = $renewal_element;
        }
    }
}
if ($start_export) {
    $export_fields = explode(',', (string) $request['post']['export_fields']);
    $file_type = $request['post']['file_type']; // all, renewal, new

    $field_to_column = ['Status' =>  'status', 'Lehrstuhl' => 'lehrstuhl', 'Department' => 'department', 'Anrede' => 'anrede', 'Titel' => 'titel', 'Vorname' => 'vorname', 'Nachname' => 'nachname', 'Email' => 'email', 'Vorlesung' => 'veranstaltung', 'Studiengang' => 'studiengang', 'LV-Art' => 'vl_type', 'LV-Typ' => 'vl_art', 'Dauer' => 'dauer_h', 'Fachsemester' => 'fachsemester', 'Semester' => 'semester', 'Besoldung' => 'besoldet', 'Finanzierung' => 'finanzierung', 'Blockveranstaltung' => 'block', 'Antragsteller' => 'antragsteller', 'Modul Nummer' => 'modul_nr', 'LV Nummer' => 'tumonlinelv', 'Antragsteller Mail' =>  'contact_mail', 'Round' => 'round_name', 'TUM Lehrerfahrung' => 'tum_lehrerfahrung'];
    if ($file_type == 'renewal' || $file_type == 'all') {
        $field_to_column['Teilnehmer'] = 'teilnehmer';
        $field_to_column['Prüffälle'] = 'prueffaelle';
    }
    if ($file_type == 'all') {
        $excel_query = $query_all;
    } elseif ($file_type == 'new') {
        $excel_query = $query_new;
    } else {
        $excel_query = $query_renewal;
    }
    $excel_data = $db->query($excel_query);
    if ($excel_data->num_rows >= 1000) {
        $columns = ['Official id' => 'official_id', 'ID' => 'id'] + (array_intersect_key($field_to_column, array_flip($export_fields)));
        export_csv(
            filename: 'lehrauftraege_'.$file_type.'_'.$round_sorted[$get_round],
            columns: array_flip($columns),
            data: $excel_data,
            mapper: function ($data) use ($file_type) {
                if (isset($la['dozent_id'])) {
                    $la = transform_renewal_la($data);
                } else {
                    $la = transform_new_la($data);
                }
                $la['status'] = vars(determineStatus($la, $file_type)->value);
                return $la;
            }
        );
    }
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $spreadsheet->getProperties()->setCreator("Alex Braun")
        ->setLastModifiedBy($config['title'])
        ->setTitle("Lehraufträge ".$round_sorted[$get_round])
        ->setSubject("Lehraufträge ".$round_sorted[$get_round])
        ->setDescription("Exportierte Lehraufträge aus dem '".$config['school']."' Portal.")
        ->setKeywords("lehrauftrag, extern, '".$config['school']."', ".$round_sorted[$get_round])
        ->setCategory($config['title']);

    $spreadsheet->setActiveSheetIndex(0);
    $column = 'B';
    $spreadsheet->getActiveSheet()
        ->setCellValue('A1', '#')
        ->setCellValue('B1', 'Type');
    foreach ($export_fields as $field) {
        if (isset($field_to_column[$field])) {
            $spreadsheet->getActiveSheet()->setCellValue(++$column .'1', $field);
        }
    }
    $spreadsheet->getActiveSheet()->getStyle('A1:'.$column.'1')->applyFromArray(
        ['fill' => [
            'fillType' => Fill::FILL_SOLID,
            'color' => ['argb' => 'EDEDED'],
        ],
            'borders' => [
                'bottom' => ['borderStyle' => Border::BORDER_MEDIUM]
            ],
        ]
    );
    $spreadsheet->getActiveSheet()->getStyle('A1:'.$column.'1')->getFont()->setBold(true);
    $spreadsheet->getActiveSheet()->setTitle($round_sorted[$get_round]);
    $i = 2;

    //renewal
    //  $done_rows = 0;
    //    $chunk = 1000;
    //   do {
    //      $offset = $done_rows;
    //$excel_data = $db->query($excel_query  . " LIMIT " . $chunk . " OFFSET " . $offset);

    while ($data = $excel_data->fetch_assoc()) {
        /*    if ($file_type == 'renewal') {
                if ((int)$data['vlg_genehmigt'] == 0 && (int)$data['vlg_sc_approved'] == 0 && (int)$data['vlg_formal_approved'] == 0) {
                    $status = vars('renewed_upcoming');
                } elseif ((int)$data['vlg_genehmigt'] == 0 && (int)$data['vlg_sc_approved'] == 0 && (int)$data['vlg_formal_approved'] == 1) {
                    $status = vars('renewed_formal');
                } elseif ((int)$data['vlg_genehmigt'] == 0 && (int)$data['vlg_sc_approved'] == 1 && (int)$data['vlg_formal_approved'] == 1) {
                    $status = vars('renewed_sc');
                } elseif ((int)$data['vlg_genehmigt'] == -1) {
                    $status = vars('renewed_rejected');
                } elseif ((int)$data['vlg_genehmigt'] == 1) {
                    $status = vars('renewed_approved_2');
                }

            } else {
                if ((int)$data['completed'] == 0 && (int)$data['genehmigt'] == 0 && (int)$data['sc_approved'] == 0 && (int)$data['formal_approved'] == 0) {
                    $status = vars('handed_in');
                } elseif ((int)$data['completed'] == 1 && (int)$data['genehmigt'] == 0 && (int)$data['sc_approved'] == 0 && (int)$data['formal_approved'] == 0) {
                    $status = vars('upcoming');
                } elseif ((int)$data['completed'] == 1 && (int)$data['genehmigt'] == 0 && (int)$data['sc_approved'] == 0 && (int)$data['formal_approved'] == 1) {
                    $status = vars('formal_approve');
                } elseif ((int)$data['completed'] == 1 && (int)$data['genehmigt'] == 0 && (int)$data['sc_approved'] == 1 && (int)$data['formal_approved'] == 1) {
                    $status = vars('sc_approve');
                } elseif ((int)$data['completed'] == 1 && (int)$data['genehmigt'] == 1) {
                    $status = vars('approved_2');
                } elseif ((int)$data['genehmigt'] == -1) {
                    $status = vars('rejected');
                }
            }*/

        if (isset($data['dozent_id'])) {
            $la = transform_renewal_la($data);
        } else {
            $la = transform_new_la($data);
        }
        // $la['status'] = $status;
        $la['status'] = vars(determineStatus($la, $file_type)->value);
        $spreadsheet->getActiveSheet()
            ->setCellValue('A' . $i, $la['official_id'])
            ->setCellValue('B' . $i, $la['type']);
        $column = 'B';
        foreach ($export_fields as $field) {
            $spreadsheet->getActiveSheet()->setCellValue(
                ++$column . $i,
                htmlspecialchars_decode((string)$la[$field_to_column[$field]])
            );
            $spreadsheet->getActiveSheet()->getStyle($column . $i)->getAlignment()->setWrapText(true); // wrap vertically cell with few lines
            $spreadsheet->getActiveSheet()->getStyle($column . $i)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER); //vertical
            $spreadsheet->getActiveSheet()->getColumnDimension($column)->setAutoSize(true); //horizontal style
        }
        $i++;
    }
    // $done_rows += $excel_data->num_rows;
    //  } while ($excel_data->num_rows == $chunk);
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment;filename="lehrauftraege_'.$file_type.'_'.$round_sorted[$get_round].'.xlsx"');
    header('Cache-Control: max-age=0');
    $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');
    $writer->save('php://output');
    exit();
}

if (isset($request['get']['action'])) {
    function printSelect($options, $id, $urlparam, $size, $allowAll = null, $add_classes = ''): void
    {
        global $request;
        //save old params for link and into session to display on dropdown
        $oldparam = '';
        foreach ($request['get'] as $key => $value) {
            $request['sess'][$key] = $request['get'][$key];
            if ($key === $urlparam || $key === 'lg') {
                continue;
            }
            $oldparam .= $key . '=' . urlencode((string) $value) . '&';
        }
        echo '<div class="col-sm-'.$size.'">';
        echo '<select id="'.$id.'" name="'.$id.'" class="form-select input-sm '.$add_classes.'" onchange="window.location.href=\'?' . $oldparam . $urlparam.'=\' + this.options[this.selectedIndex].value">';
        if ($allowAll) {
            echo '<option value="0">'.$allowAll.'</option>';
        }
        foreach ($options as $key => $title) {
            if (!$allowAll || $key != 0) {
                echo '<option value="'.$key .'"';
                if (isset($request['sess'][$id]) and $request['sess'][$id] == $key) {
                    echo ' selected';
                }
                echo '>'.$title.'</option>';
            }
        }
        echo '</select>';
        echo '</div>';
    }

    $config['js'] = '<link href="'.$url.'css/select2.min.css" rel="stylesheet" />
							<link href="'.$url.'css/select2-bootstrap.css" rel="stylesheet" />
							<script src="'.$url.'js/select2.min.js"></script>
							<script> $(document).ready(function() {
								$(".select_searchable").select2();
								theme: "bootstrap"
								updateHiddenInput();
                                $("#toggle-fields").click(function(){
                                    let anyChecked = $("#fields-container input[type=checkbox]:checked").length > 0;
                                    $("#fields-container input[type=checkbox]").prop("checked", !anyChecked);
                                    updateHiddenInput();
                                    changeClass($("input[type=checkbox]:checked").length);
                                })
								});
								function updateHiddenInput(){
                                    let selectedValues = $("input[type=checkbox]:checked").map(function(){
                                        return this.value;
                                        }).get();
								    $("input[name=\'export_fields\']").val(selectedValues.join(","));
                                    changeClass(selectedValues.length)
                                }
                                 function changeClass(anyChecked){
                                   var $span =  $("#check-icon");
                                   if(anyChecked > 0){
                                        $span.removeClass("glyphicon-unchecked").addClass("glyphicon-check");
                                   } else{
                                        $span.removeClass("glyphicon-check").addClass("glyphicon-unchecked");
                                   }
                                }
                                $("input[type=checkbox]").change(function(){updateHiddenInput();});
							</script>';
    require_once($url_ftp.'templates/top.php');
    //export in excel for all, new, renewal LA
    if ($request['get']['action'] >= 1 and $request['get']['action'] <= 3) {
        echo content(25);
        switch ($request['get']['action']) {
            case 1:
                echo content(26);
                $file_type = 'all'; // for form below
                break;//all
            case 2:
                echo content(30);
                $file_type = 'new';
                break;//new
            case 3:
                echo content(27);
                $file_type = 'renewal';
                break;//renewal
        }

        $common_fields = ['Round', 'Status', 'Lehrstuhl', 'Department', 'Anrede', 'Titel', 'Vorname', 'Nachname', 'Email', 'Vorlesung', 'Studiengang', 'LV-Art', 'LV-Typ', 'Dauer',  'Fachsemester', 'Semester', 'Besoldung', 'Finanzierung','Antragsteller', 'Antragsteller Mail', 'Blockveranstaltung', 'Modul Nummer', 'LV Nummer',  'TUM Lehrerfahrung'];
        if ($request['get']['action'] == 3 or $request['get']['action'] == 1) {//renewal
            $common_fields[] = 'Teilnehmer';
            $common_fields[] = 'Prüffälle';
        }
        /* SWITCH ANTRAGSRUNDE */
        echo '<div style="display: flex; align-items: center; justify-content: center; padding: 10px; gap:10px;">';
        echo '<label for="r" class="control-label"">'.vars('display_round').':</label>';
        if ($request['get']['action'] == '2') {
            printSelect($round_la, 'r', 'r', 3, vars('all_rounds'));
        } elseif ($request['get']['action'] == '1') {
            printSelect($round_all, 'r', 'r', 3, vars('all_rounds'));
        } else {
            printSelect($round, 'r', 'r', 3, vars('all_rounds'));
        }

        echo '</div>';
        //columns in excel
        echo content(29);
        echo '<button class="btn btn-primary my-3" type="default" id="toggle-fields">
                        <span id="check-icon" class="glyphicon glyphicon-unchecked" aria-hidden="true"></span>
              </button>';
        echo '<div style="display: flex; flex-wrap: wrap;" id="fields-container">';
        foreach ($common_fields as $field) {
            echo '<div class="form-check" style="flex: 0 0 20%; align-self: center; margin-top: auto">
                    <input name="fields[]" type="checkbox" id="'.$field.'" class="form-check-input" checked value="'.$field.'">
                    <label class="form-check-label" for="'.$field.'">'.$field.'</label>
                  </div>';
        }
        echo '</div>';
        echo '<div style="margin-top: 25px; display: flex; align-items: center; justify-items: center; gap: 10px;">';
        echo '<form class="form-horizontal" action="'.$url_lang.$file_url.'" method="post" name="export">';
        echo '<input type="hidden" name="init_export" value="true" />';

        echo '<input type="hidden" name="file_type" value="'.$file_type.'" />';
        echo '<input type="hidden" name="r" value="'.$get_round.'" />';
        echo '<div style="display: flex; align-items: center; justify-items: center; gap: 10px;">';
        echo '<button type="submit" class="btn btn-primary"><span class="glyphicon glyphicon-save-file" aria-hidden="true"></span> '.vars("export").'</button>';
        echo '</div>';
        echo '<input type="hidden" name="export_fields" value="">';
        echo '</form>';
        echo '<a class="btn btn-secondary" href =  "' . $url_lang . $file_url .'">' .vars('back'). '</a>';
        echo '</div>';
    }
    //export of document - downloading of pdf and zip, filter panel
    if ($request['get']['action'] == 4) {

        echo content(25);
        echo content(28);
        echo '<div style="display: flex; align-items: center; justify-content: center; padding: 10px; gap:10px;">';
        echo '<label for="r" class="control-label"">'.vars('display_round').':</label>';
        printSelect($round, 'r', 'r', 3, vars('all_rounds'), 'select_searchable');
        echo '</div>';

        echo '<div class="card my-3 px-0">';
        echo '<div class="card-header">Filter</div>';
        echo '<div class="card-body">';
        echo '<div class="row">';
        printSelect($la_types, 'la_type', 'la_type', 4);
        printSelect($department, 'department_id', 'department_id', 4, null, 'select_searchable');
        printSelect($lst_short, 'lehrstuhl_id', 'lehrstuhl_id', 4, null, 'select_searchable');
        echo '</div>';
        echo '<div class="row" style="margin-top: 15px;">';
        printSelect($vl_type, 'vl_type_id', 'vl_type_id', 4);
        printSelect($vl_art, 'vl_art_id', 'vl_art_id', 4);
        printSelect($besoldet, 'besoldet_id', 'besoldet_id', 4);
        echo '</div>';
        echo '</div>';
        echo '</div>';
        if (isset($_SESSION['la_type'])) {
            switch ($_SESSION['la_type']) {
                case 1: $type = 'All';
                    $data_query = $query_all;
                    break;
                case 2: $type = 'New';
                    $data_query = $query_new;
                    break;
                case 3: $type = 'Renewal';
                    $data_query = $query_renewal;
                    break;
            }
        } else {
            $type = 'All';
            $data_query = $query_all;
        }

        echo '<table class="table table-striped">';
        echo '<br>';
        echo '<thead><tr><th>#</th><th>'.vars('veranstaltung').'</th><th>'.vars('dozent').'</th>';
        if ($type == 'Renewal') {
            echo '<th>'.vars('personalbogen').'</th><th>'.vars('addtional_data').'</th>';
        } else {
            echo '<th>'.vars('all_data').'</th>';
        }
        echo '<th>SWS</th><th>'.vars('participant').'</th></tr></thead>';
        echo '<tbody>';

        $table_data = addPaginationToTable(20, $data_query, $url_lang, $file_url, 'action=4');
        if ($table_data) {
            $table_data = transform_la_data($table_data);
            foreach ($table_data as $key => $data) {
                echo '<tr>';
                echo '<td>' . $data['official_id_short'] . '</td>';
                echo '<td><a href="' . $url_lang . 'Lehrauftraege/Verwaltung/Uebersicht/?details=' . $key . '">' . $data['veranstaltung'] . '</a></td>';
                echo '<td>' . $data['titel'] . ' ' . $data['vorname'] . ' ' . $data['nachname'] . '</td>';
                if ($table_data == 'Renewal') {
                    echo '<td><a href="' . $url_lang . 'Download/LA-renewal/?la_id=' . $data['official_id_short'] . '&dl=personal">Download</a></td>';
                    if (!empty($data['additional_data'])) {
                        echo '<td><a href="' . $url_lang . 'Download/LA-renewal/?la_id=' . $data['official_id_short'] . '&dl=additional">Download</a></td>';
                    } else {
                        echo '<td>'.vars('no_data').'</td>';
                    }
                } else {
                    //echo '<td></td>';
                    echo '<td><a href="' . $url_lang . 'Download/LA/?la_id=' . $data['official_id_short'] . '&file=all_files">Download all data</a></td>';
                }

                echo '<td>' . $data['dauer_h'] . '</td>';
                echo '<td>' . vars('participant') . ': ' . $data['teilnehmer'] . '<br />' . vars('test_cases') . ': ' . $data['prueffaelle'] . '</td>';
                echo '</tr>';
            }
        } else {
            echo  '<tr><td colspan="7">' . vars('no_las') . '</td></tr>';
        }
        echo '</tbody></table>';
        echo '<a class="btn btn-secondary" href =  "' . $url_lang . $file_url .'">' .vars('back'). '</a>';
        echo '</div>';
    }
    require_once($url_ftp. 'templates/bottom.php');
}

if (!isset($request['get']['action'])) {
    require_once($url_ftp . 'templates/top.php');
    if (isset($request['sess']['la_roundselect'])) {
        unset($_SESSION['la_roundselect']);
    }
    echo content(25);
    echo '<h3>' . vars('pls_select') . '</h3>';
    echo '<div class="row" style="display: flex; flex-direction: column; width:35%; gap: 1em;" >';
    echo '<a class="btn btn-primary"  href="' . $url_lang . $file_url . '?action=1&">' . vars('export_la_all') . '</a>';
    echo '<a class="btn btn-primary"  href="' . $url_lang . $file_url . '?action=2&">' . vars('export_la_new') . '</a>';
    echo '<a class="btn btn-primary"  href="' . $url_lang . $file_url . '?action=3&">' . vars('export_la_renewal') . '</a>';
    echo '<a class="btn btn-primary"  href="' . $url_lang . $file_url . '?action=4&">' . vars('export_la_docs') . '</a>';
    echo '</div>';

    require_once($url_ftp . 'templates/bottom.php');
}
