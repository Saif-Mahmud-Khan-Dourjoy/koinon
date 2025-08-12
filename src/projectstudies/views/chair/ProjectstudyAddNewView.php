<?php

namespace koinon\projectstudies\views\chair;

use DateInput;
use DateMalformedStringException;
use DateTime;
use FormField;
use koinon\models\common\cooperation\CompanyOperate;
use koinon\models\common\cooperation\CompanyType;
use koinon\models\common\duration\Duration;
use koinon\models\common\Location;
use koinon\models\common\user\User;
use koinon\projectstudies\controllers\ProjectstudiesChairController;
use koinon\projectstudies\models\ProjectstudyConfiguration;
use PolyForm;
use Radio;
use Select;
use TextArea;

/**
 * @phpstan-type StudentStep1 array{firstname: string, lastname: string, mail: string, configurations: array<ProjectstudyConfiguration>}
 * @phpstan-type StudentStep2 array{firstname: string, lastname: string, mail: string, configuration: ProjectstudyConfiguration}
 */
class ProjectstudyAddNewView
{
    /**
     * @param PolyForm $form
     * @return array<int, StudentStep1>
     */
    public static function renderStep1(PolyForm $form): array
    {
        global $base_url;
        echo '<h2>' . vars('projekt_melden') . '</h2>';
        echo '<p>' . vars('projectstudy_first_step') . '</p>';

        /** @var array<int, array{firstname: string, lastname: string, mail: string, configurations: array<ProjectstudyConfiguration>}> $students */
        $students = [];

        $validate_students = function ($data) use (&$students) {
            $error = [];
            $matrikel = explode(PHP_EOL, str_replace(["\r\n", "\\n"], PHP_EOL, $data));
            foreach ($matrikel as $mat) {
                if (strlen($mat) == 0) {
                    continue;
                }
                if (strlen((string)(int)$mat) != 7) {
                    $error[] = sprintf(vars('invalid_matriculation'), trim($mat));
                    continue;
                }
                if (array_key_exists($mat, $students)) {
                    $error[] = sprintf(vars('student_already_present'), $mat);
                    continue;
                }
                $student_found = get_data_by_matriculation($mat);
                if (!$student_found) {
                    $error[] = sprintf(vars('student_not_found'), $mat);
                    continue;
                }
                # check for matriculated studies
                /** @var ProjectstudyConfiguration[] $available_configurations */
                $available_configurations = [];
                if ($student_found['studies']['count'] > 0) {
                    for ($i = 0; $i < $student_found['studies']['count']; $i++) {
                        $this_study = explode('$', (string)$student_found['studies'][$i]);
                        $this_studiengang = explode('!', $this_study[2]);
                        $projectstudy_types = array_filter(
                            ProjectstudyConfiguration::all(),
                            fn (ProjectstudyConfiguration $configuration) => (
                                $configuration->studiengang->kennzahl == (int)$this_studiengang[2] &&
                                $configuration->abschluss->abschlussid == (int)$this_study[0]
                            )
                        );
                        foreach ($projectstudy_types as $projectstudy_type) {
                            $available_configurations[] = $projectstudy_type;
                        }
                    }
                }
                if (count($available_configurations) < 1) {
                    $error[] = sprintf(vars('student_found_no_ps'), $student_found['matrikel']) . '<br/>';
                } else {
                    $students[(int)$student_found['matrikel']] = [
                        'firstname' => $student_found['firstname'],
                        'lastname' => $student_found['lastname'],
                        'mail' => $student_found['mail'],
                        'configurations' => $available_configurations,
                    ];
                }
            }
            if (count($students) > 5) {
                return vars('5_matrikel_max');
            }
            if (count($error) > 0) {
                return join("<br/>", $error);
            }
            return 0;
        };

        $form->add((new TextArea('matrikel'))->setValidation($validate_students)->setHelpText(vars('matriculation_line')));

        $form->transact(vars('continue'), $base_url);
        return $students;
    }

    /**
     * @param PolyForm $form
     * @param array<int,StudentStep1> $students
     * @return array{available_examiner_counts: int[], students: array<int, StudentStep2>}
     */
    public static function renderStep2(PolyForm $form, array $students): array
    {
        /**
         * @var array<int, StudentStep2> $new_students
         */
        $new_students = [];
        $available_examiner_counts = [0, 1, 2];

        foreach ($students as $matrikel => $student) {
            $validate_projectstudy_studiengang = function ($type) use ($students, $matrikel, &$available_examiner_counts, $student, &$new_students) {
                global $request;
                $selected_configuration = ProjectstudyConfiguration::all()[$type];
                if (!$selected_configuration->allow_multiple && $selected_configuration->hasStudentParticipated($matrikel)) {
                    return vars('ps_studiengang_bereits');
                }
                $available_examiner_counts = array_filter($available_examiner_counts, fn (int $count) => in_array($count, $selected_configuration->examiner_required->compatible_counts()));

                if ($matrikel == array_key_last($students) && count($available_examiner_counts) == 0) {
                    $infos = [];
                    foreach ($students as $matrikel => $student) {
                        $selected_configuration = ProjectstudyConfiguration::all()[$request['db']['type_' . $matrikel]] ?? null;
                        if (!isset($selected_configuration)) {
                            continue;
                        }
                        $infos[] = '- ' . $selected_configuration->toString() . ': ' . $selected_configuration->examiner_required->toString();
                    }
                    return vars('incompatible_examiner_requirements') . join('<br/>', $infos);
                }
                $new_students[$matrikel] = [
                    'matrikel' => $matrikel,
                    'firstname' => $student['firstname'],
                    'lastname' => $student['lastname'],
                    'mail' => $student['mail'],
                    'configuration' => $selected_configuration,
                ];
                return 0;
            };
            $form->input_fixed('student', $student['lastname'] . ', ' . $student['firstname'] . ' (' . $matrikel . ')');

            $configuration_options = [];
            /** @var ProjectstudyConfiguration $configuration */
            foreach ($student['configurations'] as $configuration) {
                if (count($students) > 1 && !$configuration->team) {
                    continue;
                }
                $configuration_options[$configuration->id] = $configuration->toString();
            }

            $form->add((new Select(
                'type_' . $matrikel,
                $configuration_options,
                count($configuration_options) > 1
            ))
                ->setTitle(vars('type'))
                ->setValidation($validate_projectstudy_studiengang));
        }
        /**
         * @var array<int, StudentStep2> $new_students
         */
        return ['students' => $new_students, 'available_examiner_counts' => $available_examiner_counts];
    }

    /**
     * @param PolyForm $form
     * @param array<int, StudentStep2> $students
     * @param int[] $available_examiner_counts
     * @return array{betreuer_1: ?User, betreuer_2: ?User, pruefer_1: ?User, pruefer_2: ?User, date_beginn: ?DateTime, date_due: ?DateTime}
     */
    public static function renderStep3(PolyForm $form, array $students, array $available_examiner_counts): array
    {
        /** @var array{betreuer_1: ?User, betreuer_2: ?User, pruefer_1: ?User, pruefer_2: ?User} $results */
        $results = [];
        $validate_betreuer = function ($email, $name) use (&$results) {
            $betreuer_credentials = get_tum_credentials($email);
            if (!$betreuer_credentials) {
                return vars('valid_mail');
            }
            $results[$name] = User::byUsername($betreuer_credentials['id']);
            return 0;
        };

        global $userdata, $db, $base_url, $config, $request;
        echo '<h2>' . vars('projekt_melden') . '</h2>';
        echo '<h3>' . vars('projectstudy') . '</h3>';
        $form->add((new FormField('title_temp')));
        $form->input_fixed(vars('anmelder'), $userdata['lastname'] . ', ' . $userdata['firstname']);

        $form->add((new FormField('betreuer_1'))->setValidation($validate_betreuer)->setHelpText(vars('email_tum')));
        $form->add((new FormField('betreuer_2'))->setValidation($validate_betreuer)->setHelpText(vars('email_tum'))->setRequired(false)->setInputAddon(vars('optional')));

        $configurations = array_unique(array_map(/**
         * @param StudentStep2 $student
         * @return int
         */ fn (array $student) => $student['configuration']->studiengang->id, $students));
        $pruefer_data = $db->query("SELECT u.username, u.firstname, u.lastname FROM lehre__pruefberechtigte p JOIN user u ON u.id = p.user_id WHERE studiengang_id IN (" . join(",", $configurations) . ") GROUP BY u.id HAVING COUNT(DISTINCT p.studiengang_id) = " . count($configurations));
        $examiner_choices = [];
        while ($pruefer = $pruefer_data->fetch_assoc()) {
            $examiner_choices[$pruefer['username']] = $pruefer['firstname'] . ' ' . $pruefer['lastname'];
        }

        $validate_examiner_1 = function (string $data) use (&$results) {
            $results['pruefer_1'] = User::byUsername($data);
            return 0;
        };
        $validate_examiner_2 = function (string $data) use (&$results) {
            if ($data == $results['pruefer_1']?->username) {
                return vars('same_examiner');
            }
            $results['pruefer_2'] = User::byUsername($data);
            return 0;
        };
        if (in_array(1, $available_examiner_counts) || in_array(2, $available_examiner_counts)) {
            echo '<h3>' . vars('examiner') . '</h3>';
            if (in_array(0, $available_examiner_counts)) {
                $form->add((new Select("pruefer_1", $examiner_choices, hasNoneOption: true, searchbar: true))->setValidation($validate_examiner_1)->setRequired(false)->setInputAddon(vars('optional')));
            } else {
                $form->add((new Select("pruefer_1", $examiner_choices, hasNoneOption: true, searchbar: true))->setValidation($validate_examiner_1));
            }
        }
        if (in_array(2, $available_examiner_counts)) {
            if (in_array(0, $available_examiner_counts) || in_array(1, $available_examiner_counts)) {
                $form->add((new Select("pruefer_2", $examiner_choices, hasNoneOption: true, searchbar: true))->setValidation($validate_examiner_2)->setRequired(false)->setInputAddon(vars('optional')));
            } else {
                $form->add((new Select("pruefer_2", $examiner_choices, hasNoneOption: true, searchbar: true))->setValidation($validate_examiner_2));
            }
        }
        if (in_array(1, $available_examiner_counts) || in_array(2, $available_examiner_counts)) {
            echo '<p>' . vars('examiner_informed') . '</p>';
        }

        echo '<h3>' . vars('organiz') . '</h3>';
        $validate_begin = function ($text) {
            $date_beginn = valid_date($text);
            $date_limit_validation_past = new DateTime('2 month ago');
            $date_limit_validation_future = new DateTime('+ 2 weeks');
            if (!$date_beginn or $date_beginn <= $date_limit_validation_past or $date_beginn >= $date_limit_validation_future) {
                return 1;
            }
            return 0;
        };

        /** @var Duration[] $durations */
        $durations = array_unique(array_filter(array_map(/**
         * @param StudentStep2 $student
         * @return Duration
         */ fn (array $student) => $student['configuration']->duration, array_values($students))), SORT_REGULAR);

        /** @var Location[] $locations */
        $locations = array_unique(array_filter(array_map(/**
         * @param StudentStep2 $student
         * @return Location
         */ fn (array $student) => $student['configuration']->location, array_values($students))), SORT_REGULAR);
        $date_beginn = valid_date($request['db']['date_beginn'] ?? '') ?: null;
        if (count($durations) != 1) {
            $validate_end = function (string $text) use ($date_beginn) {
                $date_due = valid_date($text);
                if (!$date_due or $date_due <= $date_beginn) {
                    return 1;
                }
                return 0;
            };
            // some conflict appeared when choosing the end date or there is no duration selected, just let the user decide the due date
            $form->add((new DateInput('date_beginn'))->setValidation($validate_begin));

            $form->add((new DateInput('date_due'))->setValidation($validate_end)->setRequired(false));
            $date_due = valid_date($request['db']['date_due'] ?? '') ?: null;
        } else {
            $duration = array_values($durations)[0];

            try {
                $date_due = ProjectstudiesChairController::applyDueDate($date_beginn ?? new DateTime('now'), $duration, $locations);
            } catch (DateMalformedStringException) {
                $date_due = null;
            }

            $locations_parameter = join(",", array_map(/**
             * @param Location $location
             * @return string
             */ fn (Location $location) => $location->value, $locations));
            $config['js'] .= "<script>
                function updateDueDate() {
                    const start_date = document.getElementById('date_beginn').value;
                    const xmlHttp = new XMLHttpRequest();
                    xmlHttp.responseType = 'text';
                    xmlHttp.onreadystatechange = function() {
                        if (xmlHttp.readyState === 4 && xmlHttp.status === 200 && xmlHttp.response && xmlHttp.response.length <= 12) {
                            document.getElementsByName('date_due')[0].previousElementSibling.children[1].children[0].children[0].innerText = xmlHttp.response;
                        }
                    }
                    xmlHttp.open('GET', '" . $base_url . "Update-Due-Date?date=' + start_date + '&locations=" . $locations_parameter .
                "&unit=" . $duration->unit->value . "&value=" . $duration->duration . "', true);
                    xmlHttp.send(null);
                }</script>";
            $form->add((new DateInput('date_beginn', onchange: "updateDueDate()"))->setValidation($validate_begin));
            $form->input_fixed('date_due', $date_due?->format('d.m.Y') ?? 'N/A');
        }

        echo '<h3>' . vars('coop_p') . '</h3>';

        $validate_max_length = function ($data) {
            if (strlen((string)$data) > 255) {
                return vars('too_long_max_255');
            }
            return 0;
        };
        $form->optional_section('comp_coll', [
            (new TextArea('comp_name'))->setValidation($validate_max_length),
            new Radio('comp_op', CompanyOperate::selections()),
            new Radio('comp_type', CompanyType::selections()),
        ]);

        echo '<h3>' . vars('coop_p_ext') . '</h3>';
        $valid_email = function ($data) {
            if (!filter_var($data, FILTER_VALIDATE_EMAIL)) {
                return vars('enter_valid_email');
            } else {
                return 0;
            }
        };
        $form->optional_section('ext_uni', [
            (new TextArea('ext_uni_name'))->setValidation($validate_max_length),
            (new FormField('ext_sup_name'))->setValidation($validate_max_length),
            (new FormField('ext_sup_mail'))->setValidation($valid_email)->setRequired(false)
        ]);

        echo '<p>' . vars('supervisor_confirmation') . '</p>';
        $declarations = array_unique(array_filter(array_map(/**
         * @param StudentStep2 $student
         * @return ?string
         */ fn (array $student) => $student['configuration']->anmelder_declaration, array_values($students))));
        foreach ($declarations as $declaration) {
            echo '<p>' . $declaration . '</p>';
        }

        $form->transact(vars('melden'), $base_url);
        return [
            'betreuer_1' => $results['betreuer_1'] ?? null,
            'betreuer_2' => $results['betreuer_2'] ?? null,
            'pruefer_1' => $results['pruefer_1'] ?? null,
            'pruefer_2' => $results['pruefer_2'] ?? null,
            'date_beginn' => $date_beginn,
            'date_due' => $date_due ?? null,
        ];
    }
}
