<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class ContentForPraktikum extends AbstractMigration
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
                'id' => 721,
                'menu_id' => 'praktikum_created',
                'de'=>'<p>Der oben angegebene Studierende hat ein Pflichtpraktikum im Rahmen des Studiums an der Fakultät für Sport- und Gesundheitswissenschaften der Technischen Universität München (TUM) eingereicht.</p>
                      <p>Für dieses Praktikum sind die obengenannten Tätigkeiten geplant.</p>
                      <p>Bitte verwenden Sie den oben bereitgestellten Token, um zu bestätigen, dass Sie das Praktikum gemäß den aktuellen Richtlinien (siehe <a href=\"https://www.sg.tum.de/sg/studium/studierende/studiengaenge/bachelorstudiengaenge-bsc/\">Studiengangswebsite</a>) betreuen werden.</p>
                      <p>Für Rückfragen können Sie sich an die Koordinationsstelle des Praktikumssemesters für den B.Sc. Gesundheitswissenschaft und B.Sc. Sportwissenschaft der TUM wenden. Sie erreichen uns unter <a href=\"mailto:praktikum.sg@tum.de\">praktikum.sg@tum.de</a>.</p>
                      <p>Wir freuen uns, dass Sie Studierenden der Fakultät für Sport- und Gesundheitswissenschaften die Möglichkeit für ein Praktikum bieten!</p>
                      <p>Mit freundlichen Grüßen</p>
                      <p>Koordinationsstelle des Praktikumssemesters<br>
                      Team der Studienfachberatung für die Bachelorstudiengänge Gesundheits- und Sportwissenschaft</p>',
                'en'=>'<p>The student mentioned above has submitted a mandatory internship as part of their studies at the Department of Sport and Health Sciences at the Technical University of Munich (TUM).</p>
                      <p>The following tasks are planned for this internship.</p>
                      <p>Please use the token provided above to confirm that you will supervise the internship according to the current guidelines (see <a href=\"https://www.sg.tum.de/en/sg/study-programs/students/study-programs/bachelor-courses-bsc/\">study program website</a>).</p>
                      <p>If you have any questions, you can contact the internship semester coordination office for the B.Sc. Health Science and B.Sc. Sport Science at TUM. You can reach us at <a href=\"mailto:praktikum.sg@tum.de\">praktikum.sg@tum.de</a>.</p>
                      <p>We are glad that you offer students of the Department of Sport and Health Sciences the opportunity for an internship!</p>
                      <p>Yours sincerely</p>
                      <p>Coordination Office of the Internship Semester<br>
                      Team of the Student Advisory Service for the Bachelor\'s Degree Programs in Health and Sport Science</p>',
            ]
        ];

        $table = $this->table('lang__content');
        $table->insert($data)->saveData();
    }
}
