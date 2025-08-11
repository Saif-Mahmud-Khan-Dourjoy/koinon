<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class NewLangContent extends AbstractMigration
{
    /**
     * Change Method.
     *
     * Write your reversible migrations using this method.
     *
     * More information on writing migrations is available here:
     * https://book.cakephp.org/phinx/0/en/migrations.html#the-change-method
     *
     * Remember to call "create()" or "update()" and NOT "save()" when working
     * with the Table class.
     */
    public function change(): void
    {
        $data = [
            [
                'id' => 722,
                'menu_id' => 'praktikum_admin',
                'de'=>'<p>Sehr geehrte Student/in, Ihr Antrag auf Genehmigung des Praktikums ist eingegangen. Das 20-wöchige Praktikum an der oben genannten Stelle im oben genannten Bereich (Kompaktseminar / Begleitseminar) wird von der Fachstudienberatung genehmigt.</p>
                       <p> Sollten Sie für ein Kompaktseminar (Praktikum im Ausland) in Frage kommen, melden wir Sie hierfür an (die selbstständige Anmeldung ist nicht möglich).</p> 
                       <p>Wenn Sie das Begleitseminar besuchen werden, melden Sie sich bitte ab jetzt zeitnah (Anmeldefrist!) in der Lehrveranstaltung „Praktikumsseminar“ in der für Sie passenden Gruppe an, dies ist Voraussetzung für das Bestehen des Praxissemesters.</p>
                       <p>Bitte beachten Sie, dass Sie vor Antritt des Praktikums mindestens 60 ECTS erlangt haben sollten (bis Ende des 3. Semesters). Sehen Sie hierfür bitte die Praktikumsrichtlinien auf der Webseite Ihres Studiengangs unter „Praxissemester“.</p>
                       <p>Nach Abschluss des Praktikums müssen Sie im Praktikumsportal das erfolgreiche Ablegen angeben, so dass die Praktikumsbetreuer:innen das absolvierte Praktikum anschließend bestätigen können.</p> 
                       <p>Beachten Sie zudem, dass der Eintrag der 30 Credits für das Praxissemester erst mit dem Nachweis über insgesamt 20 Wochen Praktikum sowie dem Bestehen der Präsentationsprüfung erfolgt. Bitte vergessen Sie dazu nicht die Prüfungsanmeldungen für BEIDE Prüfungsteile im jeweiligen Semester via TUMonline!</p>
                       <p>Mit freundlichen Grüßen</p>
                       <p>Ihr Team der Studienfachberatung</p>',
                'en'=>'<p>Dear Student, your request for internship approval has been received. The 20-week internship at the above-mentioned internship place in the above-mentioned field (compact seminar / accompanying seminar) has been approved by the academic advisory.</p>
                      <p>If you are eligible for a compact seminar (internship abroad), we will register you for it (self-registration is not possible).</p>
                      <p>If you are going to attend the accompanying seminar, please register promptly (registration deadline!) in the course "Praktikumsseminar" in the group that suits you, as this is a prerequisite for passing the internship semester.</p>
                      <p>Please note that you should have earned at least 60 ECTS before starting the internship (by the end of the 3rd semester). For more details, please check the internship guidelines on the website of your study program under "Internship semester."</p>
                      <p>After completing the internship, you must indicate the successful completion in the internship portal so that the internship supervisors can confirm the completed internship. Please also note that the 30 credits for the internship semester will not be awarded until you have provided proof of a total of 20 weeks of internship and have passed the presentation examination. Please do not forget to register for BOTH examination parts in the respective semester via TUMonline!</p>
                      <p>With kind regards</p>
                      <p>Your Team of the Student Advisory Service</p>'
            ],
            [
                'id' => 723,
                'menu_id' => 'praktikum_admin',
                'de' => '<p>Sehr geehrte Student/in, Ihr Antrag auf Genehmigung des praktikums ist eingegangen. Das Praktikum mit oben genannten Wochen und Bereich (Kompaktseminar / Begleitseminar) wird von der Fachstudienberatung genehmigt.</p>
                         <p>Über das Praktikum, welches Sie interessanter finden, müssen Sie Ihre Präsentationsprüfung gestalten. In welchen der Praktika Sie dies gestalten bleibt daher Ihnen überlassen.</p>
                         <p>Sollten Sie für ein Kompaktseminar (Praktikum im Ausland) in Frage kommen, melden wir Sie hierfür an (die selbstständige Anmeldung ist nicht möglich). Wenn Sie das Begleitseminar besuchen werden, melden Sie sich bitte ab jetzt zeitnah (Anmeldefrist!) in der Lehrveranstaltung „Praktikumsseminar“ in der für Sie passenden Gruppe an, dies ist Voraussetzung für das Bestehen des Praxissemesters.</p>
                         <p>Bitte beachten Sie, dass Sie vor Antritt des Praktikums mind. 60 ECTS erlangt haben sollten (bis Ende des 3. Semesters). Sehen Sie hierfür bitte die Praktikumsrichtlinien auf der Webseite Ihres Studiengangs unter „Praxissemester“.</p>
                         <p>Bitte reichen Sie auch die Genehmigungen für die anderen Praktika nach, sobald sie vorliegen (wenn noch nicht geschehen). 
                         Nach Abschluss des Praktikums müssen Sie im Praktikumsportal das erfolgreiche Ablegen angeben, so dass die Praktikumsbetreuer:innen das absolvierte Praktikum anschließend bestätigen können. 
                         Beachten Sie zudem, dass der Eintrag der 30 Credits für das Praxissemester erst mit dem Nachweis über insgesamt 20 Wochen Praktikum sowie dem Bestehen der Präsentationsprüfung erfolgt. (Bitte Prüfungsanmeldungen für BEIDE Prüfungen des Moduls im jeweiligen Semester nicht vergessen).</p>
                         <p>Mit freundlichen Grüßen</p>
                         <p>Ihr Team der Studienfachberatung</p>',
                'en' => '<p>Dear Student, your request for internship approval has been received. The internship with the above-mentioned week in the above-mentioned field  (compact seminar / accompanying seminar) is approved by the academic advisory. You must design your presentation exam on the internship that you find more interesting. In which of the internships you design this is therefore up to you.
                        If you are eligible for a compact seminar (internship abroad), we will register you for it (self-registration is not possible). If you are going to attend the accompanying seminar, please register from now on promptly (registration deadline!) in the course "Praktikumsseminar" in the group that suits you, this is a prerequisite for passing the internship semester.</p>
                        <p>Please note that you should have earned at least 60 ECTS before starting the internship (by the end of the 3rd semester). For this, please see the internship guidelines on the website of your study program under "Internship semester".</p>
                        <p>Please also submit the approvals for the other internships as soon as they are available (if not already done). After completion of the internship, you must indicate successful completion in the internship portal so that the internship supervisor can subsequently confirm the completed internship.</p>
                        <p>Please also note that the 30 credits for the internship semester will not be entered until you have submitted proof of a total of 20 weeks of internship and have passed the presentation examination. Please do not forget to register for BOTH examinations in the respective semester via TUMonline!</p>
                        <p>With kind regards</p>
                        <p>Your team of the Student Advisory Service</p>'
            ],
            [
                'id' => 724,
                'menu_id' => 'praktikum_admin',
                'de' => '<p>Sehr geehrte Student/int,</p> 
                        <p>Ihr Nachweis über das Pflichtpraktikum ist eingegangen.
                        Das von Ihnen absolvierte Praktikum mit oben genannten Wochen
                        wird Ihnen anerkannt. Damit sind noch oben genannten Wochen nachzuweisen um die Prüfung FA Praktikum - Behördenbestätigung erfolgreich abzulegen. 
                        </p>
                        <p>Die zweite erforderliche Prüfung, um das Modul Praktikum mit 30 Credits komplett abzuschließen, ist die Präsentationsprüfung.</p>
                        <p>Mit freundlichen Grüßen</p>
                        <p>Ihr Team der Studienfachberatung</p>',
                'en' =>  '<p>Dear  Student,</p>
                         <p>We have received your proof of the compulsory internship. The internship with the above-mentioned week you completed is recognized. This means that you still have  above-mentioned weeks to complete in order to successfully pass the examination FA Praktikum - Behördenbestätigung.</p>
                         <p>The second exam required to fully complete the Internship module with 30 credits is the presentation examination.</p>
                         <p>With kind regards</p>
                         <p>Your team of the Student Advisory Service</p>'
            ],
            [
                'id' => 725,
                'menu_id' => 'praktikum_admin',
                'de' => '<p>Sehr geehrte Student/in,</p>
                         <p>Ihr Nachweis über 20 Wochen Pflichtpraktikum ist eingegangen.</p>
                        <p>Das von Ihnen absolvierte Praktikum wird Ihnen vollständig anerkannt. Damit können Sie die Prüfung FA Praktikum - Behördenbestätigung erfolgreich ablegen (Eintragung in TUMonline erfolgt für das Sommersemester nach der Posterprüfung im Oktober).</p>
                        <p>Die zweite erforderliche Prüfung, um das Modul Praktikum mit 30 Credits vollständig abzuschließen, ist die Präsentationsprüfung.</p>
                        <p>Bitte stellen Sie sicher, dass Sie für beide Prüfungsteile in TUMonline angemeldet sind.</p>
                        <p>Mit freundlichen Grüßen</p>
                        <p>Ihr Team der Studienfachberatung</p>',
                'en' => '<p>Dear Student,</p>
                        <p>Your proof of 20 weeks of compulsory internship has been received.
                        The internship you have completed is fully recognized. This means that you can successfully take the examination FA Praktikum - Behördenbestätigung (entry in TUMonline will be made for the summer semester after the presentation exam in October).</p>
                        <p>The second exam required to fully complete the Internship module with 30 credits is the presentation examination.</p>
                        <p>Please make sure that you are registered for both examinations of the module in TUMonline.</p>
                        <p>With kind regards</p>
                        <p>Your team of the Student Advisory Service</p>'
            ],

            [
                'id' => 726,
                'menu_id' => 'praktikum_admin',
                'de' => '<p>Sehr geehrte Student/in,</p>
                        <p>Ihre Nachweise über 20 Wochen Pflichtpraktika sind eingegangen.
                        Die von Ihnen absolvierten Praktika werden Ihnen vollständig anerkannt. Damit
                        können Sie die Prüfung FA Praktikum - Behördenbestätigung erfolgreich ablegen
                        (Eintragung in TUMonline erfolgt für das Sommersemester nach der Präsentationsprüfung im Oktober).
                        </p>
                        <p>Die zweite erforderliche Prüfung, um das Modul Praktikum mit 30 Credits vollständig abzuschließen, ist die Präsentationsprüfung.</p>
                        <p>Bitte stellen Sie sicher, dass Sie für beide Prüfungsteile in TUMonline angemeldet sind.</p>
                        <p>Mit freundlichen Grüßen</p>
                        <p>Ihr Team der Studienfachberatung</p>',
                'en' => '<p>Dear Student,</p>
                        <p>Your proofs of 20 weeks of compulsory internships have been received.
                        You have received complete recognition for the internships you have completed. Thus, you can successfully take the examination FA Praktikum - Behördenbestätigung.
                        (Entry in TUMonline will be made for the summer semester after the October presentation examination).</p>
                        <p>The second exam required to fully complete the Internship module with 30 credits is the presentation examination.</p>
                        <p>Please make sure that you are registered for both examinations of the module in TUMonline.</p>
                        <p>With kind regards</p>
                        <p>Your team of the Student Advisory Service</p>'
            ],

            [
                'id' => 727,
                'menu_id' => 'praktikum_admin',
                'de' => '<p>Das eingereichte Praktikum bei oben genannten Praktikumstelle
                            kann nicht genehmigt werden. Häufige Gründe hierfür sind die Nicht-Einhaltung der Praktikumsrichtlinien 
                            (siehe Studiengangswebsite), z.B. Praktikumsdauer kürzer als 6 Wochen, keine Vollzeit-Tätigkeit, Einreichung von 
                            insgesamt mehr als 20 Praktikumswochen. Bitte überprüfen Sie Ihre Angaben und reichen das Praktikum erneut ein. Sollten Sie Rückfragen zur Nicht-Genehmigung haben, wenden Sie sich bitte an praktikum.sg@tum.de.</p>',
                'en' => '<p>The internship submitted at above-mentioned internship place cannot be approved. Common reasons for this are non-compliance with internship guidelines (see study program website), e.g., internship duration shorter than 6 weeks, not working full-time, submitting more than 20 total weeks of internship in total. Please review your data and resubmit the internship. If you have any questions regarding  non-approval, please contact praktikum.sg@tum.de.</p>'
            ],

            [
                'id' => 728,
                'menu_id' => 'praktikum_admin',
                'de' => '<p>Das absolvierte Praktikum kann von der Fachstudienberatung in dieser Form nicht anerkannt werden. Bitte nehmen Sie Kontakt zu praktikum.sg@tum.de um das weitere Vorgehen abzuklären.</p>',
                'en' => '<p>The completed internship can’t be recognized by the departmental student advisory in this form. Please contact praktikum.sg@tum.de to clarify the further procedure.</p>'
            ],

            [
                'id' => 729,
                'menu_id' => 'praktikum_admin',
                'de' => '<p>Sehr geehrte Damen und Herren,</p>
                           <p>Der oben genannte Student/in hat ein Pflichtpraktikum in der oben genannte Zeitraum in ihrem Unternehmen/ Ihrer Institution im Rahmen des Studiums and der Fakultät für Spor- und
                             Gesundheitswissenschaften der Technischen Universität München(TUM) absolviert.</p>
                             <p>Bitte verwenden Sie den oben gegebenen Token, um zu bestätigen, dass das Praktikum mit Erfolg absolviert wurde und die Vorgaben der TUM erfüllt sind.</p>
                             <p>Für Rückfragen können Sie sich auch an die Koordinationsstelle des Praktikumssemesters für den B.Sc. Gesundheitswissenschaft und B.Sc. Sportwissenschaft der TUM wenden, die Sie unter praktikum.sg@tum.de erreichen.</p>
                             <p>Wir freuen uns, dass Sie Studierenden der Fakultät für Sport- und Gesundheitswissenschaften die Möglichkeit für ein Praktikum bieten!</p>
                             <p>Mit freundlichen Grüßen</p>
                             <p>Koordinationsstelle des Praktikumssemesters 
                        Team der Studienfachberatung für die Bachelorstudiengänge Gesundheits- und Sportwissenschaft
                        </p>',
                'en' => '<p>To whom it may concern,</p>
                        <p>The above-mentioned Student has completed a mandatory internship at the above-mentioned dates in your company / institution as part of the studies at the Department of Sport and Health Sciences at the Technical University of Munich (TUM).</p>
                        <p>Please use the above given token to confirm that the internship was successfully completed and meets the requirements of TUM:</p>
                        <p>If you have any questions, you can also contact the internship semester coordination office for the B.Sc. Health Science and B.Sc. Sport Science at TUM at praktikum.sg@tum.de.</p>
                        <p>We are glad that you offer students of the Department of Sport and Health Sciences the opportunity for an internship!</p>
                        <p>Yours sincerely</p>
                        <p>Coordination Office of the Internship Semester<br>
                    Team of the Student Advisory Service for the Bachelors Degree Programs in Health and Sport Science</p>'
            ],

            [
                'id' => 730,
                'menu_id' => 'praktikum_admin',
                'de' => '<p>Der oben genannte Student hat mit der oben genannten Begründung ein Kompakt-Seminar gewählt.</p>',
                'en' => '<p>The above-mentioned Student has chosen a compact seminar with the above-mentioned reasoning.</p>'
            ],

            [
                'id' => 731,
                'menu_id' => 'praktikum_admin',
                'de' => '<p>Ihr Praktikum wurde vom Praktikumsstelle bestätigt, die Anerkennung durch die Studienberatung der TUM steht noch aus.</p>',
                'en' => '<p>Your Internship was confirmed by Internship Office, awaiting recognition by TUM Student Advisory Service.</p>'
            ],

            [
                'id' => 732,
                'menu_id' => 'praktikum_admin',
                'de' => '<p>Sehr geehrte/r Student/in, der Abschluss Ihres Praktikums wurde von der Praktikumsstelle bestätigt und wartet nun auf die Anerkennung durch die Studienfachberatung der TUM.</p>',
                'en' => '<p>Dear Student, completion of your internship is confirmed by internship institution,awaiting recognition by TUM Student Advisory Service.</p>'
            ]
        ];

        $table = $this->table('lang__content');
        $table->insert($data)->saveData();
    }
}
