<?php

namespace koinon\lehrauftraege\controllers;

use Exception;
use koinon\lehrauftraege\enums\LaStatus;
use koinon\lehrauftraege\enums\LaVlTypes;
use koinon\lehrauftraege\models\LehrauftraegeModel;
use koinon\lehrauftraege\views\LehrauftraegeLehrbeauftragteuebersichtView;
use PolyForm;

class LehrauftraegeLehrbeauftragteuebersichtController
{
    /**
     * @var array<int, string>
     */
    private readonly array $public_sector_status;

    /**
     * @var array<int, string>
     */
    private readonly array $workload_adjusted;

    /**
     * @var array<int|string, string>
     */
    private readonly array $funding_organization_options;

    /**
     * @var array<int|string, string>
     */
    private readonly array $vl_art_options;

    /**
     * @var array<int|string, string>
     */
    private readonly array $besoldet_options;

    /**
     * @var array<int|string, string>
     */
    private readonly array $yesno_options;

    /**
     * @var array<int|string, string>
     */
    private readonly array $anrede_options;

    /**
     * @var array<int|string, string>
     */
    private readonly array $vl_type_options;

    /**
     * @var array<int|string, string>
     */
    private readonly array $la_status;

    /**
     * External lecturer / dozent information of the logged-in user.
     * @var array<string, mixed>
     */
    private array $dozent = [];

    public function __construct(
        protected LehrauftraegeLehrbeauftragteuebersichtView $view,
        protected LehrauftraegeModel $model,
        /** @var array<string, mixed> */
        protected array &$request,
        protected string $url_lang,
        protected string $file_url,
        protected string $url_ftp,
        /** @var array<string, mixed> */
        protected array $userdata,
        /** @var array<string, mixed> */
        protected array $config
    ) {
        $this->vl_type_options = LaVlTypes::selections();
        $this->la_status = LaStatus::selections_new();
        $this->yesno_options = [-1 => vars('preselect_option'), 1 => vars('yes'), 2 => vars('no')];
        $this->funding_organization_options = [0 => vars('preselect_option'), 1 => vars('chair'), 2 => vars('school'), 3 => vars('tum_field'), 4 => vars('Hybrid')];
        $this->vl_art_options = [-1 => vars('preselect_option'), 1 => vars('compulsory'), 2 => vars('elective_comp'), 3 => vars('elective'), 4 => vars('others')];
        $this->besoldet_options = [-1 => vars('preselect_option'), 1 => vars('paid'), 2 => vars('unpaid')];
        $this->anrede_options = [null => "", -1 => vars('preselect_option'), 0 => vars('gender_not_defined'), 1 => vars('gender_male'), 2 => vars('gender_female')];
        $this->public_sector_status = [0 => vars('unemployed'), 1 => vars('employed')];
        $this->workload_adjusted = [0 => vars('no'), 1 => vars('yes')];
    }

    public function handleRequest(string $action = 'default', int $id = -1): void
    {
        $username = (string)($this->userdata['username'] ?? '');
        $external = function_exists('isUserExternalDozent') ? isUserExternalDozent($username) : null;

        if (!is_array($external)) {
            $_SESSION['error'] = vars('lack_rights');
            redirect($this->url_lang);
            return;
        }
        $this->dozent = $external;

        switch ($action) {
            case 'lehrauftraege_lehrbeauftragteuebersicht_edit_profile':
                $this->editProfile();
                break;

            case 'lehrauftraege_lehrbeauftragteuebersicht_edit_semester_data':
                $this->editSemesterData();
                break;

            case 'lehrauftraege_lehrbeauftragteuebersicht':
                $this->main();
                break;

            case 'lehrauftraege_lehrbeauftragteuebersicht_Ansicht':
                $db = $this->request['db'] ?? [];
                $dbId = isset($db['id']) ? (int)$db['id'] : -1;
                $this->filtertabsdetails($dbId);
                break;

            default:
                $this->main();
        }
    }

    public function main(): void
    {
        global $time;
        $showOptions = ["applications", "current", "archive"];

        /** @var string|null $sessShow */
        $sessShow = $this->request['sess']['show'] ?? null;
        $show = in_array($sessShow, $showOptions, true) ? (string)$sessShow : 'applications';

        /** @var string|null $getShow */
        $getShow = $this->request['get']['show'] ?? null;
        if (in_array($getShow, $showOptions, true)) {
            $show = (string)$getShow;
            $_SESSION['show'] = $show;
        }

        $dozentId = (int)($this->dozent['id'] ?? 0);
        $application_tabs = $this->model->getApplicationTabs($dozentId);
        $current_tabs = $this->model->getCurrentTabs($dozentId);
        $archive_tabs = $this->model->getArchiveTabs($dozentId);
        $active_rounds = $this->model->getAllActiveRounds();

        $this->view->main($show, $application_tabs, $current_tabs, $archive_tabs, $active_rounds, $this->la_status, (int)$time);
    }

    private function filtertabsdetails(int $id): void
    {
        $orgId = (int)($this->userdata['org'] ?? 0);
        if ($id > 0 && ($la = $this->model->getApplicationTabsDetails($id, $orgId))) {
            $all_files = $this->model->getFilesConfig();
            $this->view->filtertabsdetails(
                $la,
                $this->yesno_options + [0 => 'n/a'],
                $this->vl_art_options,
                $this->vl_type_options,
                $this->besoldet_options,
                $this->anrede_options,
                $this->funding_organization_options,
                $this->la_status,
                $all_files
            );
            return;
        }

        unset($_GET['show_details']);
        $_SESSION['error'] = vars('not_found');
        redirect($this->url_lang . $this->file_url);
    }

    /**
     * @throws Exception
     */
    private function editProfile(): void
    {
        $dozentId = (int)($this->dozent['id'] ?? 0);
        $dozenten = $this->model->getDozentById($dozentId) ?: [];

        $countries = $this->fetchCountries();

        $lang = basename($this->url_lang);
        $allCountries = $this->model->getCountries($lang);

        $currentCountries = $this->mapCcn3ToCountryNames(
            $this->model->getCurrentCitizenships($dozentId),
            $allCountries
        );
        $pastCountries = $this->mapCcn3ToCountryNames(
            $this->model->getFormerCitizenships($dozentId),
            $allCountries
        );

        $fields = [
            'dozent_country',
            'dozent_city',
            'dozent_zip',
            'dozent_street',
            'dozent_house_number',
            'dozent_phone_country_code',
            'dozent_phone_number',
            'no_iban',
            'dozent_account_number',
            'dozent_routing_number',
            'dozent_bank_name',
        ];

        foreach ($fields as $tmp_arr) {
            $this->request['post'][$tmp_arr] ??= (string)($dozenten[$tmp_arr] ?? '');
        }

        $this->request['post']['current_citizenships'] ??= $this->model->getCurrentCitizenships($dozentId);
        $this->request['post']['past_citizenship'] ??= $this->model->getFormerCitizenships($dozentId);

        $this->request['post']['dozent_iban'] ??= $this->decrypt((string)($dozenten['dozent_iban_encrypted'] ?? ''));
        $this->request['post']['dozent_bic'] ??= $this->decrypt((string)($dozenten['dozent_bic_encrypted'] ?? ''));
        $this->request['post']['dozent_tax_identification_number'] ??= $this->decrypt((string)($dozenten['dozent_tax_identification_number'] ?? ''));
        $this->request['post']['dozent_responsible_tax_office'] ??= $this->decrypt((string)($dozenten['dozent_responsible_tax_office'] ?? ''));

        $form = $this->view->editProfile($dozenten, $this->request, $countries, $allCountries, $currentCountries, $pastCountries);

        if ($form->isFilled()) {
            /** @var array<int, string> $submittedCountries */
            $submittedCountries = (array)($this->request['post']['current_citizenship'] ?? []);
            /** @var array<int, string> $submittedPastCountries */
            $submittedPastCountries = (array)($this->request['post']['past_citizenship'] ?? []);

            $ccn3List = $this->mapCountryNamesToCcn3($submittedCountries, $allCountries);
            $pastCcn3List = $this->mapCountryNamesToCcn3($submittedPastCountries, $allCountries);

            $this->request['post']['dozent_iban_encrypted'] = $this->encrypt((string)($this->request['post']['dozent_iban'] ?? ''));
            $this->request['post']['dozent_bic_encrypted'] = $this->encrypt((string)($this->request['post']['dozent_bic'] ?? ''));
            $this->request['post']['dozent_tax_identification_number'] = $this->encrypt((string)($this->request['post']['dozent_tax_identification_number'] ?? ''));
            $this->request['post']['dozent_responsible_tax_office'] = $this->encrypt((string)($this->request['post']['dozent_responsible_tax_office'] ?? ''));

            $this->request['post']['id'] = $dozentId;
            $this->request['post']['current_citizenships'] = $ccn3List;
            $this->request['post']['past_citizenship'] = $pastCcn3List;

            $this->model->saveCurrentCitizenships($dozentId, (array)($this->request['post']['current_citizenships'] ?? []));
            $this->model->saveFormerCitizenships($dozentId, (array)($this->request['post']['past_citizenship'] ?? []));
            $this->model->updateDozent($this->request['post']);

            $_SESSION['success'] = vars('success');
            redirect($this->url_lang . $this->file_url);
        }
    }

    /**
     * @throws Exception
     */
    private function encrypt(string $plaintext): string
    {
        $cipher = 'aes-256-cbc';
        $ivLength = openssl_cipher_iv_length($cipher);
        if ($ivLength === false || $ivLength <= 0) {
            throw new Exception('Invalid cipher IV length.');
        }

        $iv = random_bytes($ivLength);
        $ciphertext = openssl_encrypt($plaintext, $cipher, (string)($this->config['encryption_key'] ?? ''), 0, $iv);

        if ($ciphertext === false) {
            throw new Exception('Encryption failed.');
        }

        return base64_encode($iv . $ciphertext);
    }

    private function decrypt(string $cipherBase64): string
    {
        if ($cipherBase64 === '') {
            return '';
        }

        $cipher = 'aes-256-cbc';
        $cipherTextRaw = base64_decode($cipherBase64, true);

        if ($cipherTextRaw === false) {
            return '';
        }

        $ivLength = openssl_cipher_iv_length($cipher);
        if ($ivLength === false || $ivLength <= 0) {
            return '';
        }

        $iv = substr($cipherTextRaw, 0, $ivLength);
        $cipherText = substr($cipherTextRaw, $ivLength);

        $plain = openssl_decrypt($cipherText, $cipher, (string)($this->config['encryption_key'] ?? ''), 0, (string)$iv);

        return $plain === false ? '' : $plain;
    }

    /**
     * @return array<int, array{name:string,flag:string,phone_code:string}>
     */
    private function fetchCountries(): array
    {
        $ch = curl_init();
        if ($ch === false) {
            return [];
        }

        curl_setopt($ch, CURLOPT_URL, "https://restcountries.com/v3.1/all?fields=name,flags,idd");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        /** @var string|false $response */
        $response = curl_exec($ch);
        curl_close($ch);

        if ($response === false || $response === '') {
            return [];
        }

        /** @var array<int, array<string, mixed>>|null $json */
        $json = json_decode($response, true);
        if (!is_array($json)) {
            return [];
        }

        $options = [];
        foreach ($json as $country) {
            $idd = $country['idd'] ?? null;
            $root = is_array($idd) ? ($idd['root'] ?? null) : null;
            $suffix0 = (is_array($idd) && isset($idd['suffixes'][0])) ? $idd['suffixes'][0] : null;
            if (!is_string($root) || !is_string($suffix0)) {
                continue;
            }

            $nameCommon = $country['name']['common'] ?? null;
            $flags = $country['flags'] ?? null;
            $flagPng = is_array($flags) ? ($flags['png'] ?? null) : null;
            $flagSvg = is_array($flags) ? ($flags['svg'] ?? null) : null;

            if (!is_string($nameCommon)) {
                continue;
            }

            $flag = (string)($flagPng ?? $flagSvg ?? '');
            $phone_code = $root . $suffix0;

            $options[] = [
                'name' => (string)$nameCommon,
                'flag' => $flag,
                'phone_code' => (string)$phone_code,
            ];
        }

        usort(
            $options,
            /**
             * @param array{name:string,flag:string,phone_code:string} $a
             * @param array{name:string,flag:string,phone_code:string} $b
             */
            fn(array $a, array $b): int => strcmp($a['name'], $b['name'])
        );

        return $options;
    }

    public function editSemesterData(): void
    {
        $showOptions = ["upcoming", "current"];

        /** @var string|null $sessShow */
        $sessShow = $this->request['sess']['show'] ?? null;
        $show = in_array($sessShow, $showOptions, true) ? (string)$sessShow : 'upcoming';

        /** @var string|null $getShow */
        $getShow = $this->request['get']['show'] ?? null;
        if (in_array($getShow, $showOptions, true)) {
            $show = (string)$getShow;
            $_SESSION['show'] = $show;
        }

        $today = date('Y-m-d');
        $getCurrentSemesters = $this->model->getCurrentSemesterData($today); // may be null
        $getLatestSemesters = $this->model->getLatestSemesterData($today);  // may be null

        $dozentId = (int)($this->dozent['id'] ?? 0);

        $latestId = isset($getLatestSemesters['semesterid']) ? (int)$getLatestSemesters['semesterid'] : 0;
        $currentId = isset($getCurrentSemesters['semesterid']) ? (int)$getCurrentSemesters['semesterid'] : 0;

        $la_lect_teaching_context = $latestId > 0
            ? ($this->model->getLecturerTeachingContext($dozentId, $latestId) ?: [])
            : [];

        $la_current_lect_teaching_context = $currentId > 0
            ? ($this->model->getCurrentLecturerTeachingContext($dozentId, $currentId) ?: [])
            : [];

        $form = $this->view->editSemesterDataMain(
            new PolyForm(),
            $show,
            $this->public_sector_status,
            $la_lect_teaching_context,
            $this->workload_adjusted,
            $this->request,
            $getCurrentSemesters ?? [],
            $getLatestSemesters ?? [],
            $la_current_lect_teaching_context
        );

        if ($form->isFilled()) {
            if (!empty($la_lect_teaching_context) && isset($la_lect_teaching_context['id'])) {
                // Update query
                $this->model->updateLecturerTeachingContext((int)$la_lect_teaching_context['id'], $this->request['post'] ?? []);
            } elseif ($latestId > 0) {
                // Insert query
                $this->model->storeLecturerTeachingContext($this->request['post'] ?? [], $dozentId, (string)$latestId);
            }
            redirect($this->url_lang . $this->file_url);
        }
    }

    /**
     * @param array<int, string|int> $codes
     * @param array<int, array{ccn3: int|string, name: string}> $allCountries
     * @return array<int, string>
     */
    private function mapCcn3ToCountryNames(array $codes, array $allCountries): array
    {
        $names = [];
        foreach ($codes as $code) {
            foreach ($allCountries as $country) {
                if ((int)$country['ccn3'] === (int)$code) {
                    $names[] = (string)$country['name'];
                    break;
                }
            }
        }
        return $names;
    }

    /**
     * @param array<int, string> $names
     * @param array<int, array{ccn3: int|string, name: string}> $allCountries
     * @return array<int, int|string>
     */
    private function mapCountryNamesToCcn3(array $names, array $allCountries): array
    {
        $ccn3 = [];
        foreach ($names as $name) {
            foreach ($allCountries as $country) {
                if (strcasecmp((string)$country['name'], $name) === 0) {
                    $ccn3[] = $country['ccn3'];
                    break;
                }
            }
        }
        return $ccn3;
    }
}
