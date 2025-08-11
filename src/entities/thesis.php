<?php

require_once 'entity.php';

const yesno = [0 => 'Nein', 1 => 'Ja'];

class Thesis extends ORMEntity
{
    protected int $status;

    public function __construct($database_row)
    {
        parent::__construct($database_row);
        $this->status = $database_row['status']; //for faster access
    }

    public function printType($ab_type_def)
    {
        return $ab_type_def[$this->content['type']];
    }

    public function printChair()
    {
        return $this->content['shortname'];
    }

    public function printStudentName()
    {
        return $this->content['firstname'].' '.$this->content['lastname'];
    }

    public function printTitle()
    {
        if ($this->status < 3 && $this->content['grade'] < 1 && $this->content['grade_tumonline'] < 1) {
            return htmlspecialchars_decode((string) $this->content['title_temp']);
        } else {
            return htmlspecialchars_decode((string) $this->content['title_de']) . ' / ' . htmlspecialchars_decode((string) $this->content['title_en']);
        }
    }

    public function printBegin()
    {
        $beginDate = new DateTime($this->content['date_beginn']);
        return $beginDate->format('d.m.Y');
    }

    /**
     * @throws Exception
     */
    public function printDeliveryDate($ab_type_duration, $ab_duration_unit): string
    {
        if ($this->status < 3) {
            if (!is_null($this->content['verlaengerung_final'])) {
                $date_verl = new DateTime($this->content['verlaengerung_final']);
                return 'Mod. Ende: ' . $date_verl->format('d.m.Y');
            } else {
                $date_end = modify_date_regulations($this->content['date_beginn'], $ab_type_duration[$this->content['type']], $ab_duration_unit[$this->content['type']]);
                $date_end_adj = adjust_thesis_date_to_working_day($date_end, $this->content['type']);
                return $date_end_adj->format('d.m.Y');
            }
        } else {
            $date_abgabe = new DateTime($this->content['date_abgabe'] ?? '');
            return $date_abgabe->format("d.m.Y");
        }
    }

    public function printReturnDate($ab_type_duration, $ab_duration_unit): string
    {
        $date_begin = new DateTime($this->content['date_beginn']);
        $date_end = modify_date_regulations($this->content['date_beginn'], $ab_type_duration[$this->content['type']], $ab_duration_unit[$this->content['type']]);

        $diff = $date_begin->diff($date_end);
        $return_duration = ceil($diff->days / 3);

        $date_begin->modify("+".$return_duration.' days');
        return $date_begin->format('d.m.Y');
    }

    public function printSupervisor()
    {
        return $this->content['betreuer_name'];
    }

    public function printExaminer()
    {
        global $db;
        $username = $this->content['pruefer_1'];
        if (is_null($username)) {
            return "(Examiner not set)";
        }
        if (empty($this->content['pruefer_2'])) {
            return getFullNameByUsername($username);
        } else {
            $usernames = "'".$username . "','" . $this->content['pruefer_2'] . "'";
            $query = $db->query("SELECT CONCAT(firstname, ' ', lastname) AS name FROM user WHERE username IN ($usernames)");
            $retval = '';
            $row = $query->fetch_assoc();
            $retval .= $row['name'];
            while ($row = $query->fetch_assoc()) {
                $retval .= ', '.$row['name'];
            }
            return $retval;
        }
    }

    public function printWhetherAccepted(): string
    {
        if ($this->status < 3) {
            return yesno[$this->content['student_approved']];
        } else {
            return "-";
        }
    }

    public function printStatus($ab_status): string
    {
        $retval = '';
        if ($this->content['return_topic_requested'] == 1 and $this->content['status'] != -2) {
            $retval .= vars('return_topic_requested').'<br/>';
        }
        $retval .= $ab_status[$this->content['status']];
        return $retval;
    }

    public function makeTableContent(array $keys = [], bool $bilingual = false): string
    {
        $grade_content = ($this->content['grade'] > 0) ? $this->content['grade'] : grade($this->content['grade_tumonline']);
        $grade_presentation_content = ($this->content['grade_presentation'] > 0) ? $this->content['grade_presentation'] : grade($this->content['grade_presentation_tumonline']);
        global $ab_type_def, $ab_type_duration, $ab_duration_unit, $ab_lang; //TODO somehow put this into the thesis class
        if ($keys == []) {
            $keys = [ 'lehrstuhl', 'betreuer_name', 'title_temp' ];
        }

        $full_mapping = [
            'name' => $this->printStudentName(),
            'matrikel' => $this->content['matrikel'],
            'title' => $this->printTitle(),
            'title_en' => $this->content['title_en'],
            'title_de' => $this->content['title_de'],
            'language' => $ab_lang[$this->content['language']],
            'type' => $this->printType($ab_type_def),
            'betreuer' => $this->printSupervisor(),
            'grade' => $grade_content,
            'grade_presentation' => $grade_presentation_content,
            'examiner' => $this->printExaminer(),
            'lehrstuhl' => $this->printChair(),
            'abgabe' => (new DateTime($this->content['date_abgabe']))->format('d.m.Y') ?: $this->printDeliveryDate($ab_type_duration, $ab_duration_unit),
            'return_possible_until' => $this->printReturnDate($ab_type_duration, $ab_duration_unit),
        ];

        $table_content = '';
        foreach ($keys as $key) {
            if ($bilingual) {
                $key_print = vars($key, 'de') . '/' . vars($key, 'en');
            } else {
                $key_print = vars($key);
            }
            $table_content .= '<tr><th>'.$key_print.'</th><td>'.$full_mapping[$key].'</td></tr>';
        }
        return $table_content;
    }

    public function logAction(string $action, string $action_de = ''): bool
    {
        global $db,$userdata;
        if ($action_de == '') {
            $action_de = vars($action, 'de');
        }
        $action = vars($action, 'en');
        $db->query("INSERT INTO lehre__abschlussarbeiten_logs(thesis_id,user_id,action,action_de,ip) VALUES('".$this->content['id']."','".$userdata['id']."', '".$action."', '".$action_de."','".$userdata['ip']."')");
        return true;
    }
}
