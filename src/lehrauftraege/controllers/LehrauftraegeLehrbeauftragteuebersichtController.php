<?php

namespace koinon\lehrauftraege\controllers;

use koinon\lehrauftraege\enums\LaStatus;
use koinon\lehrauftraege\enums\LaVlTypes;
use Exception;
use koinon\lehrauftraege\models\LehrauftraegeModel;
use koinon\lehrauftraege\views\LehrauftraegeLehrbeauftragteuebersichtView;
use PolyForm;

class LehrauftraegeLehrbeauftragteuebersichtController
{
    /**
     * @param array<string, mixed> $request
     */
    /**
     * @var array<int|string> $funding_organization_options
     */
    /** @var array<int, string> */
    private readonly array $public_sector_status;
    /** @var array<int, string> */
    private readonly array $workload_adjusted;

    private readonly array $funding_organization_options;


    /**
     * @var array<int|string> $vl_art_options
     */
    private readonly array $vl_art_options;
    /**
     * @var array<int|string> $besoldet_options
     */
    private readonly array $besoldet_options;
    /**
     * @var array<int|string> $yesno_options
     */
    private readonly array $yesno_options;
    /**
     * @var array<int|string> $anrede_options
     */
    private readonly array $anrede_options;
    /**
     * @var array<int|string> $vl_type_options
     */
    private readonly array $vl_type_options;
    /**
     * @var array<int|string> la_status
     */
    private readonly array $la_status;

    /**
     * @var array<string|string> dozent
     */
    private readonly array $dozent;


    public function __construct(
        protected LehrauftraegeLehrbeauftragteuebersichtView $view,
        protected LehrauftraegeModel                         $model,
        protected array                                      &$request,
        protected string                                     $url_lang,
        protected string                                     $file_url,
        protected string                                     $url_ftp,
        protected array                                      $userdata,
        protected array                                      $config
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
        if (!$this->dozent = isUserExternalDozent($this->userdata['username'])) {
            $_SESSION['error'] = vars('lack_rights');
            redirect($this->url_lang);
        }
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
                $this->filtertabsdetails($this->request['db']['id']);
                break;
        }
    }

    public function main(): void
    {
        global $time;
        $showOptions = ["applications", "current", "archive"];
        $show = (isset($this->request['sess']['show']) && in_array($this->request['sess']['show'], $showOptions)) ? $this->request['sess']['show'] : 'applications';
        if (isset($this->request['get']['show']) && in_array($this->request['get']['show'], $showOptions)) {
            $show = $this->request['get']['show'];
            $_SESSION['show'] = $this->request['get']['show'];
        }
        $application_tabs = $this->model->getApplicationTabs($this->dozent['id']);
        $current_tabs = $this->model->getCurrentTabs($this->dozent['id']);
        $archive_tabs = $this->model->getArchiveTabs($this->dozent['id']);
        $active_rounds = $this->model->getAllActiveRounds();

        $this->view->main($show, $application_tabs, $current_tabs, $archive_tabs, $active_rounds, $this->la_status, $time);

    }

    private function filtertabsdetails(int $id): void
    {
        if ($la = $this->model->getApplicationTabsDetails($id, $this->userdata['org'])) {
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
        } else {
            unset($_GET['show_details']);
            $_SESSION['error'] = vars('not_found');
            redirect($this->url_lang . $this->file_url);
        }
    }

    /**
     * @throws Exception
     */
    private function editProfile(): void
    {
        $dozenten = $this->model->getDozentById((int)$this->dozent['id']);
        $countries = $this->fetchCountries();
        $lang = basename($this->url_lang);
        $allCountries = $this->model->getCountries($lang);
        $currentCountries = $this->mapCcn3ToCountryNames(
            $this->model->getCurrentCitizenships((int)$this->dozent['id']),
            $allCountries
        );
        $pastCountries = $this->mapCcn3ToCountryNames(
            $this->model->getFormerCitizenships((int)$this->dozent['id']),
            $allCountries
        );
        $fields = ['dozent_country', 'dozent_city', 'dozent_zip', 'dozent_street', 'dozent_house_number', 'dozent_phone_country_code', 'dozent_phone_number',
            'no_iban', 'dozent_account_number', 'dozent_routing_number', 'dozent_bank_name'];
        foreach ($fields as $tmp_arr) {
            $this->request['post'][$tmp_arr] ??= $dozenten[$tmp_arr] ?? '';
        }
        $this->request['post']['current_citizenships'] ??= $this->model->getCurrentCitizenships((int)$this->dozent['id']);
        $this->request['post']['past_citizenship'] ??= $this->model->getFormerCitizenships((int)$this->dozent['id']);
        $this->request['post']['dozent_iban'] ??= $this->decrypt((string)$dozenten['dozent_iban_encrypted']);
        $this->request['post']['dozent_bic'] ??= $this->decrypt((string)$dozenten['dozent_bic_encrypted']);
        $this->request['post']['dozent_tax_identification_number'] ??= $this->decrypt((string)$dozenten['dozent_tax_identification_number']);
        $this->request['post']['dozent_responsible_tax_office'] ??= $this->decrypt((string)$dozenten['dozent_responsible_tax_office']);
        $form = $this->view->editProfile($dozenten, $this->request, $countries, $allCountries, $currentCountries, $pastCountries);


        if ($form->isFilled()) {
            // Convert submitted country names to ccn3 codes
            $submittedCountries = $this->request['post']['current_citizenship'] ?? [];
            $submittedPastCountries = $this->request['post']['past_citizenship'] ?? [];
            $ccn3List = $this->mapCountryNamesToCcn3($submittedCountries, $allCountries);
            $pastCcn3List = $this->mapCountryNamesToCcn3($submittedPastCountries, $allCountries);
            $this->request['post']['dozent_iban_encrypted'] = $this->encrypt($this->request['post']['dozent_iban']);
            $this->request['post']['dozent_bic_encrypted'] = $this->encrypt($this->request['post']['dozent_bic']);
            $this->request['post']['dozent_tax_identification_number'] = $this->encrypt($this->request['post']['dozent_tax_identification_number']);
            $this->request['post']['dozent_responsible_tax_office'] = $this->encrypt($this->request['post']['dozent_responsible_tax_office']);
            $this->request['post']['id'] = $this->dozent['id'];
            $this->request['post']['current_citizenships'] = $ccn3List;
            $this->request['post']['past_citizenship'] = $pastCcn3List;
            $this->model->saveCurrentCitizenships((int)$this->dozent['id'], $this->request['post']['current_citizenships'] ?? []);
            $this->model->saveFormerCitizenships((int)$this->dozent['id'], $this->request['post']['past_citizenship'] ?? []);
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
        $iv = random_bytes(openssl_cipher_iv_length('aes-256-cbc'));
        $ciphertext = openssl_encrypt($plaintext, 'aes-256-cbc', $this->config['encryption_key'], 0, $iv);
        return base64_encode($iv . $ciphertext);
    }

    private function decrypt(string $cipherBase64): string
    {
        $cipherTextRaw = base64_decode($cipherBase64);
        $ivLength = openssl_cipher_iv_length('aes-256-cbc');
        $iv = substr($cipherTextRaw, 0, $ivLength);
        $cipherText = substr($cipherTextRaw, $ivLength);
        return openssl_decrypt($cipherText, 'aes-256-cbc', $this->config['encryption_key'], 0, $iv);
    }

    private function fetchCountries(): array
    {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "https://restcountries.com/v3.1/all?fields=name,flags,idd");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $response = curl_exec($ch);
        curl_close($ch);

        $json = json_decode($response, true);
        $options = [];
        foreach ($json as $country) {
            if (!isset($country['idd']['root']) or !isset($country['idd']['suffixes'][0])) {
                continue;
            }
            $name = $country['name']['common'];
            $phone_code = $country['idd']['root'] . $country['idd']['suffixes'][0];
            $flag = $country['flags']['png'] ?? $country['flags']['svg'];
            $options[] = ['name' => $name, 'flag' => $flag, 'phone_code' => $phone_code];
        }
        usort($options, fn ($a, $b) => strcmp((string)$a['name'], (string)$b['name']));
        return $options;
    }


    public function editSemesterData(): void
    {
        $showOptions = ["upcoming", "current"];
        $show = (isset($this->request['sess']['show']) && in_array($this->request['sess']['show'], $showOptions)) ? $this->request['sess']['show'] : 'upcoming';
        if (isset($this->request['get']['show']) && in_array($this->request['get']['show'], $showOptions)) {
            $show = $this->request['get']['show'];
            $_SESSION['show'] = $this->request['get']['show'];
        }

        $getCurrentSemesters = $this->model->getCurrentSemesterData(date('Y-m-d')); //Get Current Semester Data as per today's date
        $getLatestSemesters = $this->model->getLatestSemesterData(date('Y-m-d'));  //Upcoming semester as per current semester

        $la_lect_teaching_context = $this->model->getLecturerTeachingContext((int)$this->dozent['id'], $getLatestSemesters['semesterid']);
        if (!$la_lect_teaching_context) {
            $la_lect_teaching_context = [];
        }

        $la_current_lect_teaching_context = $this->model->getCurrentLecturerTeachingContext((int)$this->dozent['id'], $getCurrentSemesters['semesterid']);
        if (!$la_current_lect_teaching_context) {
            $la_current_lect_teaching_context = [];
        }

        $form = $this->view->editSemesterDataMain(
            new PolyForm(),
            $show,
            $this->public_sector_status,
            $la_lect_teaching_context,
            $this->workload_adjusted,
            $this->request,
            $getCurrentSemesters,
            $getLatestSemesters,
            $la_current_lect_teaching_context
        );
        if ($form->isFilled()) {
            if ($la_lect_teaching_context) {
                // Update query
                $this->model->updateLecturerTeachingContext($la_lect_teaching_context['id'], $this->request['post']);
            } else {
                // Insert query
                $this->model->storeLecturerTeachingContext($this->request['post'], (int)$this->dozent['id'], $getLatestSemesters['semesterid']);
            }
            redirect($this->url_lang.$this->file_url);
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
                    $names[] = $country['name'];
                    break;
                }
            }
        }
        return $names;
    }
    /**
     * @param array<int, string> $names
     * @param array<int, array{ccn3: int|string, name: string}> $allCountries
     * @return array<int, string|int>
     */
    private function mapCountryNamesToCcn3(array $names, array $allCountries): array
    {
        $ccn3 = [];
        foreach ($names as $name) {
            foreach ($allCountries as $country) {
                if (strcasecmp($country['name'], $name) === 0) {
                    $ccn3[] = $country['ccn3'];
                    break;
                }
            }
        }
        return $ccn3;
    }

}
