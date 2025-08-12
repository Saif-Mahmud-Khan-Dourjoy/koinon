<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class ProjectstudiesFixYesNoOptions extends AbstractMigration
{
    public function up(): void {
        $this->execute("UPDATE lehre__project_studies_studiengang SET zulassung=0      WHERE zulassung=2");
        $this->execute("UPDATE lehre__project_studies_studiengang SET meldung=0        WHERE meldung=2");
        $this->execute("UPDATE lehre__project_studies_studiengang SET questionnaire=0  WHERE questionnaire=2");
        $this->execute("UPDATE lehre__project_studies_studiengang SET allow_multiple=0 WHERE allow_multiple=2");
        $this->execute("UPDATE lehre__project_studies_studiengang SET presentation=0   WHERE presentation=2");
        $this->execute("UPDATE lehre__project_studies_studiengang SET team=0           WHERE team=2");
    }
}
