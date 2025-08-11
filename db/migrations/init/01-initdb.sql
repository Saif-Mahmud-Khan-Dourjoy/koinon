--
-- Datenbank: `di73pofbguportal`
--
CREATE DATABASE IF NOT EXISTS `di75zitdb1` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `di75zitdb1`;
-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `abschluss_mgmt`
--

CREATE TABLE `abschluss_mgmt` (
  `id` int NOT NULL,
  `active` int NOT NULL DEFAULT '1',
  `abschlussid` int NOT NULL,
  `ab_name` varchar(255) NOT NULL,
  `exchange_prog` int NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `api__logs`
--

CREATE TABLE `api__logs` (
  `id` int NOT NULL,
  `module` varchar(50) NOT NULL,
  `study_program` varchar(25) NOT NULL,
  `http_code` int NOT NULL,
  `is_error` int NOT NULL,
  `error_message` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `response_time` int NOT NULL,
  `thesis_id` int NOT NULL,
  `date_time` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `cip__bookings`
--

CREATE TABLE `cip__bookings` (
  `id` int NOT NULL,
  `res_id` int DEFAULT NULL,
  `pc_id` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `cip__computers`
--

CREATE TABLE `cip__computers` (
  `id` int NOT NULL,
  `pcname` varchar(20) DEFAULT NULL,
  `lang` int DEFAULT NULL,
  `url` varchar(200) DEFAULT NULL,
  `ip` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `cip__migration_request`
--

CREATE TABLE `cip__migration_request` (
  `id` int NOT NULL,
  `ls_id` int NOT NULL,
  `leitung_id` int NOT NULL,
  `label` varchar(5) DEFAULT NULL,
  `mail` int DEFAULT '0',
  `mail_responsible` text,
  `dns` int DEFAULT '0',
  `dns_responsible` text,
  `dns_justification` text,
  `last_edit` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `edited_by` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `cip__reservations`
--

CREATE TABLE `cip__reservations` (
  `id` int NOT NULL,
  `genid` varchar(10) DEFAULT NULL,
  `active` tinyint(1) DEFAULT '1',
  `user_id` int DEFAULT NULL,
  `lang_req` varchar(2) DEFAULT NULL,
  `reason` text,
  `request_start` date DEFAULT NULL,
  `request_end` date DEFAULT NULL,
  `status` int DEFAULT NULL,
  `comment` text,
  `last_edit` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `code_of_conduct`
--

CREATE TABLE `code_of_conduct` (
  `id` int NOT NULL,
  `active` int DEFAULT '1',
  `user_id` int DEFAULT NULL,
  `date_abgabe` date DEFAULT NULL,
  `comment` varchar(500) DEFAULT NULL,
  `study_type` int DEFAULT NULL,
  `study_program` varchar(255) DEFAULT NULL,
  `semester` int DEFAULT NULL,
  `lehrstuhl` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `config__contact`
--

CREATE TABLE `config__contact` (
  `id` int NOT NULL,
  `email` varchar(255) NOT NULL,
  `position` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `config__defaultorg`
--

CREATE TABLE `config__defaultorg` (
  `id` int NOT NULL,
  `orgid` varchar(7) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `config__gradorg`
--

CREATE TABLE `config__gradorg` (
  `id` int NOT NULL,
  `orgid` varchar(7) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `config__mail`
--

CREATE TABLE `config__mail` (
  `title` varchar(100) NOT NULL,
  `value` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `config__menu`
--

CREATE TABLE `config__menu` (
  `module` varchar(100) NOT NULL,
  `active` int DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `department`
--

CREATE TABLE `department` (
  `id` int NOT NULL,
  `active` int DEFAULT '1',
  `internal` int DEFAULT '1',
  `tumonline` int DEFAULT NULL,
  `title` varchar(255) DEFAULT NULL,
  `title_short` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `drittmittelantraege`
--

CREATE TABLE `drittmittelantraege` (
  `id` int NOT NULL,
  `active` int NOT NULL DEFAULT '1',
  `user_id` int DEFAULT NULL,
  `chair_id` int DEFAULT NULL,
  `tum_main_applicant_name` varchar(255) DEFAULT NULL,
  `tum_som_entering` varchar(255) DEFAULT NULL,
  `affiliate_name` text,
  `app_title` varchar(255) DEFAULT NULL,
  `fund_type` int NOT NULL,
  `fund_body` varchar(255) DEFAULT NULL,
  `fund_prog` varchar(255) DEFAULT NULL,
  `amount_full` decimal(10,2) DEFAULT NULL,
  `amount_tum` decimal(10,2) DEFAULT NULL,
  `amount_som` decimal(10,2) DEFAULT NULL,
  `date_start` date DEFAULT NULL,
  `date_end` date DEFAULT NULL,
  `date_submit` date DEFAULT NULL,
  `status` int DEFAULT NULL,
  `granted_full` decimal(10,2) DEFAULT NULL,
  `granted_som` decimal(10,2) DEFAULT NULL,
  `granted_date` date DEFAULT NULL,
  `application_abstract` text,
  `restricted_full` decimal(10,2) DEFAULT NULL,
  `restricted_som` decimal(10,2) DEFAULT NULL,
  `restricted_date` date DEFAULT NULL,
  `restricted_outcome` text,
  `denied_date` date DEFAULT NULL,
  `UN_SDG` varchar(255) DEFAULT NULL,
  `otherSDG` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `evaluation__round`
--

CREATE TABLE `evaluation__round` (
  `id` int NOT NULL,
  `semesterid` int DEFAULT NULL,
  `name` varchar(100) DEFAULT NULL,
  `sorted_name` varchar(255) DEFAULT NULL,
  `active` int DEFAULT '1',
  `timelimit` bigint DEFAULT NULL,
  `timeframe_start` date DEFAULT NULL,
  `timeframe_end` date DEFAULT NULL,
  `individual_times` tinyint(1) DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `evaluation__toeva`
--

CREATE TABLE `evaluation__toeva` (
  `id` int NOT NULL,
  `tumonline` varchar(3) DEFAULT NULL,
  `evasys` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `evaluation__veranstaltung`
--

CREATE TABLE `evaluation__veranstaltung` (
  `id` int NOT NULL,
  `internal_unique` varchar(30) DEFAULT NULL,
  `active` int DEFAULT '1',
  `round_id` int DEFAULT NULL,
  `official_id` int DEFAULT NULL,
  `tumonlinelv` varchar(20) DEFAULT NULL,
  `imported` tinyint(1) DEFAULT '0',
  `veranstaltung` varchar(255) DEFAULT NULL,
  `type` int DEFAULT NULL,
  `type_to` varchar(2) DEFAULT NULL,
  `lehrstuhl_id` int DEFAULT NULL,
  `studiengang_id` int DEFAULT NULL,
  `bsc_msc` int DEFAULT NULL,
  `dozent_to` varchar(40) DEFAULT NULL,
  `dozent_titel` varchar(100) DEFAULT NULL,
  `dozent_name` varchar(200) DEFAULT NULL,
  `dozent_vorname` varchar(200) DEFAULT NULL,
  `dozent_mail` varchar(200) DEFAULT NULL,
  `dozent2_titel` varchar(20) DEFAULT NULL,
  `dozent2_vorname` varchar(200) DEFAULT NULL,
  `dozent2_name` varchar(200) DEFAULT NULL,
  `dozent2_mail` varchar(200) DEFAULT NULL,
  `dozent2_tumid` varchar(8) DEFAULT NULL,
  `dozent3_titel` varchar(20) DEFAULT NULL,
  `dozent3_vorname` varchar(200) DEFAULT NULL,
  `dozent3_name` varchar(200) DEFAULT NULL,
  `dozent3_mail` varchar(200) DEFAULT NULL,
  `dozent3_tumid` varchar(8) DEFAULT NULL,
  `dozent4_titel` varchar(20) DEFAULT NULL,
  `dozent4_vorname` varchar(200) DEFAULT NULL,
  `dozent4_name` varchar(200) DEFAULT NULL,
  `dozent4_mail` varchar(200) DEFAULT NULL,
  `dozent4_tumid` varchar(8) DEFAULT NULL,
  `dozent5_titel` varchar(20) DEFAULT NULL,
  `dozent5_vorname` varchar(200) DEFAULT NULL,
  `dozent5_name` varchar(200) DEFAULT NULL,
  `dozent5_mail` varchar(200) DEFAULT NULL,
  `dozent5_tumid` varchar(8) DEFAULT NULL,
  `comment` varchar(255) DEFAULT NULL,
  `evaluation_time` datetime DEFAULT NULL,
  `edit` int DEFAULT NULL,
  `timestamp` bigint DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `feiertage`
--

CREATE TABLE `feiertage` (
  `id` int NOT NULL,
  `land` varchar(255) NOT NULL,
  `feiertag` varchar(255) NOT NULL,
  `datum` date NOT NULL,
  `hinweis` text
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
  
--
-- Tabellenstruktur für Tabelle `filemanager__files`
--

CREATE TABLE `filemanager__files` (
  `id` int NOT NULL,
  `active` int DEFAULT '1',
  `user_id` int DEFAULT NULL,
  `foldername` varchar(255) DEFAULT NULL,
  `filename` varchar(255) DEFAULT NULL,
  `mime` varchar(255) DEFAULT NULL,
  `extension` varchar(5) DEFAULT NULL,
  `title` varchar(255) DEFAULT NULL,
  `description` text,
  `rights` int DEFAULT '4',
  `timestamp` bigint DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `grading_sys`
--

CREATE TABLE `grading_sys` (
  `id` int NOT NULL,
  `tumonline_id` varchar(20) NOT NULL,
  `grade_id` int NOT NULL,
  `grade_en` varchar(255) NOT NULL,
  `grade_de` varchar(255) NOT NULL,
  `grading_scale_name` varchar(255) NOT NULL,
  `grade_comment_uid` int DEFAULT NULL,
  `abschlussid` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `hiwis`
--

CREATE TABLE `hiwis` (
  `id` int DEFAULT NULL,
  `active` int DEFAULT '1',
  `hiwi_username` varchar(50) DEFAULT NULL,
  `firstname` varchar(50) DEFAULT NULL,
  `lastname` varchar(50) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `chair` varchar(255) DEFAULT NULL,
  `responsible_person_user_id` int DEFAULT NULL,
  `working_hours` int DEFAULT NULL DEFAULT '0',
  `associated_project` varchar(255) DEFAULT NULL,
  `contract_start_date` date DEFAULT NULL,
  `contract_end_date` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `hiwis__leave__requests`
--

CREATE TABLE `hiwis__leave__requests` (
  `id` int NOT NULL,
  `active` int NOT NULL DEFAULT '1',
  `hiwi_id` int NOT NULL,
  `hiwi_username` varchar(50) DEFAULT NULL,
  `leave_start_date` date NOT NULL,
  `leave_end_date` date NOT NULL,
  `leave_status` tinyint NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL,
  `reason` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `hiwis__working_hours`
--

CREATE TABLE `hiwis__working_hours` (
  `id` int DEFAULT NULL,
  `hiwi_id` int NOT NULL,
  `hiwi_username` varchar(50) DEFAULT NULL,
  `date` date DEFAULT NULL,
  `working_hour` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `internship`
--

CREATE TABLE `internship` (
  `id` int NOT NULL,
  `active` int DEFAULT '1',
  `token` varchar(64) NOT NULL,
  `status` int NOT NULL,
  `vorname` varchar(100) NOT NULL,
  `name` varchar(100) NOT NULL,
  `studiengang` int NOT NULL,
  `matrikelnummer` int NOT NULL,
  `semester` int NOT NULL,
  `tum_email` varchar(100) NOT NULL,
  `bereich` int NOT NULL,
  `other_bereich` varchar(100) NOT NULL DEFAULT '',
  `praktikumseminar` int NOT NULL,
  `startdatum` date NOT NULL,
  `enddatum` date NOT NULL,
  `woche` int NOT NULL,
  `arbeitszeit` int NOT NULL,
  `name_stelle` varchar(100) NOT NULL,
  `anschrift` varchar(100) NOT NULL,
  `website` varchar(100) NOT NULL,
  `betreuername` varchar(100) NOT NULL,
  `betreuer_email` varchar(100) NOT NULL,
  `taetigkeiten` varchar(500) NOT NULL,
  `begruendung` varchar(50) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `internship__fields`
--

CREATE TABLE `internship__fields` (
  `id` int NOT NULL,
  `active` int DEFAULT '1',
  `short` varchar(50) NOT NULL,
  `field_name` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `kennzahlen__drittmittel`
--

CREATE TABLE `kennzahlen__drittmittel` (
  `chair` int DEFAULT NULL,
  `year` int DEFAULT NULL,
  `einnahmen_land` decimal(11,2) DEFAULT NULL,
  `einnahmen_bund` decimal(11,2) DEFAULT NULL,
  `einnahmen_eu` decimal(11,2) DEFAULT NULL,
  `einnahmen_dfg_sonst` decimal(11,2) DEFAULT NULL,
  `einnahmen_dfg_sfb` decimal(11,2) DEFAULT NULL,
  `einnahmen_dfg_exini` decimal(11,2) DEFAULT NULL,
  `einnahmen_dfg_exstra` decimal(11,2) DEFAULT NULL,
  `einnahmen_stiftung` decimal(11,2) DEFAULT NULL,
  `einnahmen_stiftprof` decimal(11,2) DEFAULT NULL,
  `einnahmen_privat` decimal(11,2) DEFAULT NULL,
  `einnahmen_privat_sonst` decimal(11,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `kennzahlen__einnahmen`
--

CREATE TABLE `kennzahlen__einnahmen` (
  `chair` int DEFAULT NULL,
  `year` int DEFAULT NULL,
  `betrieb` decimal(11,2) DEFAULT NULL,
  `neben` decimal(11,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `kennzahlen__prom_habil`
--

CREATE TABLE `kennzahlen__prom_habil` (
  `chair` int DEFAULT NULL,
  `year` int DEFAULT NULL,
  `type` int DEFAULT NULL,
  `amount` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `lang__config`
--

CREATE TABLE `lang__config` (
  `lang` varchar(3) NOT NULL,
  `default_lang` int DEFAULT '0',
  `active` int DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `lang__content`
--

CREATE TABLE `lang__content` (
  `id` int NOT NULL,
  `menu_id` varchar(255) DEFAULT NULL,
  `de` text,
  `en` text
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `lehrauftrag__config`
--

CREATE TABLE `lehrauftrag__config` (
  `config` varchar(255) NOT NULL,
  `value` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `lehrauftrag__dozenten`
--

CREATE TABLE `lehrauftrag__dozenten` (
  `id` int NOT NULL,
  `active` int DEFAULT '1',
  `completed` tinyint DEFAULT '0',
  `genehmigt` tinyint DEFAULT '0',
  `sc_approved` tinyint DEFAULT '0',
  `formal_approved` tinyint DEFAULT '0',
  `round_id` int DEFAULT NULL,
  `dozent_anrede` int DEFAULT '0',
  `dozent_titel` varchar(50) DEFAULT NULL,
  `dozent_gender` int DEFAULT NULL,
  `dozent_name` varchar(150) DEFAULT NULL,
  `dozent_vorname` varchar(150) DEFAULT NULL,
  `dozent_mail` varchar(200) DEFAULT NULL,
  `veranstaltung` varchar(250) DEFAULT NULL,
  `modul_nr` varchar(255) NOT NULL,
  `tumonlinelv` varchar(20) DEFAULT NULL,
  `studiengang_id` int DEFAULT NULL,
  `bsc_msc` int DEFAULT NULL,
  `lehrstuhl_id` int DEFAULT NULL,
  `art` varchar(100) DEFAULT NULL,
  `fachsemester` int DEFAULT NULL,
  `semester` varchar(20) DEFAULT NULL,
  `dauer_h` varchar(10) DEFAULT NULL,
  `type` varchar(20) DEFAULT NULL,
  `besoldet` int DEFAULT '0',
  `finanzierung` text,
  `block` int DEFAULT '0',
  `edit` int DEFAULT NULL,
  `timestamp` bigint DEFAULT NULL,
  `file_general_justification` varchar(255) DEFAULT NULL,
  `file_module_description` varchar(255) DEFAULT NULL,
  `file_remuneration_justification` varchar(255) DEFAULT NULL,
  `file_pflichtfach` varchar(255) DEFAULT NULL,
  `file_cv` varchar(255) DEFAULT NULL,
  `file_publication_list` varchar(255) DEFAULT NULL,
  `file_certificate` varchar(255) DEFAULT NULL,
  `file_scientology` varchar(255) DEFAULT NULL,
  `file_verfassung` varchar(255) DEFAULT NULL,
  `file_personalbogen` varchar(255) DEFAULT NULL,
  `credits` int DEFAULT NULL,
  `lehrerfahrung` int DEFAULT NULL,
  `tum_lehrerfahrung` int DEFAULT NULL,
  `lehrdeputate_erf` int DEFAULT NULL,
  `agreement` int NOT NULL,
  `weitere_la` float DEFAULT '0',
  `change_history` text
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `lehrauftrag__dozenten_logs`
--

CREATE TABLE `lehrauftrag__dozenten_logs`(
  `id` int NOT NULL,
  `la_id` int NOT NULL,
  `action` varchar(255) DEFAULT NULL,
  `username` varchar(255) DEFAULT NULL,
  `timestamp` bigint DEFAULT NULL,
  `ip` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `lehrauftrag__round`
--

CREATE TABLE `lehrauftrag__round` (
  `id` int NOT NULL,
  `semester_id` int NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `sorted_name` varchar(255) DEFAULT NULL,
  `timelimit` bigint DEFAULT NULL,
  `active` int DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `lehrauftrag__verlaengerung`
--

CREATE TABLE `lehrauftrag__verlaengerung` (
  `id` int NOT NULL,
  `active` int DEFAULT '1',
  `round_id` int DEFAULT NULL,
  `dozent_id` int DEFAULT NULL,
  `genehmigt` tinyint DEFAULT '0',
  `sc_approved` tinyint DEFAULT '0',
  `formal_approved` tinyint DEFAULT '0',
  `teilnehmer` int DEFAULT '0',
  `prueffaelle` int DEFAULT '0',
  `file_personalbogen` varchar(255) DEFAULT NULL,
  `file_additionaldata` varchar(255) DEFAULT NULL,
  `edit` int DEFAULT NULL,
  `timestamp` bigint DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `lehrdeputat__amtsbezeichnung`
--

CREATE TABLE `lehrdeputat__amtsbezeichnung` (
  `id` int NOT NULL,
  `bezeichnung` varchar(255) DEFAULT NULL,
  `standard_pflicht` int DEFAULT NULL,
  `active` int DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `lehrdeputat__arbeiten`
--

CREATE TABLE `lehrdeputat__arbeiten` (
  `id` int NOT NULL,
  `active` int DEFAULT '1',
  `user_id` int DEFAULT NULL,
  `thesis_id` int DEFAULT NULL,
  `lehrstuhl_id` int DEFAULT NULL,
  `round_id` int DEFAULT NULL,
  `sa_category` int DEFAULT NULL,
  `firstname` varchar(255) DEFAULT NULL,
  `lastname` varchar(255) DEFAULT NULL,
  `matrikel` int DEFAULT NULL,
  `edit` int DEFAULT NULL,
  `timestamp` bigint DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `lehrdeputat__lv_category`
--

CREATE TABLE `lehrdeputat__lv_category` (
  `id` int NOT NULL,
  `active` int DEFAULT '1',
  `art` varchar(255) DEFAULT NULL,
  `short` varchar(3) DEFAULT NULL,
  `tumonline_short` varchar(255) DEFAULT NULL,
  `definition` text,
  `faktor` decimal(3,2) DEFAULT NULL,
  `dauer_type` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `lehrdeputat__lv_user`
--

CREATE TABLE `lehrdeputat__lv_user` (
  `id` int NOT NULL,
  `active` int DEFAULT '1',
  `user_id` int DEFAULT '0',
  `lv_id` int DEFAULT '0',
  `percentage` decimal(3,2) DEFAULT NULL,
  `edit` int DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `lehrdeputat__round`
--

CREATE TABLE `lehrdeputat__round` (
  `id` int NOT NULL,
  `semesterid` int DEFAULT NULL,
  `name` varchar(255) DEFAULT NULL,
  `sorted_name` varchar(255) DEFAULT NULL,
  `timelimit` bigint DEFAULT NULL,
  `active` int DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `lehrdeputat__sa_category`
--

CREATE TABLE `lehrdeputat__sa_category` (
  `id` int NOT NULL,
  `active` int DEFAULT '1',
  `art` varchar(255) DEFAULT NULL,
  `art_short` varchar(10) DEFAULT NULL,
  `faktor` decimal(3,2) DEFAULT NULL,
  `is_unique` tinyint DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `lehrdeputat__submitted`
--

CREATE TABLE `lehrdeputat__submitted` (
  `id` int NOT NULL,
  `lehrstuhl_id` int DEFAULT NULL,
  `round_id` int DEFAULT NULL,
  `submitted_by` int DEFAULT NULL,
  `timestamp` bigint DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `lehrdeputat__user`
--

CREATE TABLE `lehrdeputat__user` (
  `id` int NOT NULL,
  `active` int DEFAULT '1',
  `lehrstuhl_id` int DEFAULT NULL,
  `round_id` int DEFAULT NULL,
  `user_id` int DEFAULT NULL,
  `amtsbezeichnung_id` int DEFAULT NULL,
  `lehrverpflichtung` decimal(5,2) DEFAULT NULL,
  `edit` int DEFAULT NULL,
  `submitted` int DEFAULT '0',
  `submitted_by` int DEFAULT '0',
  `approved` int DEFAULT '0',
  `submit_comment` text,
  `submit_lv` decimal(5,2) DEFAULT NULL,
  `submit_ab` decimal(5,2) DEFAULT NULL,
  `total_ab` decimal(5,2) DEFAULT NULL,
  `timestamp` bigint DEFAULT '0',
  `change_history` text
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `lehrdeputat__veranstaltungen`
--

CREATE TABLE `lehrdeputat__veranstaltungen` (
  `id` int NOT NULL,
  `lvnr` varchar(20) DEFAULT NULL,
  `active` int DEFAULT '1',
  `lehrstuhl_id` int DEFAULT NULL,
  `round_id` int DEFAULT NULL,
  `type` int DEFAULT NULL,
  `title` varchar(255) DEFAULT NULL,
  `interdisciplinary` int DEFAULT '0',
  `sto_vorgesehen` int DEFAULT '0',
  `sws` decimal(5,2) DEFAULT NULL,
  `block` int DEFAULT '0',
  `old_block_calc` int DEFAULT '0',
  `teilnehmer` int DEFAULT NULL,
  `comments` text,
  `edit` int DEFAULT NULL,
  `timestamp` bigint DEFAULT NULL,
  `change_history` text
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `lehre__abschlussarbeiten`
--

CREATE TABLE `lehre__abschlussarbeiten` (
  `id` int NOT NULL,
  `active` int NOT NULL DEFAULT '1',
  `status` int NOT NULL DEFAULT '0',
  `student_approved` int NOT NULL DEFAULT '0',
  `questionnaire_filled` int NOT NULL DEFAULT '0',
  `sperrvermerk` int NOT NULL DEFAULT '0',
  `absolventenfeier` int NOT NULL DEFAULT '0',
  `einstieg_beruf` int NOT NULL DEFAULT '0',
  `ft_ranking` int NOT NULL DEFAULT '0',
  `edited_by` int NOT NULL,
  `last_edited` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `lehrstuhl` int NOT NULL,
  `matrikel` int NOT NULL,
  `lastname` varchar(255) NOT NULL,
  `firstname` varchar(255) NOT NULL,
  `student_mail` varchar(255) NOT NULL,
  `type` int NOT NULL,
  `title_temp_de` varchar(255) NOT NULL DEFAULT '',
  `title_temp` varchar(255) NOT NULL,
  `title_de` varchar(255) NOT NULL DEFAULT '',
  `title_en` varchar(255) NOT NULL DEFAULT '',
  `language` int NOT NULL DEFAULT '0',
  `grade` varchar(255) DEFAULT NULL,
  `grade_tumonline` int DEFAULT NULL,
  `grade_presentation` varchar(255) DEFAULT NULL,
  `grade_presentation_tumonline` int DEFAULT NULL,
  `uploaded_file` varchar(255) NOT NULL DEFAULT '',
  `last_upload` int NOT NULL DEFAULT '0',
  `thesis_version` int NOT NULL DEFAULT '0',
  `additional_data_link` varchar(255) NOT NULL DEFAULT '',
  `betreuer` varchar(7) NOT NULL,
  `betreuer_2` varchar(7) DEFAULT NULL,
  `pruefer_1` varchar(7) DEFAULT NULL,
  `pruefer_2` varchar(7) DEFAULT NULL,
  `grade_confirmed` int DEFAULT '0',
  `date_beginn` date NOT NULL,
  `date_end` date NOT NULL,
  `date_abgabe` date DEFAULT NULL,
  `handed_in` int NOT NULL DEFAULT '0',
  `return_topic_requested` int NOT NULL DEFAULT '0',
  `return_justification` text,
  `date_vortrag` date DEFAULT NULL,
  `date_beurteilung` date DEFAULT NULL,
  `unterbrechung` varchar(255) NOT NULL DEFAULT '',
  `verlaengerung_req` int DEFAULT NULL,
  `verlaengerung_typ` int DEFAULT NULL,
  `verlaengerung_final` date DEFAULT NULL,
  `verlaengerung_begruendung` text,
  `verlaengerung_comment` text,
  `verlaengerung_attest` varchar(255) DEFAULT NULL,
  `auslaendischer_pruefer` text,
  `cooperative` int NOT NULL DEFAULT '0',
  `company_name` varchar(255) NOT NULL,
  `company_operate` varchar(255) NOT NULL,
  `company_type` varchar(255) NOT NULL,
  `external_uni` int NOT NULL DEFAULT '0',
  `ext_uni_name` varchar(255) DEFAULT NULL,
  `ext_sup_name` varchar(255) DEFAULT NULL,
  `ext_sup_mail` varchar(255) DEFAULT NULL,
  `change_history` text,
  `archived` int NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `lehre__abschlussarbeiten_logs`
--

CREATE TABLE `lehre__abschlussarbeiten_logs` (
  `id` int NOT NULL,
  `active` int DEFAULT '1',
  `thesis_id` int DEFAULT NULL,
  `user_id` int DEFAULT NULL,
  `last_edit` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `action` varchar(255) DEFAULT NULL,
  `ip` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `lehre__abschlussarbeiten_offer`
--

CREATE TABLE `lehre__abschlussarbeiten_offer` (
  `id` int NOT NULL,
  `active` int DEFAULT '1',
  `status` int NOT NULL,
  `username` varchar(7) DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `chair_id` int NOT NULL,
  `created_by` int NOT NULL,
  `degree_id` varchar(255) NOT NULL,
  `contact` varchar(255) NOT NULL,
  `date_created` date NOT NULL,
  `date_closed` date DEFAULT NULL,
  `valid_until` date NOT NULL,
  `description` varchar(255) DEFAULT '-',
  `requirements` varchar(255) DEFAULT '-'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `lehre__abschlussarbeiten_offer_logs`
--

CREATE TABLE `lehre__abschlussarbeiten_offer_logs` (
  `id` int NOT NULL,
  `active` int DEFAULT '1',
  `offer_id` int DEFAULT NULL,
  `user_id` int DEFAULT NULL,
  `chair_id` int DEFAULT NULL,
  `last_edited` timestamp NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  `action` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `lehre__abschlussarbeiten_offer_students`
--

CREATE TABLE `lehre__abschlussarbeiten_offer_students` (
  `id` int NOT NULL,
  `active` int NOT NULL DEFAULT '1',
  `status` int NOT NULL,
  `matrikel` int NOT NULL,
  `thesis_offer_id` int NOT NULL,
  `vorname` varchar(100) NOT NULL,
  `name` varchar(100) NOT NULL,
  `username` varchar(7) DEFAULT NULL,
  `motivation` varchar(100) NOT NULL,
  `application_created` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `lehre__abschlussarbeiten_studiengang`
--

CREATE TABLE `lehre__abschlussarbeiten_studiengang` (
  `id` int NOT NULL,
  `active` int DEFAULT '1',
  `studiengang` int DEFAULT NULL,
  `shortdesc` varchar(255) DEFAULT NULL,
  `type` int DEFAULT NULL,
  `abschlussid` int DEFAULT NULL,
  `type_duration` int DEFAULT NULL,
  `duration_unit` varchar(10) DEFAULT 'month',
  `zulassung` int DEFAULT '0',
  `meldung` int DEFAULT '1',
  `presentation_req` int DEFAULT '0',
  `graded_presentation` int DEFAULT '0',
  `questionnaire` int DEFAULT '0',
  `ft_ranking` int DEFAULT '0',
  `questions` varchar(255) DEFAULT NULL,
  `type_deputat` int DEFAULT NULL,
  `central_upload` int DEFAULT '0',
  `double_title` int DEFAULT '0',
  `sperrvermerk` int DEFAULT '1',
  `two_examiners` int DEFAULT '0',
  `initial_language` int DEFAULT '0',
  `anschrift` text,
  `ansprechpartner` varchar(255) DEFAULT NULL,
  `ansprechpartner_mail` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `lehre__preise__abschluss`
--

CREATE TABLE `lehre__preise__abschluss` (
  `id` int NOT NULL,
  `active` int DEFAULT '1',
  `title` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `lehre__preise__awards`
--

CREATE TABLE `lehre__preise__awards` (
  `id` int NOT NULL,
  `active` int DEFAULT '1',
  `deleted` int DEFAULT '0',
  `title` varchar(255) DEFAULT NULL,
  `description_de` text,
  `description_en` text,
  `abschluss_type` varchar(10) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `lehre__preise__nominations`
--

CREATE TABLE `lehre__preise__nominations` (
  `id` int NOT NULL,
  `active` int DEFAULT '1',
  `round_id` int DEFAULT NULL,
  `award_id` varchar(100) DEFAULT NULL,
  `lastname` varchar(255) DEFAULT NULL,
  `firstname` varchar(255) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `phone` varchar(255) DEFAULT NULL,
  `thesis_title` varchar(255) DEFAULT NULL,
  `type` int DEFAULT NULL,
  `semester` int DEFAULT NULL,
  `lehrstuhl_id` int DEFAULT NULL,
  `abgabe` date DEFAULT NULL,
  `grade` decimal(2,1) DEFAULT NULL,
  `file_cv` varchar(255) DEFAULT NULL,
  `file_thesis` varchar(255) DEFAULT NULL,
  `file_thesis_summary` text,
  `file_begruendung` text,
  `file_student_situation` text,
  `nominator` varchar(255) DEFAULT NULL,
  `submitter_id` int DEFAULT NULL,
  `nominated_on` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `lehre__preise__rounds`
--

CREATE TABLE `lehre__preise__rounds` (
  `id` int NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `sorted_name` varchar(255) DEFAULT NULL,
  `timelimit` bigint DEFAULT NULL,
  `active` tinyint(1) DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `lehre__projects_offer`
--

CREATE TABLE `lehre__projects_offer` (
  `id` int NOT NULL,
  `active` int DEFAULT '1',
  `status` int NOT NULL,
  `username` varchar(7) NOT NULL,
  `title` varchar(255) NOT NULL,
  `chair_id` int NOT NULL,
  `created_by` int NOT NULL,
  `degree_id` varchar(255) NOT NULL,
  `contact` varchar(255) NOT NULL,
  `date_created` date NOT NULL,
  `valid_until` date NOT NULL,
  `date_closed` date DEFAULT NULL,
  `description` varchar(255) DEFAULT '-',
  `requirements` varchar(255) DEFAULT '-'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `lehre__projects_offer_logs`
--

CREATE TABLE `lehre__projects_offer_logs` (
  `id` int NOT NULL,
  `active` int DEFAULT '1',
  `offer_id` int DEFAULT NULL,
  `user_id` int DEFAULT NULL,
  `chair_id` int DEFAULT NULL,
  `last_edited` timestamp NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  `action` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `lehre__projects_offer_students`
--

CREATE TABLE `lehre__projects_offer_students` (
  `id` int NOT NULL,
  `active` int NOT NULL DEFAULT '1',
  `status` int NOT NULL,
  `matrikel` int NOT NULL,
  `project_offer_id` int NOT NULL,
  `vorname` varchar(100) NOT NULL,
  `name` varchar(100) NOT NULL,
  `username` varchar(7) DEFAULT NULL,
  `motivation` varchar(100) NOT NULL,
  `application_created` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `lehre__project_studies`
--

CREATE TABLE `lehre__project_studies` (
  `studentid` int NOT NULL,
  `active` int DEFAULT '1',
  `student_approved` int DEFAULT '0',
  `questionnaire_filled` int DEFAULT '0',
  `created_by` int DEFAULT NULL,
  `last_edited` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `matrikel` int DEFAULT NULL,
  `lastname` varchar(255) DEFAULT NULL,
  `firstname` varchar(255) DEFAULT NULL,
  `student_mail` varchar(255) DEFAULT NULL,
  `type` int DEFAULT NULL,
  `grade` decimal(2,1) DEFAULT NULL,
  `handed_in` int DEFAULT '0',
  `change_history` text
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `lehre__project_studies_link`
--

CREATE TABLE `lehre__project_studies_link` (
  `id` int NOT NULL,
  `active` int DEFAULT '1',
  `status` int DEFAULT NULL,
  `chair` int DEFAULT NULL,
  `betreuer_name` varchar(255) DEFAULT NULL,
  `betreuer_1` varchar(7) DEFAULT NULL,
  `betreuer_2` varchar(7) DEFAULT NULL,
  `pruefer_1` varchar(7) DEFAULT NULL,
  `pruefer_2` varchar(7) DEFAULT NULL,
  `students` varchar(255) DEFAULT NULL,
  `title_temp` varchar(255) DEFAULT NULL,
  `title_en` varchar(255) DEFAULT NULL,
  `title_de` varchar(255) DEFAULT NULL,
  `date_beginn` date DEFAULT NULL,
  `date_abgabe` date DEFAULT NULL,
  `cooperative` int DEFAULT '0',
  `company_name` varchar(255) DEFAULT NULL,
  `company_operate` varchar(255) DEFAULT NULL,
  `company_type` varchar(255) DEFAULT NULL,
  `created_by` int DEFAULT NULL,
  `language` int NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `lehre__project_studies_studiengang`
--

CREATE TABLE `lehre__project_studies_studiengang` (
  `id` int NOT NULL,
  `active` int DEFAULT '1',
  `studiengang` int DEFAULT NULL,
  `abschlussid` int DEFAULT NULL,
  `module` varchar(6) DEFAULT NULL,
  `zulassung` int DEFAULT '0',
  `meldung` int DEFAULT '1',
  `questionnaire` int DEFAULT '1',
  `allow_multiple` tinyint(1) DEFAULT '1',
  `questions` varchar(255) DEFAULT NULL,
  `type_deputat` int DEFAULT NULL,
  `anschrift` text,
  `ansprechpartner` varchar(255) DEFAULT NULL,
  `ansprechpartner_mail` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `lehre__pruefberechtigte`
--

CREATE TABLE `lehre__pruefberechtigte` (
  `user_id` int DEFAULT NULL,
  `studiengang_id` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `lehre__pruefungen`
--

CREATE TABLE `lehre__pruefungen` (
  `lehrstuhl` int DEFAULT NULL,
  `pruefnr` varchar(20) DEFAULT NULL,
  `modulnr` varchar(20) DEFAULT NULL,
  `prueftitel` varchar(255) DEFAULT NULL,
  `semester` int DEFAULT NULL,
  `modulcredits` decimal(3,1) DEFAULT NULL,
  `pruefcredits` decimal(3,1) DEFAULT NULL,
  `anzteilnehmerges` int DEFAULT NULL,
  `anzteilnehmerbewertet` int DEFAULT NULL,
  `import` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `lehre__pruefungen_anrechnung`
--

CREATE TABLE `lehre__pruefungen_anrechnung` (
  `lehrstuhl` int DEFAULT NULL,
  `pruefung` varchar(20) DEFAULT NULL,
  `faktor` decimal(3,2) DEFAULT NULL,
  `semesterid` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `lehre__pruefungen_import`
--

CREATE TABLE `lehre__pruefungen_import` (
  `id` int NOT NULL,
  `title` varchar(255) DEFAULT NULL,
  `timestamp` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `edited` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `lehre__questionnaire_answers`
--

CREATE TABLE `lehre__questionnaire_answers` (
  `thesis_id` int DEFAULT NULL,
  `question_id` int DEFAULT NULL,
  `answer` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `lehre__questionnaire_goals`
--

CREATE TABLE `lehre__questionnaire_goals` (
  `id` int NOT NULL,
  `active` int DEFAULT '1',
  `goal` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `lehre__questionnaire_objectives`
--

CREATE TABLE `lehre__questionnaire_objectives` (
  `id` int NOT NULL,
  `active` int DEFAULT '1',
  `goal` int DEFAULT NULL,
  `objective` text
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `lehre__questionnaire_ps_answers`
--

CREATE TABLE `lehre__questionnaire_ps_answers` (
  `thesis_id` int DEFAULT NULL,
  `student_id` int DEFAULT NULL,
  `question_id` int DEFAULT NULL,
  `answer` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `lehre__questionnaire_ps_goals`
--

CREATE TABLE `lehre__questionnaire_ps_goals` (
  `id` int NOT NULL,
  `active` int DEFAULT '1',
  `goal` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `lehre__questionnaire_ps_objectives`
--

CREATE TABLE `lehre__questionnaire_ps_objectives` (
  `id` int NOT NULL,
  `active` int DEFAULT '1',
  `goal` int DEFAULT NULL,
  `objective` text
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `lehre__questionnaire_ps_questions`
--

CREATE TABLE `lehre__questionnaire_ps_questions` (
  `id` int NOT NULL,
  `active` int DEFAULT '1',
  `objective_id` int DEFAULT NULL,
  `question` text,
  `option0` text,
  `option1` text,
  `option2` text,
  `option3` text,
  `option4` text
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `lehre__questionnaire_questions`
--

CREATE TABLE `lehre__questionnaire_questions` (
  `id` int NOT NULL,
  `active` int DEFAULT '1',
  `objective_id` int DEFAULT NULL,
  `question` text,
  `option0` text,
  `option1` text,
  `option2` text,
  `option3` text,
  `option4` text
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `lehre__vertiefungbi__auswahl`
--

CREATE TABLE `lehre__vertiefungbi__auswahl` (
  `id` int NOT NULL,
  `active` int DEFAULT '1',
  `vertiefung` varchar(255) DEFAULT NULL,
  `querschnitt` int DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `lehre__vertiefungbi__ls2vert`
--

CREATE TABLE `lehre__vertiefungbi__ls2vert` (
  `id` int NOT NULL,
  `lsid` int DEFAULT NULL,
  `vertid` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `lehre__vertiefungbi__meldung`
--

CREATE TABLE `lehre__vertiefungbi__meldung` (
  `id` int NOT NULL,
  `active` int DEFAULT '1',
  `round_id` int DEFAULT NULL,
  `matrikel` int DEFAULT NULL,
  `bewerbernummer` varchar(10) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `lastname` varchar(255) DEFAULT NULL,
  `firstname` varchar(255) DEFAULT NULL,
  `vertiefung_1` int DEFAULT NULL,
  `vertiefung_2` int DEFAULT NULL,
  `vertiefung_3` int DEFAULT NULL,
  `vertiefung_4` int DEFAULT NULL,
  `timestamp` int DEFAULT NULL,
  `submithash` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `lehre__vertiefungbi__rounds`
--

CREATE TABLE `lehre__vertiefungbi__rounds` (
  `id` int NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `sorted_name` varchar(255) DEFAULT NULL,
  `timelimit` bigint DEFAULT NULL,
  `active` tinyint(1) DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `lehrstuhl`
--

CREATE TABLE `lehrstuhl` (
  `id` int NOT NULL,
  `active` int DEFAULT '1',
  `lrz` varchar(7) DEFAULT NULL,
  `web` varchar(20) DEFAULT NULL,
  `tumonline_orgid` int DEFAULT NULL,
  `kostenstelle` varchar(10) DEFAULT NULL,
  `organisationseinheit` int DEFAULT NULL,
  `orgeinheit_kuerzel` int DEFAULT NULL,
  `mediatumid` int DEFAULT NULL,
  `department` int DEFAULT '1',
  `name` varchar(255) DEFAULT NULL,
  `shortname` varchar(50) DEFAULT NULL,
  `leitung` varchar(200) DEFAULT NULL,
  `leitung_id` int DEFAULT NULL,
  `manager` int DEFAULT NULL,
  `central_teaching` int DEFAULT '0',
  `deputat_req` int DEFAULT '1',
  `kennzahlen_req` int DEFAULT '1',
  `kennzahlen_delegate` int DEFAULT '0',
  `weight_rotation` decimal(4,2) DEFAULT '1.00',
  `drittmittelantraege_req` int DEFAULT '1',
  `codeofconduct` int DEFAULT '0',
  `mailpattern` varchar(50) DEFAULT NULL,
  `dns_zone` varchar(50) DEFAULT NULL,
  `comment` text
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `modules__application_round`
--

CREATE TABLE `modules__application_round` (
  `id` int NOT NULL,
  `active` int DEFAULT '1',
  `name` varchar(255) DEFAULT NULL,
  `sorted_name` varchar(255) DEFAULT NULL,
  `timelimit` bigint DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `modules__courses`
--

CREATE TABLE `modules__courses` (
  `id` int NOT NULL,
  `active` int DEFAULT NULL,
  `lv_number` varchar(255) DEFAULT '',
  `course_name` varchar(255) DEFAULT '',
  `sws` int DEFAULT NULL,
  `type` int DEFAULT NULL,
  `cycle` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `modules__exam_properties`
--

CREATE TABLE `modules__exam_properties` (
  `id` int NOT NULL,
  `active` int DEFAULT NULL,
  `name` varchar(255) DEFAULT NULL,
  `name_en` varchar(255) DEFAULT NULL,
  `name_de` varchar(255) DEFAULT NULL,
  `type` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `modules__exam_type`
--

CREATE TABLE `modules__exam_type` (
  `id` int NOT NULL,
  `active` int DEFAULT NULL,
  `name` varchar(255) DEFAULT NULL,
  `name_en` varchar(255) DEFAULT NULL,
  `name_de` varchar(255) DEFAULT NULL,
  `properties` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `modules__extension`
--

CREATE TABLE `modules__extension` (
  `id` int NOT NULL,
  `active` int DEFAULT '1',
  `round_id` int DEFAULT NULL,
  `dozent_id` int DEFAULT NULL,
  `teilnehmer` int DEFAULT '0',
  `prueffaelle` int DEFAULT '0',
  `file_personalbogen` varchar(255) DEFAULT NULL,
  `file_additionaldata` varchar(255) DEFAULT NULL,
  `edit` int DEFAULT NULL,
  `timestamp` bigint DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `modules__module`
--

CREATE TABLE `modules__module` (
  `id` int NOT NULL,
  `active` int DEFAULT '1',
  `status` int DEFAULT '-2',
  `prop_round` int DEFAULT NULL,
  `module_nr` varchar(255) DEFAULT NULL,
  `module_name_en` varchar(255) DEFAULT NULL,
  `module_name_de` varchar(255) DEFAULT NULL,
  `questionnaire_filled` int DEFAULT '0',
  `date_abgabe` date DEFAULT NULL,
  `type` int DEFAULT NULL,
  `neu_alte` int NOT NULL DEFAULT '1',
  `studiengang_entry` varchar(50) DEFAULT NULL,
  `specialization` varchar(50) DEFAULT NULL,
  `user_id` int DEFAULT NULL,
  `lehrstuhl_id` int DEFAULT NULL,
  `department_id` int DEFAULT NULL,
  `in_charge` varchar(255) DEFAULT NULL,
  `pruefung_id` varchar(255) DEFAULT NULL,
  `course_id` varchar(255) DEFAULT NULL,
  `modulnr` varchar(20) DEFAULT NULL,
  `bezeichnung_de` varchar(255) DEFAULT NULL,
  `bezeichnung_en` varchar(255) DEFAULT NULL,
  `niveau` int DEFAULT NULL,
  `dauer` int DEFAULT NULL,
  `haeufigkeit` int DEFAULT NULL,
  `sprache` int DEFAULT NULL,
  `credits` int DEFAULT NULL,
  `sws` int DEFAULT NULL,
  `cycle` int DEFAULT NULL,
  `questionnaire_set` int DEFAULT NULL,
  `gesamtstunden` int DEFAULT NULL,
  `praesenzstunden` int DEFAULT NULL,
  `eigenstudiumsstunden` int DEFAULT NULL,
  `room` varchar(50) DEFAULT NULL,
  `tel` varchar(50) DEFAULT NULL,
  `email` varchar(50) DEFAULT NULL,
  `zielgruppe` varchar(255) DEFAULT '',
  `voraussetzung` varchar(255) DEFAULT '',
  `bewerbungsprozess` varchar(255) DEFAULT '',
  `inhalt` varchar(255) DEFAULT '',
  `lehr_lern_methode` varchar(255) DEFAULT '',
  `wissenskompetenz` varchar(255) DEFAULT '',
  `zeitplan` varchar(255) DEFAULT '',
  `medien` varchar(255) DEFAULT '',
  `literatur` varchar(255) DEFAULT '',
  `nachhaltigkeit` int DEFAULT NULL,
  `sdg_percent` int DEFAULT NULL,
  `sdg_entries` varchar(255) DEFAULT '',
  `page` int DEFAULT '0',
  `course_count` int DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `modules__pruefung`
--

CREATE TABLE `modules__pruefung` (
  `id` int NOT NULL,
  `active` int NOT NULL DEFAULT '1',
  `exam_type` int DEFAULT NULL,
  `property_ids` varchar(255) DEFAULT NULL,
  `duration` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `modules__pruefung_elements`
--

CREATE TABLE `modules__pruefung_elements` (
  `id` int NOT NULL,
  `pruefung_id` int DEFAULT NULL,
  `description_en` varchar(255) DEFAULT NULL,
  `description_de` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `modules__questionnaire`
--

CREATE TABLE `modules__questionnaire` (
  `id` int NOT NULL,
  `active` int DEFAULT '1',
  `studiengang` int DEFAULT NULL,
  `shortdesc` varchar(255) DEFAULT NULL,
  `type` int DEFAULT NULL,
  `abschlussid` int DEFAULT NULL,
  `type_duration` int DEFAULT NULL,
  `duration_unit` varchar(10) DEFAULT 'month',
  `zulassung` int DEFAULT '0',
  `meldung` int DEFAULT '1',
  `graded_presentation` int DEFAULT '0',
  `questionnaire` int DEFAULT '0',
  `ft_ranking` int DEFAULT '0',
  `questions` varchar(255) DEFAULT NULL,
  `type_deputat` int DEFAULT NULL,
  `central_upload` int DEFAULT '0',
  `anschrift` text,
  `ansprechpartner` varchar(255) DEFAULT NULL,
  `ansprechpartner_mail` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `modules__questionnaire_answers`
--

CREATE TABLE `modules__questionnaire_answers` (
  `module_id` int DEFAULT NULL,
  `question_id` int DEFAULT NULL,
  `answer` int DEFAULT NULL,
  `yesno` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `modules__questionnaire_questions`
--

CREATE TABLE `modules__questionnaire_questions` (
  `id` int NOT NULL,
  `active` int DEFAULT '1',
  `question` text
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `modules__sdg_entries`
--

CREATE TABLE `modules__sdg_entries` (
  `id` int NOT NULL,
  `active` int DEFAULT NULL,
  `sdg_1` int DEFAULT NULL,
  `sdg_2` int DEFAULT NULL,
  `sdg_3` int DEFAULT NULL,
  `sdg_4` int DEFAULT NULL,
  `sdg_5` int DEFAULT NULL,
  `sdg_6` int DEFAULT NULL,
  `sdg_7` int DEFAULT NULL,
  `sdg_8` int DEFAULT NULL,
  `sdg_9` int DEFAULT NULL,
  `sdg_10` int DEFAULT NULL,
  `sdg_11` int DEFAULT NULL,
  `sdg_12` int DEFAULT NULL,
  `sdg_13` int DEFAULT NULL,
  `sdg_14` int DEFAULT NULL,
  `sdg_15` int DEFAULT NULL,
  `sdg_16` int DEFAULT NULL,
  `sdg_17` int DEFAULT NULL,
  `sdg_percent` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `modules__sdg_mgmt`
--

CREATE TABLE `modules__sdg_mgmt` (
  `id` int NOT NULL,
  `active` int DEFAULT NULL,
  `active_modul` int DEFAULT '1',
  `sdg_name_en` varchar(255) DEFAULT NULL,
  `sdg_name_de` varchar(255) DEFAULT NULL,
  `edited_by` varchar(255) DEFAULT NULL,
  `org` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `modules__specialization_mgmt`
--

CREATE TABLE `modules__specialization_mgmt` (
  `id` int NOT NULL,
  `active` int DEFAULT '1',
  `studiengang` varchar(255) DEFAULT NULL,
  `degreelevel` int DEFAULT NULL,
  `specialisation` varchar(255) DEFAULT NULL,
  `abbreviation` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `modules__studiengang`
--

CREATE TABLE `modules__studiengang` (
  `id` int NOT NULL,
  `studiengang` int DEFAULT NULL,
  `degreelevel` int DEFAULT NULL,
  `active` int DEFAULT '1',
  `specialisation` varchar(255) DEFAULT NULL,
  `aol` int DEFAULT '0',
  `aol_questions` varchar(255) DEFAULT NULL,
  `ansprechpartner` varchar(255) DEFAULT NULL,
  `ansprechpartner_mail` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `modules__studiengang_entries`
--

CREATE TABLE `modules__studiengang_entries` (
  `id` int NOT NULL,
  `lms` int DEFAULT NULL,
  `specialisation` varchar(255) DEFAULT NULL,
  `active` int DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `rights__categories`
--

CREATE TABLE `rights__categories` (
  `id` int NOT NULL,
  `sorted` int DEFAULT NULL,
  `active` int DEFAULT '1',
  `title` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `rights__overview`
--

CREATE TABLE `rights__overview` (
  `id` int NOT NULL,
  `active` int DEFAULT '1',
  `category` int DEFAULT NULL,
  `central_teaching` int DEFAULT '0',
  `comment_required` int DEFAULT '0',
  `title` varchar(255) DEFAULT NULL,
  `description` text,
  `internal_note` text,
  `max_duration` int DEFAULT NULL,
  `contact_mail` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `rights__requests`
--

CREATE TABLE `rights__requests` (
  `id` int NOT NULL,
  `active` int DEFAULT '1',
  `chair` int DEFAULT NULL,
  `user_id` int DEFAULT NULL,
  `right_id` int DEFAULT NULL,
  `requested_limit` date DEFAULT NULL,
  `comment` text,
  `request_initiated` datetime DEFAULT NULL,
  `approved` int DEFAULT '0',
  `approved_by` int DEFAULT NULL,
  `approved_comment` text,
  `status` int DEFAULT '1',
  `log` text
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `rotation__assigned`
--

CREATE TABLE `rotation__assigned` (
  `lehrstuhl_id` int DEFAULT NULL,
  `rotation_id` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `rotation__lists`
--

CREATE TABLE `rotation__lists` (
  `id` int NOT NULL,
  `active` int DEFAULT '1',
  `tag` varchar(50) DEFAULT NULL,
  `text` varchar(255) DEFAULT NULL,
  `faktor` int DEFAULT '1',
  `amount` int DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `rotation__zuteilung`
--

CREATE TABLE `rotation__zuteilung` (
  `id` int NOT NULL,
  `lehrstuhl_id` int DEFAULT NULL,
  `rotation_id` int DEFAULT NULL,
  `year` int DEFAULT NULL,
  `slot` int DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `semester`
--

CREATE TABLE `semester` (
  `semesterid` int NOT NULL,
  `active` tinyint(1) DEFAULT '1',
  `title` varchar(255) DEFAULT NULL,
  `startdate` date DEFAULT NULL,
  `enddate` date DEFAULT NULL,
  `tumonline_semester` char(1) DEFAULT NULL,
  `tumonline_short` varchar(3) DEFAULT NULL,
  `eva_id` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `source__course2person`
--

CREATE TABLE `source__course2person` (
  `courseSourceID` int NOT NULL,
  `personID` varchar(16) NOT NULL,
  `roleID` varchar(2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `source__courses`
--

CREATE TABLE `source__courses` (
  `id` int NOT NULL,
  `courseID` int NOT NULL,
  `courseCode` varchar(15) NOT NULL,
  `orgUnitID` int NOT NULL,
  `credits_hoursPerWeek` int NOT NULL,
  `courseName` varchar(255) NOT NULL,
  `teachingTerm` int NOT NULL,
  `teachingActivityID` varchar(2) NOT NULL,
  `registeredStudents` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `source__person2org`
--

CREATE TABLE `source__person2org` (
  `personID` varchar(16) NOT NULL,
  `orgUnitID` int NOT NULL,
  `roleID` varchar(10) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `source__persons`
--

CREATE TABLE `source__persons` (
  `personID` varchar(16) NOT NULL,
  `tumID` varchar(7) NOT NULL,
  `name_given` varchar(200) NOT NULL,
  `name_family` varchar(200) NOT NULL,
  `title` varchar(20) NOT NULL,
  `email` varchar(200) NOT NULL,
  `display_name` varchar(255) NOT NULL,
  `last_seen` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `studiengang`
--

CREATE TABLE `studiengang` (
  `id` int NOT NULL,
  `active` int DEFAULT '1',
  `name` varchar(255) DEFAULT NULL,
  `short` varchar(10) DEFAULT NULL,
  `pruefberechtigte` varchar(255) DEFAULT NULL,
  `last_sync` date DEFAULT NULL,
  `kennzahl` int DEFAULT NULL,
  `tumonline_id` int DEFAULT NULL,
  `org_id` varchar(7) DEFAULT NULL,
  `buendel` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 PACK_KEYS=0;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `studiengang_buendel`
--

CREATE TABLE `studiengang_buendel` (
  `id` int NOT NULL,
  `active` int DEFAULT '1',
  `title` varchar(255) DEFAULT NULL,
  `tumonline_id` int DEFAULT NULL,
  `org_id` varchar(7) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `user`
--

CREATE TABLE `user` (
  `id` int NOT NULL,
  `username` varchar(7) DEFAULT NULL,
  `matrikel` int DEFAULT NULL,
  `firstname` varchar(255) DEFAULT NULL,
  `lastname` varchar(255) DEFAULT NULL,
  `contact_name` varchar(255) DEFAULT NULL,
  `contact_mail` varchar(200) DEFAULT NULL,
  `contact_phone` varchar(50) DEFAULT NULL,
  `org` varchar(7) DEFAULT 'TUS2000',
  `org2` varchar(7) DEFAULT '',
  `last_ip` varchar(50) DEFAULT NULL,
  `last_active` int DEFAULT '0',
  `user_session` varchar(100) DEFAULT NULL,
  `user_type` int DEFAULT '1',
  `lang` char(2) DEFAULT 'de'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `user__admin`
--

CREATE TABLE `user__admin` (
  `id` int NOT NULL,
  `user_id` int DEFAULT NULL,
  `active` tinyint(1) DEFAULT '0',
  `comment` text,
  `opt_org` int DEFAULT NULL,
  `user_type` int DEFAULT '2',
  `rights` varchar(255) DEFAULT NULL,
  `study_responsible` varchar(255) DEFAULT NULL,
  `right_until` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `user__org`
--

CREATE TABLE `user__org` (
  `id` int NOT NULL,
  `active` int DEFAULT '1',
  `user_id` int DEFAULT NULL,
  `org` int DEFAULT NULL,
  `last_used` int DEFAULT '0',
  `last_used_ts` bigint DEFAULT NULL,
  `main` int DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `vorlesung_type`
--

CREATE TABLE `vorlesung_type` (
  `id` int NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `eva_id` int DEFAULT NULL,
  `active` int DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Indizes der exportierten Tabellen
--

--
-- Indizes für die Tabelle `abschluss_mgmt`
--
ALTER TABLE `abschluss_mgmt`
  ADD PRIMARY KEY (`id`);

--
-- Indizes für die Tabelle `api__logs`
--
ALTER TABLE `api__logs`
  ADD PRIMARY KEY (`id`);

--
-- Indizes für die Tabelle `cip__bookings`
--
ALTER TABLE `cip__bookings`
  ADD PRIMARY KEY (`id`);

--
-- Indizes für die Tabelle `cip__computers`
--
ALTER TABLE `cip__computers`
  ADD PRIMARY KEY (`id`);

--
-- Indizes für die Tabelle `cip__migration_request`
--
ALTER TABLE `cip__migration_request`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `ls_id` (`ls_id`);

--
-- Indizes für die Tabelle `cip__reservations`
--
ALTER TABLE `cip__reservations`
  ADD PRIMARY KEY (`id`);

--
-- Indizes für die Tabelle `code_of_conduct`
--
ALTER TABLE `code_of_conduct`
  ADD PRIMARY KEY (`id`);

--
-- Indizes für die Tabelle `config__contact`
--
ALTER TABLE `config__contact`
  ADD PRIMARY KEY (`id`);

--
-- Indizes für die Tabelle `config__defaultorg`
--
ALTER TABLE `config__defaultorg`
  ADD PRIMARY KEY (`id`);

--
-- Indizes für die Tabelle `config__gradorg`
--
ALTER TABLE `config__gradorg`
  ADD PRIMARY KEY (`id`);

--
-- Indizes für die Tabelle `config__mail`
--
ALTER TABLE `config__mail`
  ADD UNIQUE KEY `title` (`title`);

--
-- Indizes für die Tabelle `config__menu`
--
ALTER TABLE `config__menu`
  ADD UNIQUE KEY `module` (`module`);

--
-- Indizes für die Tabelle `department`
--
ALTER TABLE `department`
  ADD PRIMARY KEY (`id`);

--
-- Indizes für die Tabelle `drittmittelantraege`
--
ALTER TABLE `drittmittelantraege`
  ADD PRIMARY KEY (`id`);

--
-- Indizes für die Tabelle `evaluation__round`
--
ALTER TABLE `evaluation__round`
  ADD PRIMARY KEY (`id`);

--
-- Indizes für die Tabelle `evaluation__toeva`
--
ALTER TABLE `evaluation__toeva`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `tumonline` (`tumonline`);

--
-- Indizes für die Tabelle `evaluation__veranstaltung`
--
ALTER TABLE `evaluation__veranstaltung`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `internal_unique` (`internal_unique`);

--
-- Indizes für die Tabelle `feiertage`
--
ALTER TABLE `feiertage`
  ADD PRIMARY KEY (`id`);

--
-- Indizes für die Tabelle `filemanager__files`
--
ALTER TABLE `filemanager__files`
  ADD PRIMARY KEY (`id`);

--
-- Indizes für die Tabelle `grading_sys`
--
ALTER TABLE `grading_sys`
  ADD PRIMARY KEY (`id`);

--
-- Indizes für die Tabelle `hiwis`
--
ALTER TABLE `hiwis`
  ADD PRIMARY KEY (`id`);

--
-- Indizes für die Tabelle `hiwis__leave__requests`
--
ALTER TABLE `hiwis__leave__requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `hiwis__leave__requests_hiwi_id_fk` (`hiwi_id`);

--
-- Indizes für die Tabelle `hiwis__working_hours`
--
ALTER TABLE `hiwis__working_hours`
  ADD PRIMARY KEY (`id`),
  ADD KEY `hiwis__working_hours_hiwi_id_fk` (`hiwi_id`);

--
-- Indizes für die Tabelle `internship`
--
ALTER TABLE `internship`
  ADD PRIMARY KEY (`id`);

--
-- Indizes für die Tabelle `internship__fields`
--
ALTER TABLE `internship__fields`
  ADD PRIMARY KEY (`id`);

--
-- Indizes für die Tabelle `lang__config`
--
ALTER TABLE `lang__config`
  ADD UNIQUE KEY `lang` (`lang`);

--
-- Indizes für die Tabelle `lang__content`
--
ALTER TABLE `lang__content`
  ADD PRIMARY KEY (`id`);

--
-- Indizes für die Tabelle `lehrauftrag__config`
--
ALTER TABLE `lehrauftrag__config`
  ADD UNIQUE KEY `config` (`config`);

--
-- Indizes für die Tabelle `lehrauftrag__dozenten`
--
ALTER TABLE `lehrauftrag__dozenten`
  ADD PRIMARY KEY (`id`);

--
-- Indizes für die Tabelle `lehrauftrag__dozenten_logs`
--
ALTER TABLE `lehrauftrag__dozenten_logs`
  ADD PRIMARY KEY (`id`);

--
-- Indizes für die Tabelle `lehrauftrag__round`
--
ALTER TABLE `lehrauftrag__round`
  ADD PRIMARY KEY (`id`);

--
-- Indizes für die Tabelle `lehrauftrag__verlaengerung`
--
ALTER TABLE `lehrauftrag__verlaengerung`
  ADD PRIMARY KEY (`id`);

--
-- Indizes für die Tabelle `lehrdeputat__amtsbezeichnung`
--
ALTER TABLE `lehrdeputat__amtsbezeichnung`
  ADD PRIMARY KEY (`id`);

--
-- Indizes für die Tabelle `lehrdeputat__arbeiten`
--
ALTER TABLE `lehrdeputat__arbeiten`
  ADD PRIMARY KEY (`id`);

--
-- Indizes für die Tabelle `lehrdeputat__lv_category`
--
ALTER TABLE `lehrdeputat__lv_category`
  ADD PRIMARY KEY (`id`);

--
-- Indizes für die Tabelle `lehrdeputat__lv_user`
--
ALTER TABLE `lehrdeputat__lv_user`
  ADD PRIMARY KEY (`id`);

--
-- Indizes für die Tabelle `lehrdeputat__round`
--
ALTER TABLE `lehrdeputat__round`
  ADD PRIMARY KEY (`id`);

--
-- Indizes für die Tabelle `lehrdeputat__sa_category`
--
ALTER TABLE `lehrdeputat__sa_category`
  ADD PRIMARY KEY (`id`);

--
-- Indizes für die Tabelle `lehrdeputat__submitted`
--
ALTER TABLE `lehrdeputat__submitted`
  ADD PRIMARY KEY (`id`);

--
-- Indizes für die Tabelle `lehrdeputat__user`
--
ALTER TABLE `lehrdeputat__user`
  ADD PRIMARY KEY (`id`);

--
-- Indizes für die Tabelle `lehrdeputat__veranstaltungen`
--
ALTER TABLE `lehrdeputat__veranstaltungen`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `id` (`id`);

--
-- Indizes für die Tabelle `lehre__abschlussarbeiten`
--
ALTER TABLE `lehre__abschlussarbeiten`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_betreuer` (`betreuer`),
  ADD KEY `fk_betreuer_2` (`betreuer_2`),
  ADD KEY `fk_pruefer_1` (`pruefer_1`),
  ADD KEY `fk_pruefer_2` (`pruefer_2`);

--
-- Indizes für die Tabelle `lehre__abschlussarbeiten_logs`
--
ALTER TABLE `lehre__abschlussarbeiten_logs`
  ADD PRIMARY KEY (`id`);

--
-- Indizes für die Tabelle `lehre__abschlussarbeiten_offer`
--
ALTER TABLE `lehre__abschlussarbeiten_offer`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_username` (`username`);

--
-- Indizes für die Tabelle `lehre__abschlussarbeiten_offer_logs`
--
ALTER TABLE `lehre__abschlussarbeiten_offer_logs`
  ADD PRIMARY KEY (`id`);

--
-- Indizes für die Tabelle `lehre__abschlussarbeiten_offer_students`
--
ALTER TABLE `lehre__abschlussarbeiten_offer_students`
  ADD PRIMARY KEY (`id`),
  ADD KEY `thesis_offer_id` (`thesis_offer_id`),
  ADD KEY `fk_username` (`username`);

--
-- Indizes für die Tabelle `lehre__abschlussarbeiten_studiengang`
--
ALTER TABLE `lehre__abschlussarbeiten_studiengang`
  ADD PRIMARY KEY (`id`);

--
-- Indizes für die Tabelle `lehre__preise__abschluss`
--
ALTER TABLE `lehre__preise__abschluss`
  ADD PRIMARY KEY (`id`);

--
-- Indizes für die Tabelle `lehre__preise__awards`
--
ALTER TABLE `lehre__preise__awards`
  ADD PRIMARY KEY (`id`);

--
-- Indizes für die Tabelle `lehre__preise__nominations`
--
ALTER TABLE `lehre__preise__nominations`
  ADD PRIMARY KEY (`id`);

--
-- Indizes für die Tabelle `lehre__preise__rounds`
--
ALTER TABLE `lehre__preise__rounds`
  ADD PRIMARY KEY (`id`);

--
-- Indizes für die Tabelle `lehre__projects_offer`
--
ALTER TABLE `lehre__projects_offer`
  ADD PRIMARY KEY (`id`),
  ADD KEY `lehre__projects_offer_students_username_fk` (`username`);

--
-- Indizes für die Tabelle `lehre__projects_offer_logs`
--
ALTER TABLE `lehre__projects_offer_logs`
  ADD PRIMARY KEY (`id`);

--
-- Indizes für die Tabelle `lehre__projects_offer_students`
--
ALTER TABLE `lehre__projects_offer_students`
  ADD PRIMARY KEY (`id`),
  ADD KEY `project_offer_id` (`project_offer_id`),
  ADD KEY `lehre__projects_offer_students_username_fk` (`username`);

--
-- Indizes für die Tabelle `lehre__project_studies`
--
ALTER TABLE `lehre__project_studies`
  ADD PRIMARY KEY (`studentid`);

--
-- Indizes für die Tabelle `lehre__project_studies_link`
--
ALTER TABLE `lehre__project_studies_link`
  ADD PRIMARY KEY (`id`);

--
-- Indizes für die Tabelle `lehre__project_studies_studiengang`
--
ALTER TABLE `lehre__project_studies_studiengang`
  ADD PRIMARY KEY (`id`);

--
-- Indizes für die Tabelle `lehre__pruefungen_import`
--
ALTER TABLE `lehre__pruefungen_import`
  ADD PRIMARY KEY (`id`);

--
-- Indizes für die Tabelle `lehre__questionnaire_goals`
--
ALTER TABLE `lehre__questionnaire_goals`
  ADD PRIMARY KEY (`id`);

--
-- Indizes für die Tabelle `lehre__questionnaire_objectives`
--
ALTER TABLE `lehre__questionnaire_objectives`
  ADD PRIMARY KEY (`id`);

--
-- Indizes für die Tabelle `lehre__questionnaire_ps_goals`
--
ALTER TABLE `lehre__questionnaire_ps_goals`
  ADD PRIMARY KEY (`id`);

--
-- Indizes für die Tabelle `lehre__questionnaire_ps_objectives`
--
ALTER TABLE `lehre__questionnaire_ps_objectives`
  ADD PRIMARY KEY (`id`);

--
-- Indizes für die Tabelle `lehre__questionnaire_ps_questions`
--
ALTER TABLE `lehre__questionnaire_ps_questions`
  ADD PRIMARY KEY (`id`);

--
-- Indizes für die Tabelle `lehre__questionnaire_questions`
--
ALTER TABLE `lehre__questionnaire_questions`
  ADD PRIMARY KEY (`id`);

--
-- Indizes für die Tabelle `lehre__vertiefungbi__auswahl`
--
ALTER TABLE `lehre__vertiefungbi__auswahl`
  ADD PRIMARY KEY (`id`);

--
-- Indizes für die Tabelle `lehre__vertiefungbi__ls2vert`
--
ALTER TABLE `lehre__vertiefungbi__ls2vert`
  ADD PRIMARY KEY (`id`);

--
-- Indizes für die Tabelle `lehre__vertiefungbi__meldung`
--
ALTER TABLE `lehre__vertiefungbi__meldung`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `submithash` (`submithash`);

--
-- Indizes für die Tabelle `lehre__vertiefungbi__rounds`
--
ALTER TABLE `lehre__vertiefungbi__rounds`
  ADD PRIMARY KEY (`id`);

--
-- Indizes für die Tabelle `lehrstuhl`
--
ALTER TABLE `lehrstuhl`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `lrz` (`lrz`);

--
-- Indizes für die Tabelle `modules__application_round`
--
ALTER TABLE `modules__application_round`
  ADD PRIMARY KEY (`id`);

--
-- Indizes für die Tabelle `modules__courses`
--
ALTER TABLE `modules__courses`
  ADD PRIMARY KEY (`id`);

--
-- Indizes für die Tabelle `modules__exam_properties`
--
ALTER TABLE `modules__exam_properties`
  ADD PRIMARY KEY (`id`);

--
-- Indizes für die Tabelle `modules__exam_type`
--
ALTER TABLE `modules__exam_type`
  ADD PRIMARY KEY (`id`);

--
-- Indizes für die Tabelle `modules__extension`
--
ALTER TABLE `modules__extension`
  ADD PRIMARY KEY (`id`);

--
-- Indizes für die Tabelle `modules__module`
--
ALTER TABLE `modules__module`
  ADD PRIMARY KEY (`id`);

--
-- Indizes für die Tabelle `modules__pruefung`
--
ALTER TABLE `modules__pruefung`
  ADD PRIMARY KEY (`id`);

--
-- Indizes für die Tabelle `modules__pruefung_elements`
--
ALTER TABLE `modules__pruefung_elements`
  ADD PRIMARY KEY (`id`);

--
-- Indizes für die Tabelle `modules__questionnaire`
--
ALTER TABLE `modules__questionnaire`
  ADD PRIMARY KEY (`id`);

--
-- Indizes für die Tabelle `modules__questionnaire_questions`
--
ALTER TABLE `modules__questionnaire_questions`
  ADD PRIMARY KEY (`id`);

--
-- Indizes für die Tabelle `modules__sdg_entries`
--
ALTER TABLE `modules__sdg_entries`
  ADD PRIMARY KEY (`id`);

--
-- Indizes für die Tabelle `modules__sdg_mgmt`
--
ALTER TABLE `modules__sdg_mgmt`
  ADD PRIMARY KEY (`id`);

--
-- Indizes für die Tabelle `modules__specialization_mgmt`
--
ALTER TABLE `modules__specialization_mgmt`
  ADD PRIMARY KEY (`id`);

--
-- Indizes für die Tabelle `modules__studiengang`
--
ALTER TABLE `modules__studiengang`
  ADD PRIMARY KEY (`id`);

--
-- Indizes für die Tabelle `modules__studiengang_entries`
--
ALTER TABLE `modules__studiengang_entries`
  ADD PRIMARY KEY (`id`);

--
-- Indizes für die Tabelle `rights__categories`
--
ALTER TABLE `rights__categories`
  ADD PRIMARY KEY (`id`);

--
-- Indizes für die Tabelle `rights__overview`
--
ALTER TABLE `rights__overview`
  ADD PRIMARY KEY (`id`);

--
-- Indizes für die Tabelle `rights__requests`
--
ALTER TABLE `rights__requests`
  ADD PRIMARY KEY (`id`);

--
-- Indizes für die Tabelle `rotation__lists`
--
ALTER TABLE `rotation__lists`
  ADD PRIMARY KEY (`id`);

--
-- Indizes für die Tabelle `rotation__zuteilung`
--
ALTER TABLE `rotation__zuteilung`
  ADD PRIMARY KEY (`id`);

--
-- Indizes für die Tabelle `semester`
--
ALTER TABLE `semester`
  ADD PRIMARY KEY (`semesterid`),
  ADD UNIQUE KEY `tumonline_short` (`tumonline_short`);

--
-- Indizes für die Tabelle `source__courses`
--
ALTER TABLE `source__courses`
  ADD PRIMARY KEY (`id`);

--
-- Indizes für die Tabelle `source__persons`
--
ALTER TABLE `source__persons`
  ADD UNIQUE KEY `personID` (`personID`),
  ADD UNIQUE KEY `tumID` (`tumID`);

--
-- Indizes für die Tabelle `studiengang`
--
ALTER TABLE `studiengang`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`,`short`);

--
-- Indizes für die Tabelle `studiengang_buendel`
--
ALTER TABLE `studiengang_buendel`
  ADD PRIMARY KEY (`id`);

--
-- Indizes für die Tabelle `user`
--
ALTER TABLE `user`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `matrikel` (`matrikel`);

--
-- Indizes für die Tabelle `user__admin`
--
ALTER TABLE `user__admin`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`);

--
-- Indizes für die Tabelle `user__org`
--
ALTER TABLE `user__org`
  ADD PRIMARY KEY (`id`);

--
-- Indizes für die Tabelle `vorlesung_type`
--
ALTER TABLE `vorlesung_type`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT für exportierte Tabellen
--

--
-- AUTO_INCREMENT für Tabelle `abschluss_mgmt`
--
ALTER TABLE `abschluss_mgmt`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `api__logs`
--
ALTER TABLE `api__logs`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `cip__bookings`
--
ALTER TABLE `cip__bookings`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `cip__computers`
--
ALTER TABLE `cip__computers`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `cip__migration_request`
--
ALTER TABLE `cip__migration_request`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `cip__reservations`
--
ALTER TABLE `cip__reservations`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `code_of_conduct`
--
ALTER TABLE `code_of_conduct`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `config__contact`
--
ALTER TABLE `config__contact`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `config__defaultorg`
--
ALTER TABLE `config__defaultorg`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `config__gradorg`
--
ALTER TABLE `config__gradorg`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `department`
--
ALTER TABLE `department`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `drittmittelantraege`
--
ALTER TABLE `drittmittelantraege`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `evaluation__round`
--
ALTER TABLE `evaluation__round`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `evaluation__toeva`
--
ALTER TABLE `evaluation__toeva`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `evaluation__veranstaltung`
--
ALTER TABLE `evaluation__veranstaltung`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `feiertage`
--
ALTER TABLE `feiertage`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `filemanager__files`
--
ALTER TABLE `filemanager__files`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `grading_sys`
--
ALTER TABLE `grading_sys`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `hiwis`
--
ALTER TABLE `hiwis`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `hiwis__leave__requests`
--
ALTER TABLE `hiwis__leave__requests`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `hiwis__working_hours`
--
ALTER TABLE `hiwis__working_hours`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `internship`
--
ALTER TABLE `internship`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `internship__fields`
--
ALTER TABLE `internship__fields`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `lang__content`
--
ALTER TABLE `lang__content`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `lehrauftrag__dozenten`
--
ALTER TABLE `lehrauftrag__dozenten`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `lehrauftrag__dozenten_logs`
--
ALTER TABLE `lehrauftrag__dozenten_logs`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `lehrauftrag__round`
--
ALTER TABLE `lehrauftrag__round`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `lehrauftrag__verlaengerung`
--
ALTER TABLE `lehrauftrag__verlaengerung`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `lehrdeputat__amtsbezeichnung`
--
ALTER TABLE `lehrdeputat__amtsbezeichnung`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `lehrdeputat__arbeiten`
--
ALTER TABLE `lehrdeputat__arbeiten`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `lehrdeputat__lv_category`
--
ALTER TABLE `lehrdeputat__lv_category`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `lehrdeputat__lv_user`
--
ALTER TABLE `lehrdeputat__lv_user`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `lehrdeputat__round`
--
ALTER TABLE `lehrdeputat__round`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `lehrdeputat__sa_category`
--
ALTER TABLE `lehrdeputat__sa_category`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `lehrdeputat__submitted`
--
ALTER TABLE `lehrdeputat__submitted`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `lehrdeputat__user`
--
ALTER TABLE `lehrdeputat__user`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `lehrdeputat__veranstaltungen`
--
ALTER TABLE `lehrdeputat__veranstaltungen`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `lehre__abschlussarbeiten`
--
ALTER TABLE `lehre__abschlussarbeiten`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `lehre__abschlussarbeiten_logs`
--
ALTER TABLE `lehre__abschlussarbeiten_logs`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `lehre__abschlussarbeiten_offer`
--
ALTER TABLE `lehre__abschlussarbeiten_offer`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `lehre__abschlussarbeiten_offer_logs`
--
ALTER TABLE `lehre__abschlussarbeiten_offer_logs`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `lehre__abschlussarbeiten_offer_students`
--
ALTER TABLE `lehre__abschlussarbeiten_offer_students`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `lehre__abschlussarbeiten_studiengang`
--
ALTER TABLE `lehre__abschlussarbeiten_studiengang`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `lehre__preise__abschluss`
--
ALTER TABLE `lehre__preise__abschluss`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `lehre__preise__awards`
--
ALTER TABLE `lehre__preise__awards`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `lehre__preise__nominations`
--
ALTER TABLE `lehre__preise__nominations`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `lehre__preise__rounds`
--
ALTER TABLE `lehre__preise__rounds`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `lehre__projects_offer`
--
ALTER TABLE `lehre__projects_offer`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `lehre__projects_offer_logs`
--
ALTER TABLE `lehre__projects_offer_logs`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `lehre__projects_offer_students`
--
ALTER TABLE `lehre__projects_offer_students`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `lehre__project_studies`
--
ALTER TABLE `lehre__project_studies`
  MODIFY `studentid` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `lehre__project_studies_link`
--
ALTER TABLE `lehre__project_studies_link`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `lehre__project_studies_studiengang`
--
ALTER TABLE `lehre__project_studies_studiengang`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `lehre__pruefungen_import`
--
ALTER TABLE `lehre__pruefungen_import`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `lehre__questionnaire_goals`
--
ALTER TABLE `lehre__questionnaire_goals`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `lehre__questionnaire_objectives`
--
ALTER TABLE `lehre__questionnaire_objectives`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `lehre__questionnaire_ps_goals`
--
ALTER TABLE `lehre__questionnaire_ps_goals`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `lehre__questionnaire_ps_objectives`
--
ALTER TABLE `lehre__questionnaire_ps_objectives`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `lehre__questionnaire_ps_questions`
--
ALTER TABLE `lehre__questionnaire_ps_questions`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `lehre__questionnaire_questions`
--
ALTER TABLE `lehre__questionnaire_questions`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `lehre__vertiefungbi__auswahl`
--
ALTER TABLE `lehre__vertiefungbi__auswahl`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `lehre__vertiefungbi__ls2vert`
--
ALTER TABLE `lehre__vertiefungbi__ls2vert`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `lehre__vertiefungbi__meldung`
--
ALTER TABLE `lehre__vertiefungbi__meldung`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `lehre__vertiefungbi__rounds`
--
ALTER TABLE `lehre__vertiefungbi__rounds`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `lehrstuhl`
--
ALTER TABLE `lehrstuhl`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `modules__application_round`
--
ALTER TABLE `modules__application_round`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `modules__courses`
--
ALTER TABLE `modules__courses`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `modules__exam_properties`
--
ALTER TABLE `modules__exam_properties`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `modules__exam_type`
--
ALTER TABLE `modules__exam_type`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `modules__extension`
--
ALTER TABLE `modules__extension`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `modules__module`
--
ALTER TABLE `modules__module`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `modules__pruefung`
--
ALTER TABLE `modules__pruefung`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `modules__pruefung_elements`
--
ALTER TABLE `modules__pruefung_elements`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `modules__questionnaire`
--
ALTER TABLE `modules__questionnaire`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `modules__questionnaire_questions`
--
ALTER TABLE `modules__questionnaire_questions`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `modules__sdg_entries`
--
ALTER TABLE `modules__sdg_entries`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `modules__sdg_mgmt`
--
ALTER TABLE `modules__sdg_mgmt`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `modules__specialization_mgmt`
--
ALTER TABLE `modules__specialization_mgmt`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `modules__studiengang`
--
ALTER TABLE `modules__studiengang`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `modules__studiengang_entries`
--
ALTER TABLE `modules__studiengang_entries`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `rights__categories`
--
ALTER TABLE `rights__categories`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `rights__overview`
--
ALTER TABLE `rights__overview`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `rights__requests`
--
ALTER TABLE `rights__requests`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `rotation__lists`
--
ALTER TABLE `rotation__lists`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `rotation__zuteilung`
--
ALTER TABLE `rotation__zuteilung`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `semester`
--
ALTER TABLE `semester`
  MODIFY `semesterid` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `source__courses`
--
ALTER TABLE `source__courses`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `studiengang`
--
ALTER TABLE `studiengang`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `studiengang_buendel`
--
ALTER TABLE `studiengang_buendel`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `user`
--
ALTER TABLE `user`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `user__admin`
--
ALTER TABLE `user__admin`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `user__org`
--
ALTER TABLE `user__org`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `vorlesung_type`
--
ALTER TABLE `vorlesung_type`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- Constraints der exportierten Tabellen
--



--
-- Constraints der Tabelle `hiwis__leave__requests`
--
ALTER TABLE `hiwis__leave__requests`
  ADD CONSTRAINT `hiwis__leave__requests_hiwi_id_fk` FOREIGN KEY (`hiwi_id`) REFERENCES `hiwis` (`id`);

--
-- Constraints der Tabelle `hiwis__working_hours`
--
ALTER TABLE `hiwis__working_hours`
  ADD CONSTRAINT `hiwis__working_hours_hiwi_id_fk` FOREIGN KEY (`hiwi_id`) REFERENCES `hiwis` (`id`);

--
-- Constraints der Tabelle `lehre__abschlussarbeiten`
--
ALTER TABLE `lehre__abschlussarbeiten`
  ADD CONSTRAINT `fk_betreuer` FOREIGN KEY (`betreuer`) REFERENCES `user` (`username`),
  ADD CONSTRAINT `fk_betreuer_2` FOREIGN KEY (`betreuer_2`) REFERENCES `user` (`username`),
  ADD CONSTRAINT `fk_pruefer_1` FOREIGN KEY (`pruefer_1`) REFERENCES `user` (`username`),
  ADD CONSTRAINT `fk_pruefer_2` FOREIGN KEY (`pruefer_2`) REFERENCES `user` (`username`);

--
-- Constraints der Tabelle `lehre__abschlussarbeiten_offer`
--
ALTER TABLE `lehre__abschlussarbeiten_offer`
  ADD CONSTRAINT `lehre__abschlussarbeiten_offer_username_fk` FOREIGN KEY (`username`) REFERENCES `user` (`username`) ON DELETE RESTRICT ON UPDATE RESTRICT;

--
-- Constraints der Tabelle `lehre__abschlussarbeiten_offer_students`
--
ALTER TABLE `lehre__abschlussarbeiten_offer_students`
  ADD CONSTRAINT `fk_username` FOREIGN KEY (`username`) REFERENCES `user` (`username`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  ADD CONSTRAINT `lehre__abschlussarbeiten_offer_students_ibfk_1` FOREIGN KEY (`thesis_offer_id`) REFERENCES `lehre__abschlussarbeiten_offer` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;

--
-- Constraints der Tabelle `lehre__projects_offer`
--
ALTER TABLE `lehre__projects_offer`
  ADD CONSTRAINT `lehre__projects_offer_username_fk` FOREIGN KEY (`username`) REFERENCES `user` (`username`) ON DELETE RESTRICT ON UPDATE RESTRICT;

--
-- Constraints der Tabelle `lehre__projects_offer_students`
--
ALTER TABLE `lehre__projects_offer_students`
  ADD CONSTRAINT `lehre__projects_offer_students_ibfk_1` FOREIGN KEY (`project_offer_id`) REFERENCES `lehre__projects_offer` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  ADD CONSTRAINT `lehre__projects_offer_students_username_fk` FOREIGN KEY (`username`) REFERENCES `user` (`username`) ON DELETE RESTRICT ON UPDATE RESTRICT;
COMMIT;
