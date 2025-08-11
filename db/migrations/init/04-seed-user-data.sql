INSERT INTO department (id, title, title_short, tumonline) VALUES
( 1, 'Example Department', 'ExampleDep', 1)
;

INSERT INTO `config__mail` (`title`, `value`) VALUES
('contact_admin', 'alex.braun@tum.de'),
('deputat_infomail', 'test@ed.tum.de')
;

INSERT INTO `config__menu` (`module`, `active`) VALUES
('thesis', 1),
('thesisoffer', 1),
('aol',1),
('codeofconduct', 1),
('deputate',1),
('drittmittel', 1),
('hiwis', 1),
('kennzahlen', 1),
('lehrauftraege', 1),
('evaluation', 1),
('masterbi', 1),
('modulemanagement', 1),
('praktikum', 1),
('rights', 1),
('rotationlists', 1),
('project_studies',1),
('projectstudiesoffer', 1),
('awards', 1),
('mgmt',1);



INSERT INTO `semester` (`semesterid`, `active`, `title`, `tumonline_short`, `startdate`, `enddate`, `tumonline_semester`, `eva_id`) VALUES
(11, 1, 'Wintersemester 2016 / 2017', '16W', '2016-10-01', '2017-03-31', 'w', 0),
(12, 1, 'Sommersemester 2017', '17S', '2017-04-01', '2017-09-30', 's', 0),
(13, 1, 'Wintersemester 2017 / 2018', '17W', '2017-10-01', '2018-03-31', 'w', 0),
(14, 1, 'Sommersemester 2018', '18S', '2018-04-01', '2018-09-30', 's', 0),
(15, 1, 'Wintersemester 2018 / 2019', '18W', '2018-10-01', '2019-03-31', 'w', 0),
(16, 1, 'Sommersemester 2019', '19S', '2019-04-01', '2019-09-30', 's', 0),
(17, 1, 'Wintersemester 2019 / 2020', '19W', '2019-10-01', '2020-03-31', 'w', 0),
(18, 1, 'Sommersemester 2020', '20S', '2020-04-01', '2020-09-30', 's', 0),
(19, 1, 'Wintersemester 2020 / 2021', '20W', '2020-10-01', '2021-03-31', 'w', 0),
(20, 1, 'Sommersemester 2021', '21S', '2021-04-01', '2021-09-30', 's', 0),
(21, 1, 'Wintersemester 2021 / 2022', '21W', '2021-10-01', '2022-03-31', 'w', 0),
(22, 1, 'Sommersemester 2022', '22S', '2022-04-01', '2022-09-30', 's', 0),
(23, 1, 'Wintersemester 2022 / 23', '22W', '2022-10-01', '2023-03-31', 'w', 0),
(24, 1, 'Sommersemester 2023', '23S', '2023-04-01', '2023-09-30', 's', 0),
(25, 1, 'Wintersemester 2023 / 24', '23W', '2023-10-01', '2024-03-31', 'w', 0),
(26, 1, 'Sommersemester 2024', '24S', '2024-04-01', '2024-09-30', 's', 45),
(27, 1, 'Wintersemester 2024 / 2025', '24W', '2024-10-01', '2025-03-31', 'w', 46),
(28, 1, 'Sommersemester 2025', '25S', '2025-04-01', '2025-09-30', 's', 47),
(29, 1, 'Wintersemester 2025 / 2026', '25W', '2025-10-01', '2026-03-31', 'w', 48)
;

INSERT INTO lehrdeputat__round (id, semesterid, name, sorted_name, timelimit, active) VALUES
(1, 17, 'Wintersemester 2019/20', '19WS', 1608073199, 1),
(2, 18, 'Sommersemester 2020', '20SS', 1608073199, 1),
(3, 19, 'Wintersemester 2020/2021', '20WS', 1626818399, 1),
(4, 20, 'Sommersemester 2021', 'SoSe21', 1637794799, 1),
(5, 21, 'Wintersemester 2021 / 22', '21WS', 1654034399, 1),
(6, 22, 'Sommersemester 2022', '22SS', 1664575199, 1),
(7, 23, 'Wintersemester 2022 / 23', '22WS', 1680299999, 1),
(8, 24, 'Sommersemester 2023', '23SS', 1694575199, 1),
(9, 25, 'Wintersemester 2023 / 24', '23WS', 1712015999, 1),
(10, 26, 'Sommersemester 2024', '24SS', 1730419199, 1)
;

INSERT INTO lehrdeputat__lv_category (id, active, art, short, tumonline_short, definition, faktor, dauer_type) VALUES
(1, 1, 'Vorlesung', 'VL', 'VO,VI,FO', 'Eine Folge von Vorträgen eines Hochschullehrers zu einem Thema. Sie dient der Einführung in das Fach, der Vermittlung von Grundkenntnissen oder der stofflichen Vertiefung. Zusammenhängende Darstellung und Vermittlung von Grund- und Spezialwissen oder methodischen Kenntnissen; Lehrender trägt vor; Studierende verhalten sich überwiegend rezeptiv.', '1.00', 1),
(2, 1, 'Übung', 'Ü', 'UE', 'Wird meistens begleitend zu einer Vorlesung angeboten oder folgt dieser nach und dient der systematischen Durcharbeitung des Vorlesungsstoffes, der Vermittlung grundlegender Kenntnisse und Fähigkeiten und/oder der Schulung in der fachspezifischen Methodik. Die Übung unterliegt einer laufenden Kenntnis- und Leistungskontrolle, wobei nach der Eigenart des jeweiligen Faches Ausnahmen möglich sind. Durcharbeiten von Lernstoffen, Vermittlung von Kenntnissen und Fähigkeiten, Schulung in der Fachmethodik; Lehrender leitet die Veranstaltung, stellt Aufgaben, kontrolliert die Tätigkeit der Studierenden, leitetet die Diskussion; Studierende üben Fertigkeiten und Methoden, erarbeiten Beiträge, tragen die Beiträge vor, diskutieren und lösen Aufgaben.', '1.00', 1),
(3, 1, 'Seminar', 'S', 'SE,PS,HS', 'Eine Lehrveranstaltung zur systematischen Erarbeitung wissenschaftlicher Erkenntnisse mit Hilfe von vorbereiteter Einzel- und Gruppenarbeit, deren Ergebnisse meist in einem Referat vorgetragen und diskutiert werden. Dem Dozenten kommt hauptsächlich die wissenschaftliche oder künstlerische Vorbereitung, Leitung und Auswertung zu.', '1.00', 1),
(4, 1, 'Kolloquium', 'K', 'KO', 'Abschlusskolloquium (Bachelor, Master), welches i.d.R. die Vorstellung des Projektes, der Thesis sowie eine Disputation über das weitere Fachgebiet der Thesis umfasst; Lernende präsentieren eigenständig und strukturiert ein wissenschaftliches Thema und sind in der Lage, dies zu verteidigen sowie ihre Entscheidungen und Bewertungen zu begründen. Der Lehrende stellt die Aufgabe, begleitet und bewertet. Der Lernende hat den überwiegend aktiven Part. Wissenschaftlicher Vortrag mit anschließender Diskussion. Lehrende koordinieren, begleiten die Vortragenden, führen ein und leiten die Diskussion. Kolloquien, die ausschließlich vor Prüfern und zum Prüfungszweck ohne Anwesenheit weiterer Studierender stattfinden, werden nicht als Lehrveranstaltung anerkannt.', '0.70', 1),
(5, 1, 'Repetitorium', 'R', 'PT,RE', 'Diskussionsrunde zur Vertiefung des Lehrstoffes in kleinem Teilnehmerkreis. Der Lehrende stellt die Aufgabe, begleitet und bewertet. Der Lernende hat den überwiegend aktiven Part.', '0.70', 1),
(6, 1, 'Exkursionen', 'E', 'EX', 'Eine Form des Anschauungsunterrichts außerhalb der Hochschule im Rahmen eines wissenschaftlichen „Ausflug\", bei dem das, worüber sonst nur geredet wird, vor Ort in der Praxis unterrichtet wird.   Lehrender leitet Veranstaltung, demonstriert Beobachtungsobjekte; Studierende führen Beobachtungen durch, wenden ihre Kenntnisse an, zeihen wiss. Schlussfolgerungen', '0.30', 2),
(7, 1, 'sonst. Veranstaltungen mit ständiger Betreuung', 'MB', 'PJ,PR', 'I.d.R. wird nur ein Thema/eine Aufgabe gestellt, welche/s einzeln oder in Gruppen zu bearbeiten ist. Ferner ist beim Projekt die aktive Rolle des Lehrenden i.d.R. geringer als bei einem Seminar; es überwiegt der aktive Part der Lernenden. Grundsätzlich ist die Ausgestaltung innerhalb der TUM sehr breit, daher ist im Einzelfall zu prüfen, ob das Projekt eher den Charakter eines Seminars (Projektseminar), oder eines Praktikums hat.', '0.50', 1),
(8, 1, 'sonst. Veranstaltungen ohne ständiger Betreuung', 'OB', 'FP,WS', 'Ein Workshop ist eine Veranstaltung mit begrenzter, kompakter Zeitdauer, in der eine kleinere Gruppe intensiv an einem Thema arbeitet. Ein Kennzeichen ist dabei die kooperative und moderierte Arbeitsweise an einem gemeinsamen Ziel. Sie zeichnet sich durch eine Fokussierung auf ein Thema, eine kleinere Anzahl von Beiträgen und teilweise durch eine längere Diskussionsrunde nach den Präsentationen der Beiträge aus. Workshops sollten nicht anstelle von Seminaren verwendet werden.', '0.30', 1)
;

INSERT INTO `lehrdeputat__amtsbezeichnung` (`id`, `bezeichnung`, `standard_pflicht`, `active`) VALUES
(1, 'Professor/in', 9, 1),
(2, 'Akademische/r Oberrätin/Oberrat auf Zeit', 7, 1),
(3, 'Akademische/r Rätin/Rat auf Zeit', 5, 1),
(4, 'Wissenschaftliche Mitarbeiter im Beamtenverhältnis (unbefristet)', 10, 1),
(5, 'Lehrkräfte für besondere Aufgaben', 13, 1),
(6, 'Angestellte/r', 5, 1),
(7, 'Lehrprofessor/in', 12, 1),
(8, 'Juniorprofessor/in', 5, 1)
;


INSERT INTO `lehrdeputat__sa_category` (`id`, `active`, `art`, `art_short`, `faktor`, `is_unique`) VALUES
(1, 1, 'Masterarbeit in Naturwissenschaften', 'MA NW', '0.60', 1),
(2, 1, 'Masterarbeit in Ingenieurwissenschaften', 'MA ING', '0.45', 1),
(3, 1, 'Studienarbeit in Bauingenieurwesen, Elektrotechnik, Maschinenbau', 'SA BI', '0.45', 0),
(4, 1, 'Lehrveranstaltungsblock \"Entwerfen in Architektur\"', 'Block AR', '0.90', 0),
(5, 1, 'Masterarbeit in Geisteswissenschaften', 'MA GW', '0.10', 1),
(6, 1, 'Bachelorarbeit in Naturwissenschaften', 'BA NW', '0.20', 1),
(7, 1, 'Bachelorarbeit in Ingenieurwissenschaften', 'BA ING', '0.15', 1),
(8, 1, 'Bachelorarbeit in Geisteswissenschaften', 'BA GW', '0.05', 1),
(9, 1, 'Staatsexamensarbeit bei Lehramtstudiengängen in Naturwissenschaften', 'SA LA', '0.20', 0),
(10, 1, 'Forschungspraxis (MSc EI/CE/PE) entspr. § 3 VIII Nr. 1 c LUFV', 'FP', '0.30', 1),
(11, 1, 'Ingenieurpraxis (BSc EI) entspr. § 3 VIII Nr. 1 c LUFV', 'IP', '0.10', 1)
;

INSERT INTO evaluation__round (id, name, sorted_name, semesterid, active, timelimit, timeframe_start, timeframe_end) VALUES
(1, 'Sommersemester 2020', '20SS', 18, 1, 1590962399, '2020-05-02', '2020-08-31'),
(2, 'Wintersemester 2020', '20WS', 19, 1, 1605913199, '2020-11-20', '2021-03-31'),
(3, 'Sommersemester 2021', '21SoSe', 20, 1, 1622498399, '2021-04-15', '2021-09-30'),
(4, 'Winter Semester 2021/22', 'WiSe2122', 21, 1, 1638313199, '2021-10-26', '2022-03-31'),
(5, 'Sommersemester 2022', 'SoSe22', 22, 0, 1651355999, '2022-05-31', '2022-06-14'),
(6, 'Sommersemester 2022', 'SoSe22', 22, 1, 1651355999, '2022-04-30', '2022-09-30'),
(7, 'Sommersemester 2021_test', 'SoSe21T', 20, 0, 1619819999, '2021-05-31', '2021-06-14')
;

INSERT INTO lehrstuhl ( active, lrz, tumonline_orgid, kostenstelle, organisationseinheit, orgeinheit_kuerzel, mediatumid, department, name, shortname, leitung, leitung_id, manager, web, kennzahlen_delegate ) VALUES
( 1, 'TUABC12', 44384, 0, 0, 0, 0, 1, 'Lehrstuhl f&uuml;r Testzwecke', 'TEST', '', 4, 0, 'test.tum.de', 0 ),
( 1, 'TUABC13', 44385, 0, 0, 0, 0, 1, 'Lehrstuhl f&uuml;r Testzwecke', 'ORG_2', '', 4, 0, 'test.tum.de', 0 )
;

INSERT INTO studiengang ( id, name, short, kennzahl, tumonline_id, org_id, buendel ) VALUES
    ( 1, 'Example Science', 'Examples', 310, 51838, 'TUS2DP2', 0 );
INSERT INTO studiengang ( id, name, short, kennzahl, tumonline_id, org_id, buendel ) VALUES
    ( 2, 'Example Management', 'Management', 311, 51839, 'TUS2DP2', 0 );


INSERT INTO `vorlesung_type` (`id`, `name`, `eva_id`, `active`) VALUES
(1, 'Vorlesung', 1, 1),
(2, 'Übung', 2, 1),
(3, 'Seminar', 3, 1),
(4, 'Tutorium', 6, 1),
(5, 'Praktikum', 5, 1),
(6, 'Geländetage / Exkursion', 8, 1),
(7, 'Entwurfsprojekte', 39, 1)
;

INSERT INTO user ( id, user_type, username, matrikel, firstname, lastname, org ) VALUES
( 1, 3, 'go43tum', 04200003, 'Example', 'SQK', 'TUABC12' ),
( 2, 4, 'go44tum', 04200004, 'Example', 'Verwalter', 'TUABC12' ),
( 3, 5, 'go45tum', 04200005, 'Example', 'Admin', 'TUABC12' ),
( 4, 6, 'go46tum', 04200006, 'Example', 'Superadmin', 'TUABC12' );

INSERT INTO user__admin ( user_id, active, comment, opt_org, user_type, rights, right_until, study_responsible ) VALUES
( 1, 1, '', 0, 3, '', '2100-01-01', '' ),
( 2, 1, '', 0, 4, '13', '2100-01-01', '1' ),
( 3, 1, '', 0, 5, '', '2100-01-01', '' ),
( 4, 1, '', 0, 6, '13', '2100-01-01', '1,2' );

INSERT INTO `lehre__abschlussarbeiten_studiengang` (`id`, `active`, `studiengang`, `shortdesc`, `type`, `abschlussid`, `type_duration`, `duration_unit`, `zulassung`, `meldung`, `graded_presentation`, `questionnaire`, `ft_ranking`, `questions`, `type_deputat`, `central_upload`, `anschrift`, `ansprechpartner`, `ansprechpartner_mail`) VALUES
    (1, 1, 1, 'Test Study', 1, 17, 5, 'month', 1, 1, 0, 0, 0, '', 7, 1, 'TUM School of Engineering and Design\nPr&uml;fungsausschuss Bauingenieurwesen\nTester Graduate\n- im Hause -', 'Tester Graduate', 'testergraduate@tum.de')
;

INSERT INTO lehre__pruefberechtigte VALUES
(1,1),
(2,1),
(3,1),
(4,1);

INSERT INTO `abschluss_mgmt` (`id`, `active`, `abschlussid`, `ab_name`, `exchange_prog`) VALUES
(1, 1, 17, 'Test', 0);


INSERT INTO `grading_sys` (`id`, `tumonline_id`, `grade_id`, `grade_en`, `grade_de`, `grading_scale_name`, `grade_comment_uid`, `abschlussid`) VALUES
(1, '31_30__13', 31, '1,0 very good', '1,0 sehr gut', 'ADPO/APSO - 1,0; 1,3; 1,7; 2,0; 2,3; 2,7; 3,0; 3,3; 3,7; 4,0; 4,3; 4,7; 5,0', NULL, 16),
(2, '34_30__13', 34, '1,3 very good', '1,3 sehr gut', 'ADPO/APSO - 1,0; 1,3; 1,7; 2,0; 2,3; 2,7; 3,0; 3,3; 3,7; 4,0; 4,3; 4,7; 5,0', NULL, 16),
(3, '38_30__13', 38, '1,7 good', '1,7 gut', 'ADPO/APSO - 1,0; 1,3; 1,7; 2,0; 2,3; 2,7; 3,0; 3,3; 3,7; 4,0; 4,3; 4,7; 5,0', NULL, 16),
(4, '41_30__13', 41, '2,0 good', '2,0 gut', 'ADPO/APSO - 1,0; 1,3; 1,7; 2,0; 2,3; 2,7; 3,0; 3,3; 3,7; 4,0; 4,3; 4,7; 5,0', NULL, 16),
(5, '44_30__13', 44, '2,3 good', '2,3 gut', 'ADPO/APSO - 1,0; 1,3; 1,7; 2,0; 2,3; 2,7; 3,0; 3,3; 3,7; 4,0; 4,3; 4,7; 5,0', NULL, 16),
(6, '48_30__13', 48, '2,7 satisfactory', '2,7 befriedigend', 'ADPO/APSO - 1,0; 1,3; 1,7; 2,0; 2,3; 2,7; 3,0; 3,3; 3,7; 4,0; 4,3; 4,7; 5,0', NULL, 16),
(7, '51_30__13', 51, '3,0 satisfactory', '3,0 befriedigend', 'ADPO/APSO - 1,0; 1,3; 1,7; 2,0; 2,3; 2,7; 3,0; 3,3; 3,7; 4,0; 4,3; 4,7; 5,0', NULL, 16),
(8, '54_30__13', 54, '3,3 satisfactory', '3,3 befriedigend', 'ADPO/APSO - 1,0; 1,3; 1,7; 2,0; 2,3; 2,7; 3,0; 3,3; 3,7; 4,0; 4,3; 4,7; 5,0', NULL, 16),
(9, '58_30__13', 58, '3,7 sufficient', '3,7 ausreichend', 'ADPO/APSO - 1,0; 1,3; 1,7; 2,0; 2,3; 2,7; 3,0; 3,3; 3,7; 4,0; 4,3; 4,7; 5,0', NULL, 16),
(10, '61_30__13', 61, '4,0 sufficient', '4,0 ausreichend', 'ADPO/APSO - 1,0; 1,3; 1,7; 2,0; 2,3; 2,7; 3,0; 3,3; 3,7; 4,0; 4,3; 4,7; 5,0', NULL, 16),
(11, '64_30__13', 64, '4,3 fail', '4,3 nicht ausreichend', 'ADPO/APSO - 1,0; 1,3; 1,7; 2,0; 2,3; 2,7; 3,0; 3,3; 3,7; 4,0; 4,3; 4,7; 5,0', NULL, 16),
(12, '68_30__13', 68, '4,7 fail', '4,7 nicht ausreichend', 'ADPO/APSO - 1,0; 1,3; 1,7; 2,0; 2,3; 2,7; 3,0; 3,3; 3,7; 4,0; 4,3; 4,7; 5,0', NULL, 16),
(13, '71_30__13', 71, '5,0 fail', '5,0 nicht ausreichend', 'ADPO/APSO - 1,0; 1,3; 1,7; 2,0; 2,3; 2,7; 3,0; 3,3; 3,7; 4,0; 4,3; 4,7; 5,0', NULL, 16),
(14, '71_30_8_13', 71, 'U void/fraud - 5,0 fail', 'U Ungültig/Täuschung - 5,0 nicht ausreichend', 'ADPO/APSO - 1,0; 1,3; 1,7; 2,0; 2,3; 2,7; 3,0; 3,3; 3,7; 4,0; 4,3; 4,7; 5,0', 8, 16),
(15, '71_30_29_13', 71, 'W not submitted - 5,0 fail', 'W Nicht abgegeben - 5,0 nicht ausreichend', 'ADPO/APSO - 1,0; 1,3; 1,7; 2,0; 2,3; 2,7; 3,0; 3,3; 3,7; 4,0; 4,3; 4,7; 5,0', 29, 16),
(16, '31_30__12', 31, '1,0 very good', '1,0 sehr gut', 'ADPO/APSO - 1,0; 1,3; 1,7; 2,0; 2,3; 2,7; 3,0; 3,3; 3,7; 4,0; 4,3; 4,7; 5,0', NULL, 17),
(17, '34_30__12', 34, '1,3 very good', '1,3 sehr gut', 'ADPO/APSO - 1,0; 1,3; 1,7; 2,0; 2,3; 2,7; 3,0; 3,3; 3,7; 4,0; 4,3; 4,7; 5,0', NULL, 17),
(18, '38_30__12', 38, '1,7 good', '1,7 gut', 'ADPO/APSO - 1,0; 1,3; 1,7; 2,0; 2,3; 2,7; 3,0; 3,3; 3,7; 4,0; 4,3; 4,7; 5,0', NULL, 17),
(19, '41_30__12', 41, '2,0 good', '2,0 gut', 'ADPO/APSO - 1,0; 1,3; 1,7; 2,0; 2,3; 2,7; 3,0; 3,3; 3,7; 4,0; 4,3; 4,7; 5,0', NULL, 17),
(20, '44_30__12', 44, '2,3 good', '2,3 gut', 'ADPO/APSO - 1,0; 1,3; 1,7; 2,0; 2,3; 2,7; 3,0; 3,3; 3,7; 4,0; 4,3; 4,7; 5,0', NULL, 17),
(21, '48_30__12', 48, '2,7 satisfactory', '2,7 befriedigend', 'ADPO/APSO - 1,0; 1,3; 1,7; 2,0; 2,3; 2,7; 3,0; 3,3; 3,7; 4,0; 4,3; 4,7; 5,0', NULL, 17),
(22, '51_30__12', 51, '3,0 satisfactory', '3,0 befriedigend', 'ADPO/APSO - 1,0; 1,3; 1,7; 2,0; 2,3; 2,7; 3,0; 3,3; 3,7; 4,0; 4,3; 4,7; 5,0', NULL, 17),
(23, '54_30__12', 54, '3,3 satisfactory', '3,3 befriedigend', 'ADPO/APSO - 1,0; 1,3; 1,7; 2,0; 2,3; 2,7; 3,0; 3,3; 3,7; 4,0; 4,3; 4,7; 5,0', NULL, 17),
(24, '58_30__12', 58, '3,7 sufficient', '3,7 ausreichend', 'ADPO/APSO - 1,0; 1,3; 1,7; 2,0; 2,3; 2,7; 3,0; 3,3; 3,7; 4,0; 4,3; 4,7; 5,0', NULL, 17),
(25, '61_30__12', 61, '4,0 sufficient', '4,0 ausreichend', 'ADPO/APSO - 1,0; 1,3; 1,7; 2,0; 2,3; 2,7; 3,0; 3,3; 3,7; 4,0; 4,3; 4,7; 5,0', NULL, 17),
(26, '64_30__12', 64, '4,3 fail', '4,3 nicht ausreichend', 'ADPO/APSO - 1,0; 1,3; 1,7; 2,0; 2,3; 2,7; 3,0; 3,3; 3,7; 4,0; 4,3; 4,7; 5,0', NULL, 17),
(27, '68_30__12', 68, '4,7 fail', '4,7 nicht ausreichend', 'ADPO/APSO - 1,0; 1,3; 1,7; 2,0; 2,3; 2,7; 3,0; 3,3; 3,7; 4,0; 4,3; 4,7; 5,0', NULL, 17),
(28, '71_30__12', 71, '5,0 fail', '5,0 nicht ausreichend', 'ADPO/APSO - 1,0; 1,3; 1,7; 2,0; 2,3; 2,7; 3,0; 3,3; 3,7; 4,0; 4,3; 4,7; 5,0', NULL, 17),
(29, '71_30_8_12', 71, 'U void/fraud - 5,0 fail', 'U Ungültig/Täuschung - 5,0 nicht ausreichend', 'ADPO/APSO - 1,0; 1,3; 1,7; 2,0; 2,3; 2,7; 3,0; 3,3; 3,7; 4,0; 4,3; 4,7; 5,0', 8, 17),
(30, '71_30_29_12', 71, 'W not submitted - 5,0 fail', 'W Nicht abgegeben - 5,0 nicht ausreichend', 'ADPO/APSO - 1,0; 1,3; 1,7; 2,0; 2,3; 2,7; 3,0; 3,3; 3,7; 4,0; 4,3; 4,7; 5,0', 29, 17);

INSERT INTO `lehrauftrag__config` (`config`, `value`) VALUES
('bestaetigung_genehmigung_required', '0'),
('modul_upload_required', '1');


-- -------------------------------------------------------------
-- BEGIN Insert for modules__sdg_mgmt
-- -------------------------------------------------------------
-- Insert data for SDG 1
INSERT INTO modules__sdg_mgmt (id, active, active_modul, sdg_name_en, sdg_name_de, edited_by, org) VALUES
(1, 1, 1, 'No Poverty', 'Keine Armut', '', ''),
(2, 1, 1, 'Zero Hunger', 'Kein Hunger', '', ''),
(3, 1, 1, 'Good Health and Well-being', 'Gesundheit und Wohlergehen', '', ''),
(4, 1, 1, 'Quality Education', 'Hochwertige Bildung', '', ''),
(5, 1, 1, 'Gender Equality', 'Geschlechtergleichstellung', '', ''),
(6, 1, 1, 'Clean Water and Sanitation', 'Sauberes Wasser und Sanit&auml;rversorgung', '', ''),
(7, 1, 1, 'Affordable and Clean Energy', 'Bezahlbare und saubere Energie', '', ''),
(8, 1, 1, 'Decent Work and Economic Growth', 'Menschenwürdige Arbeit und Wirtschaftswachstum', '', ''),
(9, 1, 1, 'Industry, Innovation, and Infrastructure', 'Industrie, Innovation und Infrastruktur', '', ''),
(10, 1, 1, 'Reduced Inequalities', 'Ungleichheit reduzieren', '', ''),
(11, 1, 1, 'Sustainable Cities and Communities', 'Nachhaltige St&auml;dte und Gemeinden', '', ''),
(12, 1, 1, 'Responsible Consumption and Production', 'Nachhaltige Konsum- und Produktionsmuster', '', ''),
(13, 1, 1, 'Climate Action', 'Ma&szlig;nahmen zum Klimaschutz', '', ''),
(14, 1, 1, 'Life Below Water', 'Leben unter Wasser', '', ''),
(15, 1, 1, 'Life on Land', 'Leben an Land', '', ''),
(16, 1, 1, 'Peace, Justice, and Strong Institutions', 'Frieden, Gerechtigkeit und starke Institutionen', '', ''),
(17, 1, 1, 'Partnerships for the Goals', 'Partnerschaften zur Erreichung der Ziele', '', '');

-- -------------------------------------------------------------
-- END Insert for modules__sdg_mgmt
-- -------------------------------------------------------------

-- -------------------------------------------------------------
-- BEGIN Insert for modules__exam_type
-- -------------------------------------------------------------

INSERT INTO `modules__exam_type` (`id`, `active`, `name`,`name_en`, `name_de`, `properties`) VALUES
(1, 1,'examtype_1', 'Written exam', 'Klausur', '15'),
(2, 1,'examtype_2', 'Laboratory activities', 'Laborleistung', '1,2,3,4,5,6'),
(3, 1,'examtype_3', 'Exercises', 'Übungsleistung', '7,8,9,10,11,12'),
(4, 1,'examtype_4', 'Report', 'Bericht', '6'),
(5, 1,'examtype_5', 'Project work', 'Projektarbeit', '6'),
(6, 1,'examtype_6', 'Research paper', 'Wissenschaftliche Ausarbeitung', '6'),
(7, 1,'examtype_7', 'Presentation', 'Pr&auml;sentation', '13'),
(8, 1,'examtype_8', 'Oral examination', 'Mündliche Prüfung', '15'),
(9, 1,'examtype_9', 'Learning portfolio', 'Lernportfolio', '14');

-- -------------------------------------------------------------
-- END Insert for modules__exam_type
-- -------------------------------------------------------------

-- -------------------------------------------------------------
-- BEGIN Insert for modules__exam_properties
-- -------------------------------------------------------------

INSERT INTO modules__exam_properties (`id`, `active`, `name`, `name_en`, `name_de`, `type`) VALUES
(1, 1, 'examproperty_1', 'Tests', 'Prüfungen', 1),
(2, 1, 'examproperty_2', 'Measurements', 'Messungen', 1),
(3, 1, 'examproperty_3', 'Fieldwork', 'Feldarbeit', 1),
(4, 1, 'examproperty_4', 'Field exercises', 'Feldübungen', 1),
(5, 1, 'examproperty_5', 'Other activities', 'Andere Aktivitäten', 1),
(6, 1, 'examproperty_6', 'Presentation', 'Präsentation', 1),
(7, 1, 'examproperty_7', 'Homework', 'Hausaufgaben', 1),
(8, 1, 'examproperty_8', 'Assignments', 'Aufgaben', 1),
(9, 1, 'examproperty_9', 'Practice sheets', 'Übungsblätter', 1),
(10, 1, 'examproperty_10', 'Programming exercises', 'Programmieraufgaben', 1),
(11, 1, 'examproperty_11', '(E-) Tests', '(E-) Tests', 1),
(12, 1, 'examproperty_12', 'Tasks assigned within a university internship program', 'Aufgaben im Rahmen eines Universitätspraktikums', 1),
(13, 1, 'examproperty_13', 'Complemented by a short written précis', 'Ergänzt durch einen kurzen schriftlichen Abriss', 1),
(14, 1, 'examproperty_14', 'Complemented by reflexion talk', 'Ergänzt durch Reflexionsgespräch', 1),
(15, 1, 'examproperty_15', 'Duration', 'Dauer', 2);

-- -------------------------------------------------------------
-- END Insert for modules__exam_properties
-- -------------------------------------------------------------

INSERT INTO `lehrdeputat__user` (`id`, `active`, `lehrstuhl_id`, `round_id`, `user_id`, `amtsbezeichnung_id`, `lehrverpflichtung`, `edit`, `submitted`, `submitted_by`, `approved`, `submit_comment`, `submit_lv`, `submit_ab`, `total_ab`, `timestamp`, `change_history`) VALUES
(1, 1, 1, 9, 3, 1, '3.00', 4, 1, 4, 0, 'comment', '3.00', '0.00', '0.00', 1698397569, ''),
(2, 1, 1, 8, 3, 1, '8.00', 4, 1, 4, 0, 'comment', '0.00', '0.00', '0.00', 1690000000, ''),
(3, 1, 1, 7, 3, 1, '7.00', 4, 1, 4, 0, 'comment', '0.00', '0.00', '0.00', 1690000000, ''),
(4, 1, 1, 9, 2, 1, '5.00', 4, 1, 4, 0, 'new entry', '0.00', '0.00', '0.00', 1699722775, 'amtsbezeichnung_id=newly added&lehrverpflichtung=newly added&submit_comment=newly added'),
(5, 1, 1, 7, 2, 1, '7.00', 4, 1, 4, 0, 'comment', '0.00', '0.00', '0.00', 1690000000, ''),
(6, 1, 2, 9, 3, 1, '3.00', 4, 1, 4, 0, 'comment', '3.00', '0.00', '0.00', 1698397569, ''),
(7, 1, 1, 10, 3, NULL, NULL, 4, 1, 4, 0, NULL, NULL, NULL, NULL, 1698397569, '');

INSERT INTO `lehrdeputat__lv_user` (`id`, `active`, `user_id`, `lv_id`, `percentage`, `edit`) VALUES
(1, '1', '2', '1', '1.00', '4'),
(2, '1', '2', '3', '1.00', '4'),
(3, '1', '3', '2', '1.00', '4');

INSERT INTO `lehrdeputat__veranstaltungen` (`id`, `lvnr`, `active`, `lehrstuhl_id`, `round_id`, `type`, `title`, `interdisciplinary`, `sto_vorgesehen`, `sws`, `block`, `old_block_calc`, `teilnehmer`, `comments`, `edit`, `timestamp`, `change_history`) VALUES
(1, 1234, 1, 1, 9, 1, 'abc course', 1, 1, '3.00', 0, 0, 12, '', 4, 1698421583, ''),
(2, 1234, 1, 2, 9, 1, 'abc course', 1, 1, '3.00', 0, 0, 12, '', 4, 1698421583, ''),
(3, 9999, 1, 2, 9, 1, '9999 course', 1, 1, '9.00', 0, 0, 12, '', 4, 1698421583, ''),
(4, 4321, 1, 3, 9, 1, '4321 course', 1, 1, '5.00', 0, 0, 12, '', 4, 1698421583, ''),
(5, 1111, 1, 1, 10, 1, '4321 course', NULL, NULL, '5.00', NULL, 0, NULL, NULL, 4, 1698421583, '');

INSERT INTO `lehrdeputat__arbeiten` (`id`, `active`, `user_id`, `lehrstuhl_id`, `round_id`, `sa_category`, `firstname`, `lastname`, `matrikel`, `edit`, `timestamp`) VALUES
(1, 1, 3, 1, 10, NULL, 'Example', 'Student', 1111111, 4, 1709393406);

INSERT INTO `lehrdeputat__submitted` (`id`, `lehrstuhl_id`, `round_id`, `submitted_by`, `timestamp`) VALUES
(4, 1, 9, 4, 1699722810),
(2, 1, 8, 4, 1690000000),
(3, 1, 7, 4, 1690000000);

INSERT INTO `lehre__abschlussarbeiten` (`id`, `active`, `status`, `student_approved`, `questionnaire_filled`, `sperrvermerk`, `absolventenfeier`, `einstieg_beruf`, `ft_ranking`, `edited_by`, `last_edited`, `lehrstuhl`, `matrikel`, `lastname`, `firstname`, `student_mail`, `type`, `title_temp`, `title_de`, `title_en`, `language`, `grade`, `grade_presentation`, `uploaded_file`, `last_upload`, `thesis_version`, `betreuer`, `betreuer_2`, `pruefer_1`, `pruefer_2`, `grade_confirmed`, `date_beginn`, `date_end`, `date_abgabe`, `handed_in`, `return_topic_requested`, `return_justification`, `date_vortrag`, `date_beurteilung`, `unterbrechung`, `verlaengerung_req`, `verlaengerung_typ`, `verlaengerung_final`, `verlaengerung_begruendung`, `verlaengerung_attest`, `auslaendischer_pruefer`, `cooperative`, `company_name`, `company_operate`, `company_type`, `change_history`, `archived`) VALUES
(1, 1, 2, 1, 0, 0, 1, 1, 0, 4, '2023-11-17 11:38:02', 1, 1111111, 'Student', 'Example', 'ga11bab@mytum.de', 1, 'test', '', '', 0, NULL, NULL, '', 0, 0, 'go44tum', 'go45tum', 'go43tum', NULL, 0, '2024-06-01', '2024-12-01', NULL, 0, 0, '', NULL, '2023-11-14', '', NULL, NULL, NULL, NULL, NULL, NULL, 0, '', '', '', 'created by go46tum on 1700220816 from 192.168.65.1<br />student_ap_by 5 (Student)on 2023-11-17', 0);
